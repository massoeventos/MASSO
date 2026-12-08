<?php

namespace Masso\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use Masso\Country;
use Masso\Event;
use Masso\EventTicket;
use Masso\Services\Checkout\TicketRuleEvaluator;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;

class EventGroupTemplateExport implements WithMultipleSheets
{
    use Exportable;

    public const SHEET_PARTICIPANTS = 'Participantes';
    public const SHEET_CATALOG = 'Catálogo e Instrucciones';

    private Event $event;
    private bool $adminMode;
    private Collection $countries;
    private Collection $principalTickets;
    private Collection $complementaryTickets;
    private Collection $textInputs;
    private Collection $ticketRules;

    public function __construct(Event $event, bool $adminMode = false, ?Collection $countries = null)
    {
        $this->event = $event;
        $this->adminMode = $adminMode;
        $this->countries = $countries ?? Country::orderBy('is_other')->orderBy('name')->get();

        $allTickets = $event->relationLoaded('tickets')
            ? $event->tickets
            : $event->tickets()->with('allowedWith:events_tickets.id')->withCount(EventTicket::soldCountQuery())->get();

        $availableTickets = $allTickets->filter(fn ($t) => $t->isAvailable())->values();
        $filtered = ($adminMode || $availableTickets->isEmpty())
            ? $allTickets->values()
            : $availableTickets;

        $principals = $filtered->filter(fn ($t) => !$t->isComplementary())->values();
        $complementaries = $filtered->filter(fn ($t) => $t->isComplementary())->values();

        if ($principals->isEmpty() && $complementaries->isNotEmpty()) {
            $principals = $complementaries;
            $complementaries = collect();
        }

        $this->principalTickets = $principals;
        $this->complementaryTickets = $complementaries;

        $inputs = $event->relationLoaded('inputs')
            ? $event->inputs
            : $event->inputs()->orderBy('id')->get();
        $this->textInputs = $inputs->filter(fn ($i) => $i->type === 'text')->values();

        $this->ticketRules = $event->relationLoaded('ticketRules')
            ? $event->ticketRules
            : $event->ticketRules()->get();
    }

    public function sheets(): array
    {
        $principalCount = $this->principalTickets->count();
        $countryNames = $this->countries
            ->map(fn ($c) => $c->getTranslatedName('esp'))
            ->filter(fn ($name) => trim((string) $name) !== '')
            ->unique()
            ->values();

        return [
            new GroupParticipantsSheet(
                $this->event,
                $this->adminMode,
                $this->textInputs,
                $this->complementaryTickets,
                $principalCount,
                $countryNames->count()
            ),
            new GroupCatalogSheet(
                $this->event,
                $this->adminMode,
                $this->principalTickets,
                $this->complementaryTickets,
                $this->ticketRules,
                $countryNames
            ),
        ];
    }

    public function getPrincipalTickets(): Collection
    {
        return $this->principalTickets;
    }

    public function getComplementaryTickets(): Collection
    {
        return $this->complementaryTickets;
    }

    public function getTextInputs(): Collection
    {
        return $this->textInputs;
    }
}

class GroupParticipantsSheet implements FromArray, WithTitle, ShouldAutoSize, WithEvents
{
    private Event $event;
    private bool $adminMode;
    private Collection $textInputs;
    private Collection $complementaryTickets;
    private int $principalCount;
    private int $countryCount;

    private array $headers = [];
    private ?int $genderCol = null;
    private ?int $nationalityCol = null;
    private ?int $rutCol = null;
    private ?int $passportCol = null;
    private ?int $residenceCountryCol = null;
    private ?int $principalCol = null;
    private array $complementaryCols = [];

    public function __construct(
        Event $event,
        bool $adminMode,
        Collection $textInputs,
        Collection $complementaryTickets,
        int $principalCount,
        int $countryCount
    ) {
        $this->event = $event;
        $this->adminMode = $adminMode;
        $this->textInputs = $textInputs;
        $this->complementaryTickets = $complementaryTickets;
        $this->principalCount = $principalCount;
        $this->countryCount = $countryCount;

        $this->buildHeaders();
    }

