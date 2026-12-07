<?php

namespace Masso\Excel;

use Illuminate\Support\Collection;
use Illuminate\Support\MessageBag;
use Masso\City;
use Masso\Country;
use Masso\Event;
use Masso\EventTicket;
use Masso\Services\Checkout\PreviousPurchases;
use Masso\Services\Checkout\TicketRuleEvaluator;
use Masso\Services\GroupPayment\GroupPaymentService;
use Masso\TicketRule;
use PhpOffice\PhpSpreadsheet\IOFactory;

class EventGroupExcelImport
{
    private Event $event;
    private bool $adminMode;
    private Collection $countries;
    private Collection $cities;
    private ?TicketRuleEvaluator $ruleEvaluator;

    public function __construct(
        Event $event,
        bool $adminMode = false,
        ?Collection $countries = null,
        ?Collection $cities = null,
        ?TicketRuleEvaluator $ruleEvaluator = null
    ) {
        $this->event = $event;
        $this->adminMode = $adminMode;
        $this->countries = $countries ?? Country::orderBy('is_other')->orderBy('name')->get();
        $this->cities = $cities ?? City::with('region')->get();
        $this->ruleEvaluator = $ruleEvaluator;
    }

    /**
     * Lee, valida y normaliza el Excel de participantes grupales para el evento.
     *
     * @return array{ok: bool, rows: array, participants_count: int, total_reference_amount: int, bag: MessageBag}
     */
    public function parseAndValidate(string $fullPath): array
    {
        $bag = new MessageBag();

        try {
            $spreadsheet = IOFactory::load($fullPath);
            $sheet = $spreadsheet->getSheet(0);
            $rawRows = $sheet->toArray(null, true, false, false);
        } catch (\Throwable $e) {
            $rawRows = $this->readSpreadsheetFallback($fullPath);
            if ($rawRows === null) {
                $bag->add('participants_excel', 'No se pudo leer el archivo Excel. Verifica que sea un archivo válido (.xlsx/.xls/.csv).');
                return $this->failResult($bag);
            }
        }

        return $this->parseAndValidateRows($rawRows);
    }

