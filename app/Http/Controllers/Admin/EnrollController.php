<?php

namespace Masso\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Maatwebsite\Excel\Excel as ExcelWriter;
use Maatwebsite\Excel\Facades\Excel;
use Masso\Event;
use Masso\EventTicket;
use Masso\Exports\EnrollmentsExport;
use Masso\Http\Requests\EventEnrollStoreRequest;
use Masso\Log;
use Masso\ParticipantCategory;
use Masso\Services\Enrollment\ManualEnrollmentService;
use Masso\Services\EnrollmentDataResolver;

class EnrollController extends AdminController
{
    private function upperValue($value)
    {
        if ($value === null) {
            return '';
        }

        if (is_int($value) || is_float($value)) {
            return $value;
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_array($value)) {
            $value = json_encode($value, JSON_UNESCAPED_UNICODE);
        }

        if (!is_string($value)) {
            $value = (string) $value;
        }

        // Do not uppercase file paths/URLs (keeps '/files/..' intact)
        if (stripos($value, '/files') !== false) {
            return $value;
        }

        return function_exists('mb_strtoupper')
            ? mb_strtoupper($value, 'UTF-8')
            : strtoupper($value);
    }

    private function upperRow(array $row)
    {
        $out = [];
        foreach ($row as $key => $value) {
            $upperKey = is_string($key) ? $this->upperValue($key) : $key;
            $out[$upperKey] = $this->upperValue($value);
        }
        return $out;
    }