    private function buildHeaders(): void
    {
        $cols = [];
        $push = function (string $label) use (&$cols): int {
            $cols[] = $label;
            return count($cols);
        };

        $push('Email *');
        $push('Nombres *');
        $push('Apellidos *');
        $this->genderCol = $push($this->adminMode ? 'Género' : 'Género *');
        $this->nationalityCol = $push($this->adminMode ? 'Nacionalidad' : 'Nacionalidad *');
        $this->rutCol = $push('RUT (si nacionalidad Chile)');
        $this->passportCol = $push('DNI / Pasaporte (si extranjero)');

        if ((bool) $this->event->show_location_fields) {
            $this->residenceCountryCol = $push($this->adminMode ? 'País de residencia' : 'País de residencia *');
            $push('Región (si reside en Chile)');
            $push($this->adminMode ? 'Ciudad / Comuna' : 'Ciudad / Comuna *');
        }

        foreach ($this->textInputs as $input) {
            $requiredSuffix = ($input->required && !$this->adminMode) ? ' *' : '';
            $push('[Campo] ' . $input->name . $requiredSuffix);
        }

        $this->principalCol = $push('Ticket Principal *');

        foreach ($this->complementaryTickets as $ticket) {
            $colIndex = $push('[Complementario] ' . $ticket->name);
            $this->complementaryCols[$colIndex] = $ticket;
        }

        $this->headers = $cols;
    }

    public function array(): array
    {
        return [$this->headers];
    }

    public function title(): string
    {
        return EventGroupTemplateExport::SHEET_PARTICIPANTS;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $lastColLetter = Coordinate::stringFromColumnIndex(count($this->headers));

                $sheet->freezePane('A2');
                $sheet->getRowDimension(1)->setRowHeight(26);
                $sheet->getStyle("A1:{$lastColLetter}1")->applyFromArray([
                    'font' => [
                        'bold' => true,
                        'color' => ['rgb' => 'FFFFFF'],
                        'size' => 11,
                    ],
                    'fill' => [
                        'fillType' => Fill::FILL_SOLID,
                        'startColor' => ['rgb' => '761A7D'],
                    ],
                    'alignment' => [
                        'vertical' => Alignment::VERTICAL_CENTER,
                        'horizontal' => Alignment::HORIZONTAL_LEFT,
                    ],
                ]);

                $maxRow = 201;

                foreach ([$this->rutCol, $this->passportCol] as $textCol) {
                    if ($textCol !== null) {
                        $letter = Coordinate::stringFromColumnIndex($textCol);
                        $sheet->getStyle("{$letter}2:{$letter}{$maxRow}")
                            ->getNumberFormat()
                            ->setFormatCode(NumberFormat::FORMAT_TEXT);
                    }
                }

                $catalogRef = "'" . EventGroupTemplateExport::SHEET_CATALOG . "'";

                if ($this->genderCol !== null) {
                    $this->applyListValidation($sheet, $this->genderCol, $maxRow, "={$catalogRef}!\$I\$2:\$I\$5");
                }

                if ($this->countryCount > 0) {
                    $countryEnd = 1 + $this->countryCount;
                    $countryFormula = "={$catalogRef}!\$J\$2:\$J\${$countryEnd}";
                    if ($this->nationalityCol !== null) {
                        $this->applyListValidation($sheet, $this->nationalityCol, $maxRow, $countryFormula);
                    }
                    if ($this->residenceCountryCol !== null) {
                        $this->applyListValidation($sheet, $this->residenceCountryCol, $maxRow, $countryFormula);
                    }
                }

                if ($this->principalCol !== null && $this->principalCount > 0) {
                    $principalEnd = 4 + $this->principalCount;
                    $this->applyListValidation($sheet, $this->principalCol, $maxRow, "={$catalogRef}!\$A\$5:\$A\${$principalEnd}");
                }

                foreach ($this->complementaryCols as $colIdx => $ticket) {
                    if ($ticket->maxPerPurchase() === 1 && !$this->adminMode) {
                        $this->applyListValidation($sheet, $colIdx, $maxRow, '"NO,SI"');
                    }
                }
            },
        ];
    }

    private function applyListValidation($sheet, int $colIndex, int $maxRow, string $formula): void
    {
        $letter = Coordinate::stringFromColumnIndex($colIndex);
        $validation = $sheet->getCell("{$letter}2")->getDataValidation();
        $validation->setType(DataValidation::TYPE_LIST);
        $validation->setErrorStyle(DataValidation::STYLE_INFORMATION);
        $validation->setAllowBlank(true);
        $validation->setShowInputMessage(true);
        $validation->setShowErrorMessage(true);
        $validation->setShowDropDown(true);
        $validation->setFormula1($formula);

        for ($row = 3; $row <= $maxRow; $row++) {
            $sheet->getCell("{$letter}{$row}")->setDataValidation(clone $validation);
        }
    }
}