    /**
     * Valida una matriz ya leída de la primera hoja del Excel.
     *
     * @return array{ok: bool, rows: array, participants_count: int, total_reference_amount: int, bag: MessageBag}
     */
    public function parseAndValidateRows(array $rawRows): array
    {
        $bag = new MessageBag();

        if (empty($rawRows) || count($rawRows) < 2) {
            $bag->add('participants_excel', 'El Excel no contiene filas de participantes.');
            return $this->failResult($bag);
        }

        $headerRow = $rawRows[0] ?? [];
        $allTickets = $this->loadEventTickets();
        $principals = $allTickets->filter(fn ($t) => !$t->isComplementary())->values();
        $complementaries = $allTickets->filter(fn ($t) => $t->isComplementary())->values();

        if ($principals->isEmpty() && $complementaries->isNotEmpty()) {
            $principals = $complementaries;
            $complementaries = collect();
        }

        $textInputs = ($this->event->relationLoaded('inputs')
            ? $this->event->inputs
            : $this->event->inputs()->orderBy('id')->get())
            ->filter(fn ($i) => $i->type === 'text')
            ->values();

        $headerMap = $this->mapHeaders($headerRow, $textInputs, $complementaries, $bag);
        if ($headerMap === null) {
            return $this->failResult($bag);
        }

        $chile = $this->countries->first(fn ($c) => $this->normalizeText($c->name) === $this->normalizeText(Country::$CHILE_NAME));
        $countryIndex = $this->buildCountryIndex();
        $cityIndex = $this->buildCityIndex();
        $principalByName = [];
        foreach ($principals as $ticket) {
            $principalByName[$this->normalizeText($ticket->name)] = $ticket;
        }

        $evaluator = $this->resolveEvaluator();
        $parsedRows = [];
        $errors = [];
        $maxErrors = 50;
        $seenEmails = [];
        $seenRuts = [];
        $seenPassports = [];
        $requestedTotals = [];
        $totalReferenceAmount = 0;

        for ($i = 1; $i < count($rawRows); $i++) {
            $row = $rawRows[$i];
            $excelRow = $i + 1;

            if ($this->isRowEmpty($row)) {
                continue;
            }

            $get = function (string $key) use ($row, $headerMap): string {
                if (!isset($headerMap['base'][$key])) {
                    return '';
                }
                $idx = $headerMap['base'][$key];
                return isset($row[$idx]) ? trim((string) $row[$idx]) : '';
            };

            $email = mb_strtolower($get('email'));
            $name = $get('name');
            $lastname = $get('lastname');
            $genderRaw = $get('gender');
            $nationalityRaw = $get('nationality');
            $rutRaw = $get('rut');
            $passportRaw = $get('passport');
            $principalRaw = $get('principal');

            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = "Fila {$excelRow}: el correo electrónico es obligatorio y debe tener formato válido.";
            } elseif (isset($seenEmails[$email])) {
                $errors[] = "Fila {$excelRow}: el correo \"{$email}\" está repetido en el Excel (ya aparece en la fila {$seenEmails[$email]}).";
            } else {
                $seenEmails[$email] = $excelRow;
            }

            if ($name === '' || mb_strlen($name) > 100) {
                $errors[] = "Fila {$excelRow}: el campo Nombres es obligatorio (máximo 100 caracteres).";
            }
            if ($lastname === '' || mb_strlen($lastname) > 100) {
                $errors[] = "Fila {$excelRow}: el campo Apellidos es obligatorio (máximo 100 caracteres).";
            }

            $gender = $this->parseGender($genderRaw);
            if ($gender === null && (!$this->adminMode || $genderRaw !== '')) {
                $errors[] = "Fila {$excelRow}: el género es inválido o falta (usa Femenino, Masculino, No binario u Otro).";
            }

            $nationality = $this->matchCountry($nationalityRaw, $countryIndex);
            if (!$nationality && (!$this->adminMode || $nationalityRaw !== '')) {
                $errors[] = "Fila {$excelRow}: la nacionalidad \"{$nationalityRaw}\" no es válida o falta.";
            }

            $rut = null;
            $passport = null;
            $isChile = $nationality && $chile && (int) $nationality->id === (int) $chile->id;

            if ($nationality) {
                if ($isChile) {
                    $rutCandidate = $rutRaw !== '' ? $rutRaw : $passportRaw;
                    if (!GroupPaymentService::isValidRut($rutCandidate)) {
                        $errors[] = "Fila {$excelRow}: para nacionalidad chilena debes ingresar un RUT válido.";
                    } else {
                        $rut = GroupPaymentService::cleanRut($rutCandidate);
                        if (isset($seenRuts[$rut])) {
                            $errors[] = "Fila {$excelRow}: el RUT {$rut} está repetido en el Excel (ya aparece en la fila {$seenRuts[$rut]}).";
                        } else {
                            $seenRuts[$rut] = $excelRow;
                        }
                    }
                } else {
                    $passportCandidate = $passportRaw !== '' ? $passportRaw : $rutRaw;
                    if ($passportCandidate === '' || mb_strlen($passportCandidate) > 50) {
                        $errors[] = "Fila {$excelRow}: para extranjeros el DNI / Pasaporte es obligatorio (máximo 50 caracteres).";
                    } else {
                        $passport = $passportCandidate;
                        $passportKey = mb_strtoupper($passport);
                        if (isset($seenPassports[$passportKey])) {
                            $errors[] = "Fila {$excelRow}: el DNI/Pasaporte \"{$passport}\" está repetido en el Excel (ya aparece en la fila {$seenPassports[$passportKey]}).";
                        } else {
                            $seenPassports[$passportKey] = $excelRow;
                        }
                    }
                }
            }

            // Ubicación si el evento la solicita
            $countryId = null;
            $cityId = null;
            $customCity = null;
            if ((bool) $this->event->show_location_fields) {
                $resCountryRaw = $get('country');
                $resRegionRaw = $get('region');
                $resCityRaw = $get('city');

                if (!$this->adminMode || $resCountryRaw !== '' || $resCityRaw !== '') {
                    $resCountry = $this->matchCountry($resCountryRaw, $countryIndex);
                    if (!$resCountry) {
                        $errors[] = "Fila {$excelRow}: el país de residencia \"{$resCountryRaw}\" no es válido o falta.";
                    } else {
                        $resIsChile = $chile && (int) $resCountry->id === (int) $chile->id;
                        if ($resIsChile) {
                            if ($resCityRaw === '') {
                                $errors[] = "Fila {$excelRow}: la ciudad/comuna de residencia es obligatoria para Chile.";
                            } else {
                                $matchedCity = $this->matchChileCity($resCityRaw, $resRegionRaw, $cityIndex);
                                if ($matchedCity) {
                                    $cityId = $matchedCity->id;
                                } elseif (!$this->adminMode) {
                                    $errors[] = "Fila {$excelRow}: no encontramos la ciudad/comuna \"{$resCityRaw}\" en Chile.";
                                } else {
                                    $countryId = $resCountry->id;
                                    $customCity = $resCityRaw;
                                }
                            }
                        } else {
                            if ($resCityRaw === '' || mb_strlen($resCityRaw) > 100) {
                                $errors[] = "Fila {$excelRow}: la ciudad de residencia es obligatoria (máximo 100 caracteres).";
                            } else {
                                $countryId = $resCountry->id;
                                $customCity = $resCityRaw;
                            }
                        }
                    }
                }
            }

            // Campos dinámicos del evento (tipo text)
            $inputValues = [];
            foreach ($headerMap['inputs'] as $colIdx => $input) {
                $val = isset($row[$colIdx]) ? trim((string) $row[$colIdx]) : '';
                if (!$this->adminMode && $input->required && $val === '') {
                    $errors[] = "Fila {$excelRow}: el campo \"{$input->name}\" es obligatorio.";
                }
                if ($val !== '') {
                    $inputValues[$input->id] = $val;
                }
            }

            // Ticket Principal
            $principal = $principalByName[$this->normalizeText($principalRaw)] ?? null;
            if (!$principal) {
                $errors[] = "Fila {$excelRow}: el ticket principal \"{$principalRaw}\" no corresponde a un ticket válido de este evento.";
            } elseif (!$this->adminMode && !$principal->isAvailable()) {
                $errors[] = "Fila {$excelRow}: el ticket \"{$principal->name}\" no está disponible para la venta pública.";
            }

            // Tickets Complementarios
            $complementaryItems = [];
            $complementaryPrices = [];
            foreach ($headerMap['complementaries'] as $colIdx => $compTicket) {
                $rawComp = isset($row[$colIdx]) ? trim((string) $row[$colIdx]) : '';
                $qty = $this->parseComplementaryQty($rawComp);
                if ($qty === null) {
                    $errors[] = "Fila {$excelRow}: valor inválido \"{$rawComp}\" en complementario \"{$compTicket->name}\". Usa SI/NO o una cantidad entera.";
                    continue;
                }
                if ($qty === 0) {
                    continue;
                }

                if (!$this->adminMode) {
                    if (!$compTicket->isAvailable()) {
                        $errors[] = "Fila {$excelRow}: el ticket complementario \"{$compTicket->name}\" no está disponible para la venta pública.";
                        continue;
                    }
                    if ($principal && !$compTicket->allowsPrincipal($principal->id)) {
                        $errors[] = "Fila {$excelRow}: el complementario \"{$compTicket->name}\" no es compatible con \"{$principal->name}\".";
                        continue;
                    }
                    if ($qty > $compTicket->maxPerPurchase()) {
                        $errors[] = "Fila {$excelRow}: \"{$compTicket->name}\" permite máximo {$compTicket->maxPerPurchase()} unidad(es) por entrada.";
                        continue;
                    }
                }

                $complementaryItems[$compTicket->id] = ($complementaryItems[$compTicket->id] ?? 0) + $qty;
                $complementaryPrices[$compTicket->id] = (int) $compTicket->price;
            }

            if ($principal) {
                $requestedTotals[$principal->id] = ($requestedTotals[$principal->id] ?? 0) + 1;
                $totalReferenceAmount += (int) $principal->price;
                foreach ($complementaryItems as $compId => $qty) {
                    $requestedTotals[$compId] = ($requestedTotals[$compId] ?? 0) + $qty;
                    $totalReferenceAmount += ($complementaryPrices[$compId] ?? 0) * $qty;
                }

                if (!$this->adminMode && $evaluator && $evaluator->hasRules()) {
                    $rowCart = [$principal->id => 1];
                    foreach ($complementaryItems as $compId => $qty) {
                        $rowCart[$compId] = ($rowCart[$compId] ?? 0) + $qty;
                    }
                    $rowEntry = ['ticket' => $principal->id, 'items' => $complementaryItems];
                    $previous = $this->event->rules_consider_previous_purchases
                        ? PreviousPurchases::forEvent($this->event, $email, null, $rut)
                        : [];

                    foreach ($evaluator->evaluate($rowCart, [$rowEntry], $previous) as $violation) {
                        $rule = $evaluator->rule((int) $violation['rule_id']);
                        if ($rule && $rule->scope === TicketRule::SCOPE_PURCHASE && $rule->rule === TicketRule::MIN) {
                            continue;
                        }
                        $errors[] = "Fila {$excelRow}: " . ($violation['text_es'] ?: $violation['message_es']);
                    }
                }

                $parsedRows[] = [
                    'email' => $email,
                    'name' => $name,
                    'lastname' => $lastname,
                    'gender' => $gender,
                    'nationality_country_id' => $nationality ? $nationality->id : null,
                    'rut' => $rut,
                    'passport' => $passport,
                    'country_id' => $countryId,
                    'city_id' => $cityId,
                    'custom_city' => $customCity,
                    'input_values' => $inputValues,
                    'principal_ticket_id' => $principal->id,
                    'principal_price' => (int) $principal->price,
                    'complementary_items' => $complementaryItems,
                    'complementary_prices' => $complementaryPrices,
                ];
            }

            if (count($errors) >= $maxErrors) {
                $errors[] = 'Se encontraron demasiados errores. Corrige el archivo y vuelve a intentar.';
                break;
            }
        }