    public function index(Request $request, $event)
    {
        $event = Event::where('id', $event)->firstOrFail();
        $filter = trim((string) $request->get('search', ''));
        $categoryFilter = $request->get('category');

        $assistantsQuery = $event->assistants()
            ->select('events_enroll.*')
            ->leftJoin('payments', 'payments.id', '=', 'events_enroll.payment_id')
            ->leftJoin('customers', 'customers.id', '=', 'payments.customer_id')
            ->leftJoin('payments_detail', 'payments_detail.id', '=', 'events_enroll.payment_detail_id')
            ->leftJoin('customers as detail_customers', 'detail_customers.id', '=', 'payments_detail.customer_id')
            ->with([
                'ticket.categories',
                'payment.customer',
                'payment.coupon',
                'payment.consents',
                'payment.inputValues.eventInput',
                'payment.transactions',
                'paymentDetail.parent.ticket',
                'paymentDetail.customer.city.region.country',
                'paymentDetail.customer.country',
                'paymentDetail.customer.nationalityCountry',
                'participantCategory',
                'cityRel.region.country',
                'countryRel',
                'nationalityCountry',
            ])
            ->orderBy('events_enroll.created_at', 'DESC')
            ->orderBy('events_enroll.id', 'DESC');

        if ($filter !== '') {
            $like = '%' . $filter . '%';
            $assistantsQuery->where(function ($q) use ($like) {
                $q->whereRaw("COALESCE(NULLIF(detail_customers.name, ''), NULLIF(customers.name, ''), NULLIF(payments.name, ''), events_enroll.name) LIKE ?", [$like])
                    ->orWhereRaw("COALESCE(NULLIF(detail_customers.lastname, ''), NULLIF(customers.lastname, ''), NULLIF(payments.lastname, ''), events_enroll.lastname) LIKE ?", [$like])
                    ->orWhereRaw("CONCAT(COALESCE(NULLIF(detail_customers.name, ''), NULLIF(customers.name, ''), NULLIF(payments.name, ''), events_enroll.name), ' ', COALESCE(NULLIF(detail_customers.lastname, ''), NULLIF(customers.lastname, ''), NULLIF(payments.lastname, ''), events_enroll.lastname)) LIKE ?", [$like])
                    ->orWhereRaw("COALESCE(NULLIF(detail_customers.email, ''), NULLIF(customers.email, ''), NULLIF(payments.email, ''), events_enroll.email) LIKE ?", [$like]);
            });
        }

        if ($categoryFilter !== null && $categoryFilter !== '') {
            if ($categoryFilter === 'asistente') {
                $asistenteId = ParticipantCategory::where('slug', ParticipantCategory::DEFAULT_SLUG)->value('id');
                $assistantsQuery->where(function ($q) use ($asistenteId) {
                    $q->whereNull('events_enroll.participant_category_id');
                    if ($asistenteId) {
                        $q->orWhere('events_enroll.participant_category_id', $asistenteId);
                    }
                });
            } elseif (ctype_digit((string) $categoryFilter)) {
                $assistantsQuery->where('events_enroll.participant_category_id', (int) $categoryFilter);
            }
        }

        if (isset($_GET['download'])) {
            $_assistant = $assistantsQuery->get();
            $assistants = [];
            $invoices = [];
            $descriptions_invoices = [];
            $categories_invoices = [];
            $participant_categories_invoices = [];
            $without_payment = [];

            foreach ($_assistant as $a):
                // get data payment
                $data_payment = [
                    'Folio'=>'',
                    'Fecha de Pago' => '',
                    'Total Pago' => '',
                    'Cupón aplicado' => '',
                    'Dte' => '',
                    'Documento' => '',
                    'Forma Pago' => '',
                    'Tipo de Pago' => '',
                    'Tarjeta' => '',
                    'Cod. Autorización' => '',
                    'Acepta Privacidad y Términos' => '',
                    'Versión Política' => '',
                    'Acepta Marketing Masso' => '',
                    'Acepta Auspiciadores' => '',
                    'Fecha Consentimiento' => '',
                    'IP Consentimiento' => '',
                    'gender' => ''
                ];

                $asistant_payment = $a->payment;
                $exportGroupKey = $asistant_payment !== null
                    ? ($asistant_payment->isGroup() ? ($asistant_payment->id . ':' . $a->resolvedParticipantKey()) : (string) $asistant_payment->id)
                    : null;

                if ($asistant_payment !== null && !in_array($exportGroupKey, $invoices, true)) {
                    $invoices[] = $exportGroupKey;
                    $hasEntries = !$asistant_payment->isGroup() && $asistant_payment->details()->whereNotNull('parent_id')->exists();
                    foreach ($_assistant as $assis):
                        $assisGroupKey = ($assis->payment_id && $asistant_payment->id == $assis->payment_id)
                            ? ($asistant_payment->isGroup() ? ($asistant_payment->id . ':' . $assis->resolvedParticipantKey()) : (string) $asistant_payment->id)
                            : null;
                        if ($assisGroupKey === $exportGroupKey):
                            $descriptions_invoices[$exportGroupKey][] = $assis->ticket ? $assis->ticket->name : '';

                            $pCatName = $assis->participantCategoryName();
                            if (!in_array($pCatName, $participant_categories_invoices[$exportGroupKey] ?? [])) {
                                $participant_categories_invoices[$exportGroupKey][] = $pCatName;
                            }

                            // con entradas, la categoría es la de los principales
                            // (un complementario suele estar en varias)
                            if ($hasEntries && $assis->ticket && $assis->ticket->isComplementary())
                                continue;
                            // un ticket puede estar en varias categorías
                            if ($assis->ticket) {
                                foreach ($assis->ticket->categories as $ticketCategory)
                                    if (!in_array($ticketCategory->name, $categories_invoices[$exportGroupKey] ?? []))
                                        $categories_invoices[$exportGroupKey][] = $ticketCategory->name;
                            }
                        endif;
                    endforeach;

                    if ($asistant_payment !== null) {
                        $data_payment_ = [
                            'Folio' => '' . $asistant_payment->id,
                            'Fecha de Pago' => date('d-m-Y H:i', strtotime($asistant_payment->created_at)),
                            'Total Pago' => '' . $asistant_payment->amount,
                            'Cupón aplicado' => $asistant_payment->coupon ? $asistant_payment->coupon->code : '',
                            'Dte' => $asistant_payment->dte,
                            'Documento' => $asistant_payment->dte != '' ? route('payments.dte', $asistant_payment->id) : '',
                            'Forma Pago' => $asistant_payment->managment,
                            'Tipo de Pago' => '',
                            'Tarjeta' => '',
                            'Cod. Autorización' => '',
                            'Método de facturación' => $asistant_payment->billing_method_print,
                            'FACT. Razón social' => $asistant_payment->getInvoiceDataField('business_name'),
                            'FACT. RUT' => $asistant_payment->getInvoiceDataField('rut'),
                            'FACT. Giro' => $asistant_payment->getInvoiceDataField('business_activity'),
                            'FACT. Dirección' => $asistant_payment->getInvoiceDataField('address'),
                            'FACT. Ciudad' => $asistant_payment->getInvoiceDataField('city'),
                            'FACT. Teléfono' => $asistant_payment->getInvoiceDataField('phone'),
                            'FACT. Observación' => $asistant_payment->getInvoiceDataField('note'),
                            'Acepta Privacidad y Términos' => '',
                            'Versión Política' => '',
                            'Acepta Marketing Masso' => '',
                            'Acepta Auspiciadores' => '',
                            'Fecha Consentimiento' => '',
                            'IP Consentimiento' => '',
                            'gender' => $asistant_payment->isGroup() ? $a->gender : $asistant_payment->gender,
                        ];

                        $consentsByType = $asistant_payment->consents->keyBy('consent_type');
                        if ($consentsByType->isNotEmpty()) {
                            $privacyConsent = $consentsByType->get(\Masso\CustomerConsent::TYPE_PRIVACY_AND_TERMS);
                            $marketingConsent = $consentsByType->get(\Masso\CustomerConsent::TYPE_MARKETING_MASSO);
                            $sponsorConsent = $consentsByType->get(\Masso\CustomerConsent::TYPE_SPONSOR_SHARING);

                            $data_payment_['Acepta Privacidad y Términos'] = $privacyConsent ? ($privacyConsent->accepted ? 'SI' : 'NO') : '';
                            $data_payment_['Versión Política'] = $privacyConsent ? (string) $privacyConsent->policy_version : '';
                            $data_payment_['Acepta Marketing Masso'] = $marketingConsent ? ($marketingConsent->accepted ? 'SI' : 'NO') : '';
                            $data_payment_['Acepta Auspiciadores'] = $sponsorConsent ? ($sponsorConsent->accepted ? 'SI' : 'NO') : 'NO APLICA';
                            $data_payment_['Fecha Consentimiento'] = $privacyConsent && $privacyConsent->accepted_at
                                ? $privacyConsent->accepted_at->format('d-m-Y H:i:s')
                                : '';
                            $data_payment_['IP Consentimiento'] = $privacyConsent ? (string) $privacyConsent->ip_address : '';
                        }

                        $payment_transaction = $asistant_payment->transactions->first();

                        if ($payment_transaction !== null) {
                            $data_payment_['Tipo de Pago'] = $payment_transaction->typePayment();
                            $data_payment_['Tarjeta'] = $payment_transaction->card_number;
                            $data_payment_['Cod. Autorización'] = $payment_transaction->auth_code;
                        }

                        $data_payment = array_merge($data_payment, $data_payment_);
                    }

                    // Con entradas, cada principal con sus complementarios
                    // ("Congreso (con Taller)"), como en el pago y los correos.
                    $tickets = $hasEntries
                        ? $asistant_payment->getEvent()
                        : ($descriptions_invoices[$exportGroupKey] ?? []);

                    $enr = [
                        'Evento' => $event->name,
                        'Ticket' => implode('  ||  ', is_array($tickets) ? $tickets : []),
                        'Categoría' => implode('  ||  ', $categories_invoices[$exportGroupKey] ?? []),
                        'Categoría Participante' => implode('  ||  ', $participant_categories_invoices[$exportGroupKey] ?? [ParticipantCategory::DEFAULT_NAME]),
                        'Origen' => $asistant_payment->isManual() ? 'Agregado manualmente' : ($asistant_payment->isGroup() ? 'Compra grupal' : 'Compra'),
                        'Fecha Inscripcion' => date('d-m-Y H:i', strtotime($a->created_at)),
                        'Nombre' => $a->name,
                        'Apellido' => $a->lastname,
                        'RUT' => $a->rut_print,
                        'DNI / Pasaporte' => $a->passport,
                        'Email' => $a->email,
                        'Nacionalidad' => $a->nationalityCountry ? $a->nationalityCountry->name : null,
                        'País' => $a->deepCountry ? $a->deepCountry->name : null,
                        'Región' => $a->cityRel ? $a->cityRel->region->name : null,
                        'Ciudad' => $a->cityRel ? $a->cityRel->name : $a->custom_city,
                    ];

                    // Las respuestas a los campos dinámicos del evento ya están
                    // normalizadas en event_input_values (ítem 1.5), con el
                    // nombre original de la pregunta. La columna real (en $enr /
                    // $data_payment) sigue ganando si por algún motivo coincidiera
                    // una clave (mergeWithColumns aplica esa regla como defensa).
                    $additional = [];
                    $participantId = $asistant_payment->isGroup() && $a->paymentDetail ? $a->paymentDetail->customer_id : null;
                    $inputValuesToExport = $participantId
                        ? $asistant_payment->inputValues->where('customer_id', $participantId)
                        : $asistant_payment->inputValues->whereNull('customer_id');
                    foreach ($inputValuesToExport as $inputValue) {
                        if ($inputValue->eventInput) {
                            $additional[$inputValue->eventInput->name] = $inputValue->value;
                        }
                    }

                    $assistants[] = EnrollmentDataResolver::mergeWithColumns(
                        array_merge($enr, $data_payment),
                        $additional
                    );
                } elseif ($asistant_payment === null) {
                    // Sin pago (agregados desde el admin y registros
                    // antiguos): una fila por inscrito, al final para que el
                    // orden de columnas siga saliendo de una compra.
                    $without_payment[] = array_merge([
                        'Evento' => $event->name,
                        'Ticket' => $a->ticket ? $a->ticket->name : '',
                        'Categoría' => $a->ticket ? $a->ticket->categories->pluck('name')->implode('  ||  ') : '',
                        'Categoría Participante' => $a->participantCategoryName(),
                        'Origen' => $a->isManual() ? 'Agregado manualmente' : 'Registro sin pago',
                        'Fecha Inscripcion' => date('d-m-Y H:i', strtotime($a->created_at)),
                        'Nombre' => $a->name,
                        'Apellido' => $a->lastname,
                        'RUT' => $a->rut_print,
                        'DNI / Pasaporte' => $a->passport,
                        'Email' => $a->email,
                        'Nacionalidad' => $a->nationalityCountry ? $a->nationalityCountry->name : null,
                        'País' => $a->deepCountry ? $a->deepCountry->name : null,
                        'Región' => $a->cityRel ? $a->cityRel->region->name : null,
                        'Ciudad' => $a->cityRel ? $a->cityRel->name : $a->custom_city,
                    ], $data_payment);
                }
            endforeach;
            $assistants = array_merge($assistants, $without_payment);

            if (empty($assistants)) {
                \Session::flash('error_alert', 'No hay inscritos para exportar con los filtros actuales.');
                return \Redirect::route('enrolls.index', $event->id);
            }

            // Paso 1: Capturar el orden original de claves del primer asistente
            $baseKeys = array_keys(reset($assistants));

            // Paso 2: Reunir todas las claves posibles
            $allKeys = $baseKeys;

            foreach ($assistants as $row) {
                foreach (array_keys($row) as $key) {
                    if (!in_array($key, $allKeys)) {
                        $allKeys[] = $key; // agrega nuevos campos al final
                    }
                }
            }

            // Unificar claves relacionadas a género en una sola base 'gender'
            $normalizedKeys = [];
            $hasGenderKey = false;
            foreach ($allKeys as $key) {
                $upper = mb_strtoupper($key, 'UTF-8');
                if (in_array($upper, ['GÉNERO', 'GENERO', 'GENDER'])) {
                    if (!$hasGenderKey) {
                        $normalizedKeys[] = 'gender';
                        $hasGenderKey = true;
                    }
                    continue;
                }

                if (!in_array($key, $normalizedKeys, true)) {
                    $normalizedKeys[] = $key;
                }
            }
            if (!$hasGenderKey) {
                $normalizedKeys[] = 'gender';
            }
            $allKeys = $normalizedKeys;

            // Paso 3: Normalizar filas con todas las claves
            $normalized = [];
            $rawAssistants = $assistants; // para depurar valores originales antes de normalizar

            foreach ($assistants as $row) {
                // Mantener el orden de columnas según $allKeys evita corrimientos (ej: género)
                $orderedRow = [];
                foreach ($allKeys as $key) {
                    $orderedRow[$key] = array_key_exists($key, $row) ? $row[$key] : '';
                }
                $normalized[] = $orderedRow;
            }

            // Mapear gender al label y moverlo a clave definitiva GÉNERO
            $normalized = array_map(function ($row) {
                $genderKey = null;
                foreach ($row as $key => $value) {
                    $upper = mb_strtoupper($key, 'UTF-8');
                    if (in_array($upper, ['GÉNERO', 'GENERO', 'GENDER'])) {
                        $genderKey = $key;
                        break;
                    }
                }

                $label = '';
                if ($genderKey !== null) {
                    $raw = trim((string) $row[$genderKey]);
                    $val = mb_strtolower($raw, 'UTF-8');
                    switch ($val) {
                        case 'female':
                            $label = 'FEMENINO';
                            break;
                        case 'male':
                            $label = 'MASCULINO';
                            break;
                        case 'non_binary':
                            $label = 'NO BINARIO';
                            break;
                        case 'other':
                            $label = 'OTRO / PREFIERE NO RESPONDER';
                            break;
                        default:
                            $label = $raw;
                            break;
                    }
                    unset($row[$genderKey]);
                }

                $row['GÉNERO'] = $label;
                return $row;
            }, $normalized);

            // Convert headers + values to uppercase for the downloaded spreadsheet
            $normalized = array_map(function ($row) {
                return $this->upperRow($row);
            }, $normalized);

            // Debug detallado para detectar corrimientos de columnas
            if (isset($_GET['debug']) && $_GET['debug'] == 1) {
                echo '<pre>';
                echo "# allKeys\n";
                print_r($allKeys);
                echo "\n# Primera fila (antes de normalizar)\n";
                print_r($rawAssistants[0] ?? []);
                echo "\n# Primera fila (después de normalizar y upper)\n";
                print_r($normalized[0] ?? []);
                echo '</pre>';
                exit;
            }

            $headings = array_keys($normalized[0] ?? []);
            $rowsForExport = array_map('array_values', $normalized);

            return Excel::download(
                new EnrollmentsExport($rowsForExport, $headings),
                'inscritos-' . $event->name . '.xls',
                ExcelWriter::XLS
            );
        }

        $assistants = $assistantsQuery->get();

        $sum_payments = 0;
        $folio_total = [];

        foreach ($assistants as $assistant):
            $p = $assistant->payment;
            if ($p && !array_key_exists($p->id, $folio_total)) {
                $folio_total[$p->id] = (int) $p->amount;
            }
        endforeach;

        foreach ($folio_total as $value) {
            $sum_payments += $value;
        }

        $total_format = number_format($sum_payments, 0, ',', '.');
        $title = 'Listado de Asistentes';

        // Con entradas, los complementarios también son inscritos: personas =
        // inscritos que no cuelgan de otra entrada.
        $people = null;
        if ($event->usesEntries()) {
            $people = $assistants->filter(fn ($a) => !$a->paymentDetail || !$a->paymentDetail->parent_id)->count();
        }

        $categories = ParticipantCategory::ordered()->get();

        return view('admin.general.enroll.index', compact(
            'event',
            'assistants',
            'title',
            'total_format',
            'people',
            'categories',
            'categoryFilter'
        ));
    }

