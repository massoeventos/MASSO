<?php

namespace Tests\Unit;

use Illuminate\Support\Collection;
use Masso\City;
use Masso\Country;
use Masso\Event;
use Masso\EventInput;
use Masso\EventTicket;
use Masso\Excel\EventGroupExcelImport;
use Masso\Exports\EventGroupTemplateExport;
use Masso\Region;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPUnit\Framework\TestCase;

class EventGroupExcelTest extends TestCase
{
    private array $tempFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->tempFiles as $file) {
            if (is_file($file)) {
                @unlink($file);
            }
        }
        parent::tearDown();
    }

    private function makeFixtureEvent(): array
    {
        $chile = new Country(['name' => 'Chile', 'is_other' => false]);
        $chile->id = 1;
        $peru = new Country(['name' => 'Perú', 'is_other' => false]);
        $peru->id = 2;
        $countries = new Collection([$chile, $peru]);

        $rm = new Region(['name' => 'Metropolitana', 'country_id' => 1]);
        $rm->id = 13;
        $santiago = new City(['name' => 'Santiago', 'region_id' => 13]);
        $santiago->id = 100;
        $santiago->setRelation('region', $rm);
        $cities = new Collection([$santiago]);

        $yesterday = date('Y-m-d', strtotime('-2 days'));
        $tomorrow = date('Y-m-d', strtotime('+5 days'));
        $past = date('Y-m-d', strtotime('-10 days'));

        $tPrincipal = new EventTicket([
            'name' => 'Congreso General',
            'price' => 120000,
            'capacity' => 5,
            'max_per_purchase' => 1,
            'from' => $yesterday,
            'to' => $tomorrow,
            'is_active' => 1,
            'kind' => EventTicket::KIND_PRINCIPAL,
        ]);
        $tPrincipal->id = 10;
        $tPrincipal->sold_count = 3; // 2 disponibles
        $tPrincipal->setRelation('allowedWith', new Collection());

        $tExpired = new EventTicket([
            'name' => 'Preventa Cerrada',
            'price' => 80000,
            'capacity' => 10,
            'max_per_purchase' => 1,
            'from' => $past,
            'to' => $yesterday,
            'is_active' => 1,
            'kind' => EventTicket::KIND_PRINCIPAL,
        ]);
        $tExpired->id = 11;
        $tExpired->sold_count = 0;
        $tExpired->setRelation('allowedWith', new Collection());

        $tWorkshop = new EventTicket([
            'name' => 'Taller Práctico',
            'price' => 30000,
            'capacity' => 10,
            'max_per_purchase' => 1,
            'from' => $yesterday,
            'to' => $tomorrow,
            'is_active' => 1,
            'kind' => EventTicket::KIND_COMPLEMENTARY,
        ]);
        $tWorkshop->id = 12;
        $tWorkshop->sold_count = 0;
        $tWorkshop->setRelation('allowedWith', new Collection([$tPrincipal]));

        $inputText = new EventInput(['name' => 'Especialidad', 'type' => 'text', 'required' => 1]);
        $inputText->id = 50;
        $inputFile = new EventInput(['name' => 'Certificado Alumno', 'type' => 'file', 'required' => 1]);
        $inputFile->id = 51;

        $event = new Event([
            'name' => 'Congreso Anual',
            'show_location_fields' => true,
        ]);
        $event->id = 1;
        $event->setRelation('tickets', new Collection([$tPrincipal, $tExpired, $tWorkshop]));
        $event->setRelation('inputs', new Collection([$inputText, $inputFile]));
        $event->setRelation('ticketRules', new Collection());

        return compact('event', 'countries', 'cities');
    }

    private function writeExcelRows(array $rows): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        foreach ($rows as $rIdx => $row) {
            foreach ($row as $cIdx => $val) {
                $sheet->setCellValue([$cIdx + 1, $rIdx + 1], $val);
            }
        }
        $path = __DIR__ . DIRECTORY_SEPARATOR . 'masso_group_test_' . uniqid('', true) . '.xlsx';
        (new Xlsx($spreadsheet))->save($path);
        $this->tempFiles[] = $path;
        return $path;
    }

    public function test_template_export_builds_dynamic_headers_and_catalog_by_mode(): void
    {
        $fx = $this->makeFixtureEvent();

        $publicExport = new EventGroupTemplateExport($fx['event'], false, $fx['countries']);
        $publicSheets = $publicExport->sheets();
        $this->assertCount(2, $publicSheets);
        $this->assertSame(EventGroupTemplateExport::SHEET_PARTICIPANTS, $publicSheets[0]->title());
        $this->assertSame(EventGroupTemplateExport::SHEET_CATALOG, $publicSheets[1]->title());

        $headers = $publicSheets[0]->array()[0];
        $this->assertContains('[Campo] Especialidad *', $headers);
        $this->assertNotContains('[Campo] Certificado Alumno *', $headers);
        $this->assertContains('Ticket Principal *', $headers);
        $this->assertContains('[Complementario] Taller Práctico', $headers);
        $this->assertSame(['Congreso General'], $publicExport->getPrincipalTickets()->pluck('name')->all());

        $adminExport = new EventGroupTemplateExport($fx['event'], true, $fx['countries']);
        $this->assertSame(
            ['Congreso General', 'Preventa Cerrada'],
            $adminExport->getPrincipalTickets()->pluck('name')->all()
        );

        // Si un evento no tiene ningún ticket abierto al público, hace fallback a los configurados
        $closedOnlyEvent = clone $fx['event'];
        $closedTicket = clone $fx['event']->tickets->firstWhere('name', 'Preventa Cerrada');
        $closedOnlyEvent->setRelation('tickets', new Collection([$closedTicket]));
        $fallbackExport = new EventGroupTemplateExport($closedOnlyEvent, false, $fx['countries']);
        $this->assertSame(['Preventa Cerrada'], $fallbackExport->getPrincipalTickets()->pluck('name')->all());
    }

    public function test_import_parses_valid_rows_and_enforces_public_vs_admin_rules(): void
    {
        $fx = $this->makeFixtureEvent();
        $export = new EventGroupTemplateExport($fx['event'], false, $fx['countries']);
        $headers = $export->sheets()[0]->array()[0];

        $validFile = $this->writeExcelRows([
            $headers,
            ['uno@clinica.cl', 'Ana', 'Pérez', 'Femenino', 'Chile', '11.111.111-1', '', 'Chile', 'Metropolitana', 'Santiago', 'Cardiología', 'Congreso General', 'SI'],
            ['dos@clinica.cl', 'Luis', 'Gómez', 'Masculino', 'Perú', '', 'PE998877', 'Perú', '', 'Lima', 'Medicina Interna', 'Congreso General', 'NO'],
        ]);

        $importPublic = new EventGroupExcelImport($fx['event'], false, $fx['countries'], $fx['cities']);
        $res = $importPublic->parseAndValidate($validFile);

        $this->assertTrue($res['ok'], implode(' | ', $res['bag']->all()));
        $this->assertSame(2, $res['participants_count']);
        $this->assertSame(270000, $res['total_reference_amount']); // 120k + 30k + 120k
        $this->assertSame('111111111', $res['rows'][0]['rut']);
        $this->assertSame(100, $res['rows'][0]['city_id']);
        $this->assertSame([12 => 1], $res['rows'][0]['complementary_items']);
        $this->assertSame([50 => 'Cardiología'], $res['rows'][0]['input_values']);
        $this->assertSame('PE998877', $res['rows'][1]['passport']);
        $this->assertSame('Lima', $res['rows'][1]['custom_city']);

        // Excede cupo (quedan 2 disponibles de Congreso General) y usa RUT inválido
        $badPublicFile = $this->writeExcelRows([
            $headers,
            ['a@clinica.cl', 'Ana', 'Uno', 'Femenino', 'Chile', '11.111.111-9', '', 'Chile', 'Metropolitana', 'Santiago', 'Med', 'Congreso General', 'NO'],
            ['b@clinica.cl', 'Ana', 'Dos', 'Femenino', 'Chile', '12.345.678-5', '', 'Chile', 'Metropolitana', 'Santiago', 'Med', 'Congreso General', 'NO'],
            ['b@clinica.cl', 'Ana', 'Tres', 'Femenino', 'Chile', '12.345.678-5', '', 'Chile', 'Metropolitana', 'Santiago', 'Med', 'Preventa Cerrada', 'NO'],
        ]);

        $resBad = $importPublic->parseAndValidate($badPublicFile);
        $this->assertFalse($resBad['ok']);
        $allErrors = implode("\n", $resBad['bag']->all());
        $this->assertStringContainsString('RUT válido', $allErrors);
        $this->assertStringContainsString('repetido en el Excel', $allErrors);
        $this->assertStringContainsString('no está disponible para la venta pública', $allErrors);

        // Modo Admin permite Preventa Cerrada y exceder el cupo público restante
        $adminHeaders = (new EventGroupTemplateExport($fx['event'], true, $fx['countries']))->sheets()[0]->array()[0];
        $adminFile = $this->writeExcelRows([
            $adminHeaders,
            ['p1@clinica.cl', 'Juan', 'Uno', '', 'Chile', '11.111.111-1', '', '', '', '', '', 'Preventa Cerrada', 'SI'],
            ['p2@clinica.cl', 'Juan', 'Dos', '', 'Chile', '12.345.678-5', '', '', '', '', '', 'Congreso General', ''],
            ['p3@clinica.cl', 'Juan', 'Tres', '', 'Perú', '', 'PAS123', '', '', '', '', 'Congreso General', '0'],
            ['p4@clinica.cl', 'Juan', 'Cuatro', '', 'Perú', '', 'PAS456', '', '', '', '', 'Congreso General', '0'],
        ]);

        $importAdmin = new EventGroupExcelImport($fx['event'], true, $fx['countries'], $fx['cities']);
        $resAdmin = $importAdmin->parseAndValidate($adminFile);
        $this->assertTrue($resAdmin['ok'], implode(' | ', $resAdmin['bag']->all()));
        $this->assertSame(4, $resAdmin['participants_count']);
        $this->assertSame(11, $resAdmin['rows'][0]['principal_ticket_id']);

        // Un archivo generado con el formato estándar (headers con *) también importa en modo Admin con campos vacíos o cerrados
        $standardFileForAdmin = $this->writeExcelRows([
            $headers,
            ['p5@clinica.cl', 'Rosa', 'Mora', '', 'Chile', '11.111.111-1', '', '', '', '', '', 'Preventa Cerrada', 'NO'],
        ]);
        $resStandardAdmin = $importAdmin->parseAndValidate($standardFileForAdmin);
        $this->assertTrue($resStandardAdmin['ok'], implode(' | ', $resStandardAdmin['bag']->all()));
        $this->assertSame(11, $resStandardAdmin['rows'][0]['principal_ticket_id']);
    }
}