        if (empty($parsedRows) && empty($errors)) {
            $errors[] = 'El Excel no contiene filas de participantes válidas.';
        }

        // Validaciones globales de cupo y reglas MIN por compra en modo público
        if (!$this->adminMode && !empty($requestedTotals)) {
            $ticketsById = $allTickets->keyBy('id');
            foreach ($requestedTotals as $ticketId => $qty) {
                $ticket = $ticketsById->get($ticketId);
                if ($ticket && $qty > $ticket->availableCount()) {
                    $errors[] = "No hay cupos suficientes para \"{$ticket->name}\": se solicitaron {$qty} y quedan {$ticket->availableCount()} disponibles.";
                }
            }

            if ($evaluator && $evaluator->hasRules()) {
                foreach ($evaluator->evaluate($requestedTotals, null, []) as $violation) {
                    $rule = $evaluator->rule((int) $violation['rule_id']);
                    if ($rule && $rule->scope === TicketRule::SCOPE_PURCHASE && $rule->rule === TicketRule::MIN) {
                        $errors[] = $violation['message_es'];
                    }
                }
            }
        }

        foreach ($errors as $message) {
            $bag->add('participants_excel', $message);
        }

        return [
            'ok' => empty($errors),
            'rows' => $parsedRows,
            'participants_count' => count($parsedRows),
            'total_reference_amount' => $totalReferenceAmount,
            'bag' => $bag,
        ];
    }

    private function failResult(MessageBag $bag): array
    {
        return [
            'ok' => false,
            'rows' => [],
            'participants_count' => 0,
            'total_reference_amount' => 0,
            'bag' => $bag,
        ];
    }

    /**
     * Respaldo de lectura cuando IOFactory falla por restricciones de is_readable() en Windows.
     */
    private function readSpreadsheetFallback(string $fullPath): ?array
    {
        if (!is_file($fullPath)) {
            return null;
        }

        $ext = strtolower((string) pathinfo($fullPath, PATHINFO_EXTENSION));
        if ($ext === 'csv') {
            $handle = @fopen($fullPath, 'rb');
            if (!$handle) {
                return null;
            }
            $rows = [];
            while (($line = fgetcsv($handle)) !== false) {
                $rows[] = $line;
            }
            fclose($handle);
            return $rows;
        }

        if ($ext !== 'xlsx' || !class_exists(\ZipArchive::class)) {
            return null;
        }

        $zip = new \ZipArchive();
        if ($zip->open($fullPath) !== true) {
            return null;
        }

        try {
            $sharedStrings = [];
            $sharedXml = $zip->getFromName('xl/sharedStrings.xml');
            if ($sharedXml !== false) {
                $sx = @simplexml_load_string($sharedXml);
                if ($sx !== false) {
                    foreach ($sx->si as $si) {
                        if (isset($si->t)) {
                            $sharedStrings[] = (string) $si->t;
                        } else {
                            $text = '';
                            foreach ($si->r as $run) {
                                $text .= (string) $run->t;
                            }
                            $sharedStrings[] = $text;
                        }
                    }
                }
            }

            $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
            if ($sheetXml === false) {
                return null;
            }

            $sxSheet = @simplexml_load_string($sheetXml);
            if ($sxSheet === false || !isset($sxSheet->sheetData)) {
                return null;
            }

            $rows = [];
            foreach ($sxSheet->sheetData->row as $rowNode) {
                $rowArr = [];
                foreach ($rowNode->c as $cell) {
                    $ref = (string) ($cell['r'] ?? '');
                    if (preg_match('/^([A-Z]+)/i', $ref, $m)) {
                        $colIdx = $this->colLettersToIndex($m[1]);
                    } else {
                        $colIdx = count($rowArr);
                    }

                    $type = (string) ($cell['t'] ?? '');
                    if ($type === 's') {
                        $idx = (int) $cell->v;
                        $val = $sharedStrings[$idx] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $val = isset($cell->is->t) ? (string) $cell->is->t : '';
                    } elseif ($type === 'b') {
                        $val = ((string) $cell->v) === '1' ? 'TRUE' : 'FALSE';
                    } else {
                        $val = isset($cell->v) ? (string) $cell->v : '';
                    }

                    while (count($rowArr) < $colIdx) {
                        $rowArr[] = null;
                    }
                    $rowArr[$colIdx] = $val;
                }
                $rows[] = $rowArr;
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    private function colLettersToIndex(string $letters): int
    {
        $letters = strtoupper($letters);
        $index = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - ord('A') + 1);
        }
        return max(0, $index - 1);
    }

    private function loadEventTickets(): Collection
    {
        if ($this->event->relationLoaded('tickets')) {
            return $this->event->tickets;
        }

        return $this->event->tickets()
            ->with('allowedWith:events_tickets.id')
            ->withCount(EventTicket::soldCountQuery())
            ->get();
    }

    private function resolveEvaluator(): ?TicketRuleEvaluator
    {
        if ($this->ruleEvaluator !== null) {
            return $this->ruleEvaluator;
        }

        $hasRules = $this->event->relationLoaded('ticketRules')
            ? $this->event->ticketRules->isNotEmpty()
            : $this->event->ticketRules()->exists();

        return $hasRules ? new TicketRuleEvaluator($this->event) : null;
    }

    private function mapHeaders(array $headerRow, Collection $textInputs, Collection $complementaries, MessageBag $bag): ?array
    {
        $baseAliases = [
            'email' => ['email', 'correo', 'correo electronico', 'e mail'],
            'name' => ['nombres', 'nombre', 'name'],
            'lastname' => ['apellidos', 'apellido', 'lastname'],
            'gender' => ['genero', 'sexo', 'gender'],
            'nationality' => ['nacionalidad', 'nationality'],
            'rut' => ['rut si nacionalidad chile', 'rut'],
            'passport' => ['dni pasaporte si extranjero', 'dni pasaporte', 'pasaporte', 'dni', 'passport'],
            'country' => ['pais de residencia', 'pais residencia', 'pais'],
            'region' => ['region si reside en chile', 'region'],
            'city' => ['ciudad comuna', 'ciudad', 'comuna'],
            'principal' => ['ticket principal', 'ticket'],
        ];

        $inputByNorm = [];
        foreach ($textInputs as $input) {
            $norm = $this->normalizeHeader($input->name);
            $inputByNorm['campo ' . $norm] = $input;
            $inputByNorm[$norm] = $input;
        }

        $compByNorm = [];
        foreach ($complementaries as $comp) {
            $norm = $this->normalizeHeader($comp->name);
            $compByNorm['complementario ' . $norm] = $comp;
            $compByNorm[$norm] = $comp;
        }

        $base = [];
        $inputs = [];
        $comps = [];

        foreach ($headerRow as $colIndex => $rawHeader) {
            $norm = $this->normalizeHeader((string) $rawHeader);
            if ($norm === '') {
                continue;
            }

            if (isset($compByNorm[$norm])) {
                $comps[$colIndex] = $compByNorm[$norm];
                continue;
            }

            if (isset($inputByNorm[$norm])) {
                $inputs[$colIndex] = $inputByNorm[$norm];
                continue;
            }

            foreach ($baseAliases as $key => $aliases) {
                if (isset($base[$key])) {
                    continue;
                }
                if (in_array($norm, $aliases, true)) {
                    $base[$key] = $colIndex;
                    break;
                }
            }
        }

        $requiredCols = ['email', 'name', 'lastname', 'principal'];
        if (!$this->adminMode) {
            $requiredCols[] = 'gender';
            $requiredCols[] = 'nationality';
            if ((bool) $this->event->show_location_fields) {
                $requiredCols[] = 'country';
                $requiredCols[] = 'city';
            }
        }

        foreach ($requiredCols as $req) {
            if (!isset($base[$req])) {
                $bag->add('participants_excel', 'El encabezado del Excel no coincide con la plantilla del evento. Descarga la plantilla actualizada e intenta nuevamente.');
                return null;
            }
        }

        return [
            'base' => $base,
            'inputs' => $inputs,
            'complementaries' => $comps,
        ];
    }

    private function isRowEmpty(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }
        return true;
    }

    private function parseGender(string $raw): ?string
    {
        $val = $this->normalizeText($raw);
        if ($val === '') {
            return null;
        }

        $map = [
            'femenino' => 'female',
            'female' => 'female',
            'mujer' => 'female',
            'f' => 'female',
            'masculino' => 'male',
            'male' => 'male',
            'hombre' => 'male',
            'm' => 'male',
            'no binario' => 'non_binary',
            'non binary' => 'non_binary',
            'non_binary' => 'non_binary',
            'nb' => 'non_binary',
            'otro' => 'other',
            'other' => 'other',
            'prefiere no responder' => 'other',
            'otro prefiere no responder' => 'other',
        ];

        return $map[$val] ?? null;
    }

    private function parseComplementaryQty(string $raw): ?int
    {
        if ($raw === '') {
            return 0;
        }

        $norm = $this->normalizeText($raw);
        if (in_array($norm, ['0', 'no', 'false', 'n', '-'], true)) {
            return 0;
        }
        if (in_array($norm, ['si', 'yes', 'true', 's', 'x'], true)) {
            return 1;
        }
        if (ctype_digit($raw) && (int) $raw >= 0) {
            return (int) $raw;
        }

        return null;
    }

    private function buildCountryIndex(): array
    {
        $index = [];
        foreach ($this->countries as $country) {
            $keys = [
                $this->normalizeText($country->name),
                $this->normalizeText($country->getTranslatedName('esp')),
                $this->normalizeText($country->getTranslatedName('eng')),
            ];
            foreach ($keys as $key) {
                if ($key !== '' && !isset($index[$key])) {
                    $index[$key] = $country;
                }
            }
        }
        return $index;
    }

    private function matchCountry(string $raw, array $countryIndex): ?Country
    {
        $norm = $this->normalizeText($raw);
        return $norm !== '' ? ($countryIndex[$norm] ?? null) : null;
    }

    private function buildCityIndex(): array
    {
        $index = [];
        foreach ($this->cities as $city) {
            $norm = $this->normalizeText($city->name);
            if ($norm !== '') {
                $index[$norm][] = $city;
            }
        }
        return $index;
    }

    private function matchChileCity(string $cityRaw, string $regionRaw, array $cityIndex): ?City
    {
        $cityNorm = $this->normalizeText($cityRaw);
        $candidates = $cityIndex[$cityNorm] ?? [];
        if (empty($candidates)) {
            return null;
        }

        if ($regionRaw !== '' && count($candidates) > 1) {
            $regionNorm = $this->normalizeText($regionRaw);
            foreach ($candidates as $candidate) {
                if ($candidate->region && $this->normalizeText($candidate->region->name) === $regionNorm) {
                    return $candidate;
                }
            }
        }

        return $candidates[0];
    }

    private function normalizeHeader(string $value): string
    {
        return $this->normalizeText($value);
    }

    private function normalizeText(?string $value): string
    {
        $value = trim(mb_strtolower((string) $value, 'UTF-8'));
        if ($value === '') {
            return '';
        }
        $value = strtr($value, [
            'á' => 'a', 'à' => 'a', 'ä' => 'a', 'â' => 'a', 'ã' => 'a', 'å' => 'a',
            'é' => 'e', 'è' => 'e', 'ë' => 'e', 'ê' => 'e',
            'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'î' => 'i',
            'ó' => 'o', 'ò' => 'o', 'ö' => 'o', 'ô' => 'o', 'õ' => 'o',
            'ú' => 'u', 'ù' => 'u', 'ü' => 'u', 'û' => 'u',
            'ñ' => 'n', 'ç' => 'c',
        ]);
        $value = preg_replace('/[^a-z0-9]+/', ' ', $value);
        return trim((string) $value);
    }
}