class GroupCatalogSheet implements FromArray, WithTitle, ShouldAutoSize, WithEvents
{
    private Event $event;
    private bool $adminMode;
    private Collection $principalTickets;
    private Collection $complementaryTickets;
    private Collection $ticketRules;
    private Collection $countryNames;
    private array $rows = [];
    private array $sectionRows = [];
    private array $headerRows = [];

    public function __construct(
        Event $event,
        bool $adminMode,
        Collection $principalTickets,
        Collection $complementaryTickets,
        Collection $ticketRules,
        Collection $countryNames
    ) {
        $this->event = $event;
        $this->adminMode = $adminMode;
        $this->principalTickets = $principalTickets;
        $this->complementaryTickets = $complementaryTickets;
        $this->ticketRules = $ticketRules;
        $this->countryNames = $countryNames;

        $this->buildRows();
    }

    private function buildRows(): void
    {
        $genders = ['Femenino', 'Masculino', 'No binario', 'Otro'];

        $mainRows = [];
        // Row 1
        $mainRows[] = ['Catálogo de Tickets e Instrucciones — ' . $this->event->name];
        // Row 2
        $mainRows[] = [
            $this->adminMode
                ? 'Modo de plantilla: Administración (todos los tickets)'
                : 'Formato estándar de nómina grupal (completa la hoja Participantes)',
        ];
        // Row 3
        $mainRows[] = ['TICKETS PRINCIPALES'];
        $this->sectionRows[] = 3;
        // Row 4
        $mainRows[] = ['Ticket Principal (Nombre exacto)', 'Precio ref. CLP', 'Cupos disponibles', 'Estado', 'Requiere respaldo', 'Observación'];
        $this->headerRows[] = 4;

        if ($this->principalTickets->isEmpty()) {
            $mainRows[] = ['(Sin tickets principales disponibles)', '', '', '', '', ''];
        } else {
            foreach ($this->principalTickets as $ticket) {
                $statusText = $ticket->isAvailable()
                    ? 'Disponible'
                    : (!$ticket->is_active ? 'Inactivo' : ($ticket->isSoldOut() ? 'Agotado' : 'Fuera de fecha'));
                $docText = !empty($ticket->requires_document)
                    ? 'Sí (se adjunta en Admin / no bloquea Excel)'
                    : 'No';
                $mainRows[] = [
                    $ticket->name,
                    (int) $ticket->price,
                    $ticket->availableCount(),
                    $statusText,
                    $docText,
                    $ticket->maxPerPurchase() > 1 ? 'Máx. por compra individual: ' . $ticket->maxPerPurchase() : '',
                ];
            }
        }

        $mainRows[] = [''];
        $compSectionRow = count($mainRows) + 1;
        $mainRows[] = ['TICKETS COMPLEMENTARIOS'];
        $this->sectionRows[] = $compSectionRow;
        $compHeaderRow = count($mainRows) + 1;
        $mainRows[] = ['Complementario', 'Precio ref. CLP', 'Cupos disponibles', 'Máx. por entrada', 'Compatible con', 'Requiere respaldo'];
        $this->headerRows[] = $compHeaderRow;

        if ($this->complementaryTickets->isEmpty()) {
            $mainRows[] = ['(Este evento no tiene tickets complementarios)', '', '', '', '', ''];
        } else {
            foreach ($this->complementaryTickets as $ticket) {
                $allowedNames = $ticket->allowedWith->isEmpty()
                    ? 'Todos los tickets principales'
                    : $ticket->allowedWith->pluck('name')->implode(', ');
                $docText = !empty($ticket->requires_document)
                    ? 'Sí (se adjunta en Admin / no bloquea Excel)'
                    : 'No';
                $mainRows[] = [
                    $ticket->name,
                    (int) $ticket->price,
                    $ticket->availableCount(),
                    $ticket->maxPerPurchase(),
                    $allowedNames,
                    $docText,
                ];
            }
        }

        if ($this->ticketRules->isNotEmpty()) {
            $evaluator = new TicketRuleEvaluator($this->event);
            $namer = $evaluator->namer('esp');
            $mainRows[] = [''];
            $rulesSectionRow = count($mainRows) + 1;
            $mainRows[] = ['REGLAS DE COMPRA DEL EVENTO'];
            $this->sectionRows[] = $rulesSectionRow;
            foreach ($this->ticketRules as $rule) {
                $mainRows[] = ['- ' . $rule->sentence($namer, 'esp')];
            }
        }

        $mainRows[] = [''];
        $instSectionRow = count($mainRows) + 1;
        $mainRows[] = ['INSTRUCCIONES DE LLENADO'];
        $this->sectionRows[] = $instSectionRow;
        $mainRows[] = ['1. Cada fila de la hoja "Participantes" representa 1 asistente distinto.'];
        $mainRows[] = ['2. No modifique los encabezados de la fila 1 de "Participantes".'];
        $mainRows[] = ['3. Si la nacionalidad es Chile, ingrese RUT válido (ej: 12345678-9). Si es extranjero, ingrese DNI o Pasaporte.'];
        $mainRows[] = ['4. En columnas [Complementario], indique SI/NO o cantidad (ej: 1). Deje vacío o 0 si no aplica.'];
        $mainRows[] = ['5. Los archivos de respaldo (tickets con documento requerido o campos tipo archivo) no se suben por Excel; administración puede adjuntarlos después.'];

        $totalRows = max(count($mainRows), 1 + max(count($genders), $this->countryNames->count()));
        $rows = [];
        for ($i = 0; $i < $totalRows; $i++) {
            $row = $mainRows[$i] ?? [];
            $row = array_pad($row, 8, '');
            if ($i === 0) {
                $row[8] = 'Géneros';
                $row[9] = 'Países';
            } else {
                $row[8] = $genders[$i - 1] ?? '';
                $row[9] = $this->countryNames->get($i - 1) ?? '';
            }
            $rows[] = $row;
        }

        $this->rows = $rows;
    }

    public function array(): array
    {
        return $this->rows;
    }

    public function title(): string
    {
        return EventGroupTemplateExport::SHEET_CATALOG;
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();

                $sheet->getStyle('A1')->applyFromArray([
                    'font' => ['bold' => true, 'size' => 13, 'color' => ['rgb' => '761A7D']],
                ]);

                foreach ($this->sectionRows as $r) {
                    $sheet->getStyle("A{$r}:F{$r}")->applyFromArray([
                        'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '3B1D82']],
                    ]);
                }

                foreach ($this->headerRows as $r) {
                    $sheet->getStyle("A{$r}:F{$r}")->applyFromArray([
                        'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                        'fill' => [
                            'fillType' => Fill::FILL_SOLID,
                            'startColor' => ['rgb' => '761A7D'],
                        ],
                    ]);
                }

                $sheet->getColumnDimension('I')->setVisible(false);
                $sheet->getColumnDimension('J')->setVisible(false);
            },
        ];
    }
}