    public function create($event)
    {
        $event = Event::where('id', $event)->firstOrFail();
        $title = 'Crear Asistente';
        $categories = ParticipantCategory::active()->ordered()->get();
        $tickets = $event->tickets()->withCount(EventTicket::soldCountQuery())->get();
        $inputs = $event->inputs()->get();

        return view('admin.general.enroll.create', compact('title', 'event', 'categories', 'tickets', 'inputs'));
    }

    public function store(EventEnrollStoreRequest $request, $event, ManualEnrollmentService $service)
    {
        $event = Event::where('id', $event)->firstOrFail();

        try {
            $result = $service->create($event, $request->all(), $request);
            $payment = $result['payment'];
            $customer = $result['customer'];

            $category = ParticipantCategory::find($request->input('participant_category_id'));
            $categoryLabel = $category ? $category->name : ParticipantCategory::DEFAULT_NAME;

            Log::create([
                'area' => 'Inscritos',
                'module' => 'Asistentes',
                'action' => 'Creó inscripción manual #' . $payment->id . ' (' . $categoryLabel . ') para ' . $customer->email,
                'user_id' => \Auth::user()->id,
            ]);

            $emailNote = $payment->notified === 0
                ? ' El correo de confirmación quedó en cola para envío.'
                : ' Sin envío de correo (opción desmarcada).';

            \Session::flash('success_alert', 'El asistente ha sido inscrito exitosamente.' . $emailNote);
            return \Redirect::route('enrolls.index', $event->id);
        } catch (\Throwable $e) {
            \Log::error('Error creando inscripción manual: ' . $e->getMessage(), ['trace' => $e->getTraceAsString()]);
            \Session::flash('error_alert', 'Ocurrió un error al procesar la operación. Favor intente nuevamente.');
            return \Redirect::back()->withInput();
        }
    }

    public function show($event, $id)
    {
        $event = Event::where('id', $event)->firstOrFail();
        $assistant = $event->assistants()
            ->with([
                'payment.customer',
                'payment.inputValues.eventInput',
                'paymentDetail.customer.city.region.country',
                'paymentDetail.customer.country',
                'paymentDetail.customer.nationalityCountry',
                'participantCategory',
                'ticket',
                'cityRel.region.country',
                'countryRel',
                'nationalityCountry',
            ])
            ->where('id', $id)
            ->first();

        if (empty($assistant)) {
            abort(404);
        }

        $assistant->processData();
        $title = 'Ficha Asistente ' . $event->name;

        $categories = ParticipantCategory::active()->ordered()->get();
        if ($assistant->participantCategory && !$categories->contains('id', $assistant->participantCategory->id)) {
            $categories->push($assistant->participantCategory);
        }

        return view('admin.general.enroll.show', compact('event', 'title', 'assistant', 'categories'));
    }

    public function updateCategory(Request $request, $event, $id, ManualEnrollmentService $service)
    {
        $event = Event::where('id', $event)->firstOrFail();
        $assistant = $event->assistants()->where('id', $id)->firstOrFail();

        $validated = $request->validate([
            'participant_category_id' => 'required|exists:participant_categories,id',
        ]);

        $categoryId = (int) $validated['participant_category_id'];
        $category = ParticipantCategory::findOrFail($categoryId);

        $service->updateCategory($assistant, $categoryId);

        Log::create([
            'area' => 'Inscritos',
            'module' => 'Asistentes',
            'action' => 'Actualizó categoría de inscrito #' . $assistant->id . ' a ' . $category->name,
            'user_id' => \Auth::user()->id,
        ]);

        \Session::flash('success_alert', 'Categoría actualizada a «' . $category->name . '».');
        return \Redirect::route('enrolls.show', [$event->id, $assistant->id]);
    }

    public function destroy($event, $id, ManualEnrollmentService $service)
    {
        $event = Event::where('id', $event)->firstOrFail();
        $assistant = $event->assistants()->with(['payment', 'paymentDetail.ticket'])->where('id', $id)->first();

        if (empty($assistant)) {
            \Session::flash('error_alert', 'No se encontró el inscrito indicado.');
            return \Redirect::back()->withInput();
        }

        Log::create([
            'area' => 'Inscritos',
            'module' => 'Asistentes',
            'action' => 'Eliminó al inscrito ' . $assistant->getName(),
            'user_id' => \Auth::user()->id,
        ]);

        $service->deleteEnrollment($assistant);

        \Session::flash('success_alert', 'El inscrito ha sido eliminado exitosamente.');
        return \Redirect::route('enrolls.index', $event->id);
    }
}
