<?php
namespace Masso\Http\Controllers\Admin;
use Masso\Http\Requests\PaymentStoreRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Masso\Http\Requests\PaymentUpdateRequest;
use Masso\Mail\OrderPayment;
use Masso\Behaviors\Facto;
use Masso\Client;
use Masso\Country;
use Masso\Payment;
use Masso\Event;
use Masso\EventEnroll;
use Masso\EventTicket;
use Masso\Log as MassoLog;
use Masso\ParticipantCategory;
use Masso\PaymentDetail;
use Masso\Services\LegacySerializedData;
use Masso\Services\EnrollmentDataResolver;
use Masso\Services\GroupPayment\GroupPaymentService;
use Masso\Excel\EventGroupExcelImport;
use Masso\Exports\EventGroupTemplateExport;
use Masso\Task;
use Masso\Customer;
use Illuminate\Support\Facades\Validator;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Facades\Excel;

class PaymentController extends AdminController
{
    public function index(Request $request)
    {
        $filter  = $request->get('search');
        $status = $request->get('status', null);
        $event = $request->get('event', null);
        $includeManual = $request->boolean('include_manual');

        // Un pago vinculado a un Customer (Bloque 3) deja name/lastname en
        // NULL en la propia fila -- el dato real vive en customers, y el
        // accessor de Payment lo resuelve solo en PHP, no en SQL. El JOIN +
        // COALESCE deja buscar/filtrar sobre el dato real sin importar de
        // dónde venga; CONCAT además permite calzar "Nombre Apellido"
        // completo aunque estén repartidos en dos columnas.
        $payments = Payment::select('payments.*')
            ->with('details')
            ->leftJoin('customers', 'customers.id', '=', 'payments.customer_id')
            ->orderBy('payments.created_at', 'DESC');

        if (!$includeManual) {
            $payments->where(function ($query) {
                $query->whereNull('payments.managment')
                    ->orWhere('payments.managment', '!=', Payment::MANAGMENT_MANUAL);
            });
        }

        if( !is_null($filter) && $filter!='' )
            $payments = $payments->where(function($query) use ($filter) {
                return $query->where('payments.id', 'LIKE', '%'.$filter.'%')
                        ->orWhereRaw('COALESCE(customers.name, payments.name) LIKE ?', ['%'.$filter.'%'])
                        ->orWhereRaw('COALESCE(customers.lastname, payments.lastname) LIKE ?', ['%'.$filter.'%'])
                        ->orWhereRaw("CONCAT(COALESCE(customers.name, payments.name), ' ', COALESCE(customers.lastname, payments.lastname)) LIKE ?", ['%'.$filter.'%']);
            });

        if( !is_null($event) && $event!='')
            $payments = $payments->where(function($query) use ($event) {
                return $query->where('payments.event_id', $event);
            });

        if( !is_null($status) && $status!='')
            $payments = $payments->where(function($query) use ($filter, $status) {
                $status = ($status == 1) ? 'pagado' : 'pending';
                return $query->where('payments.status', 'LIKE', $status);
            });

        $payments = $payments->paginate(20);

        $events = Event::orderBy('name', 'desc')->pluck('name', 'id');

        $title = 'Listado de Pagos';
        return view('admin.general.payments.index', compact('payments', 'title', 'events', 'event', 'includeManual') );
    }

    public function searchFolio(Request $request)
    {
        $payment_id = $request->get('folio', null);
        $event = $request->get('event', null);
        $payments = Payment::orderBy('created_at', 'DESC');

        if ( !is_null($payment_id) && $payment_id != '' ):
            $payments = Payment::where('id', 'like', '%'.$payment_id.'%');
        endif;

        $payments = $payments->paginate(20);
        $events = Event::where('status', '1')->orderBy('name', 'desc')->pluck('name', 'id');

        $title = 'Listado de Pagos';
        return view('admin.general.payments.index', compact('payments', 'title', 'events', 'event', 'includeManual') );
    }

    public function dte( $id ){

        $payment = Payment::where('status', 'pagado')->where('id', $id)->first();

        if( empty($payment) ):
            \Session::flash('error_alert', 'Ocurrió un error al procesar la operación. Favor intente nuevamente');
            return \Redirect::back()->withInput();
        endif;

        if( !$payment->canEmitDte() ):
            \Session::flash('error_alert', 'No se puede emitir boleta electrónica para una inscripción manual, gratuita o ya emitida.');
            return \Redirect::back()->withInput();
        endif;


        if( empty($payment->dte) ):
            \Session::flash('error_alert', 'El pago indicado no tiene un DTE asociado.');
            return \Redirect::back()->withInput();
        endif;


        if( empty($payment->document) || !\Storage::exists( $payment->document ) ):

            \Session::flash('error_alert', 'El documento no está almacenado en el servidor, debe obtenerlo a través de FACTO DTE '.$payment->dte.'.');
            return \Redirect::back()->withInput();

        endif;

        return response()->download(storage_path('app/'.$payment->document));

    }
    
    /**
     * Confirmar pago
     */
    public function ticket( Request $request, $id ){
        $payment = Payment::where('status', 'pagado')->where('id', $id)->first();
        $data = $request->all();

        if( isset($data['pending_pay']) && $data['pending_pay'] == 1 ):
            $payment = Payment::where('status', 'pending')->where('id', $id)->first();
            if (empty($payment)) {
                \Session::flash('error_alert', 'El pago indicado no está pendiente o no existe.');
                return \Redirect::back()->withInput();
            }

            $payment->status = 'pagado';

            if ($payment->isGroup()) {
                $payment->save();

                if ($request->boolean('approve_participants')) {
                    $approved = app(GroupPaymentService::class)->approvePendingParticipants(
                        $payment,
                        $request->boolean('send_participant_emails')
                    );
                    \Session::flash('success_alert', "El pago ha sido confirmado y se inscribieron {$approved} asistente(s).");
                } else {
                    \Session::flash('success_alert', 'El pago grupal ha sido confirmado. Ahora puedes revisar y aprobar a los asistentes en esta ficha.');
                }

                return \Redirect::route('payments.show', $payment->id);
            }

            try {
                if ($payment->type == 'custom') {
                    // name/lastname/email ya no se copian: al setear
                    // payment_detail_id, EventEnroll las resuelve a través del
                    // payment vinculado (ver EventEnroll::linkedPayment()).
                    $detail = PaymentDetail::where('payment_id', $payment->id)->first();

                    if (!$detail) {
                        Log::info('Ha ocurrido un error [custom]: pago sin PaymentDetail asociado, id=' . $payment->id);
                        \Session::flash('error_alert', 'Ocurrió un error al procesar la operación: no se encontró el detalle del pago. [e:custom-no-detail]');
                        return \Redirect::route('payments.show', $payment->id)->withInput();
                    }

                    $payment_data = LegacySerializedData::safeUnserialize($payment->data);
                    // event_id/ticket_id son columnas reales (en payments y en
                    // el PaymentDetail ya cargado arriba) -- desde que
                    // payments.data dejo de escribirse (Bloque 3), leerlos del
                    // blob siempre daba [] y tiraba "undefined array key",
                    // mostrado como "[e:custom]".
                    $ticket_id = $detail->ticket_id;
                    $event_id = $payment->event_id;

                    $enroll = new EventEnroll();
                    $enroll->event_id = $event_id;
                    $enroll->passport = '';
                    $enroll->phone = '';
                    $enroll->profession = '';
                    $enroll->speciality = '';
                    $enroll->workplace = '';
                    $enroll->city = '';
                    $enroll->country = '';
                    $enroll->ticket_id = $ticket_id;
                    $enroll->data = $payment->data;
                    $enroll->data_json = EnrollmentDataResolver::extraFields($payment_data);
                    $enroll->payment_id = $payment->id;
                    $enroll->payment_detail_id = $detail->id;
                    $enroll->save();

                    $detail->status = PaymentDetail::STATUS_CONFIRMED;
                    $detail->save();

                    $payment->has_inscription = 1;
                }
            } catch (\Throwable $e) {
                Log::info('Ha ocurrido un error [custom]: ');
                Log::info($e);
                Log::info('Fin error');
                \Session::flash('error_alert', 'Ocurrió un error al procesar la operación. Favor intente nuevamente. [e:custom]');
                return \Redirect::route('payments.show', $payment->id)->withInput();
            }
            $payment->save();
            $payment->updateTicketStock();

            PaymentDetail::where('payment_id', $payment->id)
                ->update(['status' => PaymentDetail::STATUS_CONFIRMED]);

            \Session::flash('success_alert', 'El pago ha sido confirmado exitosamente.');
            return \Redirect::route('payments.show', $payment->id)->withInput();
        endif;


        if( empty($payment) ):
            \Session::flash('error_alert', 'Ocurrió un error al procesar la operación. Favor intente nuevamente');
            return \Redirect::back()->withInput();
        endif;

        if( !$payment->canEmitDte() ):
            \Session::flash('error_alert', 'No se puede emitir boleta electrónica para una inscripción manual, gratuita o ya emitida.');
            return \Redirect::back()->withInput();
        endif;



        if( !empty($payment->dte) ):
            \Session::flash('error_alert', 'El pago indicado ya tiene un DTE asociado.');
            return \Redirect::back()->withInput();
        endif;

        if( empty($data['description']) ):
            \Session::flash('error_alert', 'Ocurrió un error al procesar la operación. Favor intente nuevamente');
            return \Redirect::back()->withInput();
        endif;

        // $payment->passport ya resuelve vía accessor (Customer si está
        // vinculado) -- antes se leía del blob payments.data, que dejó de
        // escribirse (Bloque 3) y siempre daba "undefined array key" acá.
        $passport = $payment->passport;

        $description = $data['description'];
        $client_name = $payment->name . ' '. $payment->lastname;
        $reference_user = (!empty($data['reference'])) ? ' - '.$data['reference'] : '- Pago Web '.$payment->id;
        $reference   = $client_name . $reference_user;

        $tipo_dte = Facto::getETicketType();
        $client = Facto::getClient();
        $oc_fecha = date('Y-m-d', strtotime($payment->created_at));
        $fecha_emision = date('Y-m-d');

        $cadena_xml = "
            <documento xsi:type='urn:emitir_dte'>
                <encabezado xsi:type='urn:encabezado'>
                    <tipo_dte xsi:type='xsd:string'>".Facto::encoding($tipo_dte)."</tipo_dte>
                    <fecha_emision xsi:type='xsd:date'>".Facto::encoding($fecha_emision)."</fecha_emision>
                    <condiciones_pago xsi:type='xsd:string'><![CDATA[".Facto::encoding(0)."]]></condiciones_pago>
                    <orden_compra_num xsi:type='xsd:string'>".Facto::encoding($payment->id)."</orden_compra_num>
                    <orden_compra_fecha xsi:type='xsd:date'>".Facto::encoding($oc_fecha)."</orden_compra_fecha>
                    <receptor_razon xsi:type='xsd:string'>".Facto::encoding($client_name)."</receptor_razon>
                </encabezado>

                <detalles xsi:type='urn:detalles'>";
                $cadena_xml .= "
                <detalle xsi:type='urn:detalle'>
                    <cantidad xsi:type='xsd:int'>".Facto::encoding(1)."</cantidad>
                    <unidad xsi:type='xsd:string'>unid</unidad>
                    <glosa xsi:type='xsd:string'><![CDATA[".Facto::encoding($description)."]]></glosa>
                    <monto_unitario xsi:type='xsd:decimal'>".Facto::encoding(round($payment->amount,0))."</monto_unitario>
                    <exento_afecto xsi:type='xsd:boolean'>".Facto::encoding(0)."</exento_afecto>
                </detalle>";

                $cadena_xml .= "
                </detalles>

                <referencias xsi:type='urn:referencias'>
                    <referencia xsi:type='urn:referencia'>
                        <docreferencia_tipo>802</docreferencia_tipo>
                        <docreferencia_folio>".Facto::encoding($payment->id)."</docreferencia_folio>
                        <docreferencia_fecha>".Facto::encoding($oc_fecha)."</docreferencia_fecha>
                        <codigo_referencia>5</codigo_referencia>
                        <descripcion>".Facto::encoding($reference)." - RUT: ".$passport."</descripcion>
                    </referencia>
                </referencias>

                <totales xsi:type='urn:totales'>
                    <total_exento xsi:type='xsd:int'>".Facto::encoding(round($payment->amount,0))."</total_exento>
                    <total_afecto xsi:type='xsd:int'>".Facto::encoding( 0 )."</total_afecto>
                    <total_iva xsi:type='xsd:int'>".Facto::encoding( 0 )."</total_iva>
                    <total_final xsi:type='xsd:int'>".Facto::encoding($payment->amount)."</total_final>
                </totales>
            </documento>";

        $client->soap_defencoding = 'UTF-8';
        $client->decode_utf8 = false;
        $response = $client->call("emitirDocumento", $cadena_xml);


        if( $data = Facto::checkResponse( $client, $response ) ):

            $payment->dte = 'BE-'.$data['folio'];

            if( !empty($data['dte']) ):
                $contents = file_get_contents($data['dte']);
                $payment->document = 'BE/'.$payment->dte.'.pdf';
                \Storage::put($payment->document, $contents);
            endif;

            $payment->save();
            \Session::flash('success_alert', 'Boleta electrónica emitida satisfactoriamente.');
            return \Redirect::route('payments.show', $payment->id)->withInput();
        else:
            \Session::flash('error_alert', 'Ocurrió un error al emitir la boleta electrónica. Intentelo nuevamente.');
            return \Redirect::route('payments.show', $payment->id)->withInput();
        endif;


    }

    public function processTickets(Request $request) {
        $data = $request->all();
        $payments = $data['payments'];

        if( !isset($payments) || empty($payments) ){
            \Session::flash('error_alert', 'Debe seleccionar al menos un pago para procesar.');
            return \Redirect::back()->withInput();
        }

        $payments = Payment::whereIn('id', $payments)
            ->get()
            ->filter(fn ($p) => $p->canEmitDte())
            ->pluck('id')
            ->all();

        if (empty($payments)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Ninguno de los pagos seleccionados es elegible para emitir boleta.',
            ], 422);
        }

        // Search if there payment exist in database before create task
        $payments_created = Task::whereIn('object_id', $payments)->pluck('object_id');
        $payments = array_diff($payments, $payments_created->toArray());

        foreach( $payments as $payment_id ) {
            $task = new Task();
            $task->task_name = 'Emitir Boleta';
            $task->controller = 'PaymentController';
            $task->object_id = $payment_id;
            $task->save();
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Emitiendo boletas seleccionadas',
        ]);
    }

	public function create( $client )
    {
        $client = Client::where('id', $client)->firstOrFail();
        $title = 'Crear Nuevo Pago';

        return view('admin.general.payments.create', compact('client','title'));
    }

	public function store( PaymentStoreRequest $request, $client )
    {

    	$data = $request->all();
        $data['status'] = 'pendiente';
        $data['client_id'] = $client;

    	if( $payment = Payment::create( $data ) ):
            MassoLog::create(['area'=>'General', 'module'=>'Pagos', 'action'=>'Creó pago folio '.$payment->id, 'user_id'=>\Auth::user()->id]);
            \Mail::to($payment->client->email)->send(new OrderPayment($payment));
    		\Session::flash('success_alert', 'El pago ha sido generado exitosamente. Se envió notificación a cliente.');
            return \Redirect::route('payments.index');
    	endif;

    	\Session::flash('error_alert', 'Ocurrió un error al procesar la operación. Favor intente nuevamente');
        return \Redirect::back()->withInput();

    }

	public function show($id)
    {
        $payment = Payment::where('id', $id)->first();

        if( empty($payment) )
            abort(404);

        $payment->load([
            'consents',
            'customer',
            'event.inputs',
            'details.ticket',
            'details.customer',
            'details.participantCategory',
            'details.children.ticket',
            'details.children.enroll',
            'details.enroll',
        ]);

        if( isset($_GET['send-mail']) ):

            \Mail::to($payment->client->email)->send(new OrderPayment($payment));
            \Session::flash('success_alert', 'El correo ha sido reenviado al cliente '.$payment->client->mail.'.');
            return \Redirect::back()->withInput();
        endif;


        // Participantes cargados por Excel (pagos grupales legados sin detalles normalizados)
        $participantsList = [];
        $participantsDownloadUrl = null;
        $participantsCount = null;

        try {
            $participantsDownloadUrl = $payment->participants_excel_file;
            $participantsCount = $payment->participants_count;

            $hasGroupDetails = $payment->isGroup() && $payment->activeDetails()->whereNotNull('customer_id')->isNotEmpty();

            if ($participantsDownloadUrl && !$hasGroupDetails) {
                $absolutePath = public_path(ltrim($participantsDownloadUrl, '/'));

                if (file_exists($absolutePath)) {
                    $sheets = Excel::toArray(
                        new class implements ToArray, WithHeadingRow {
                            public function array(array $rows)
                            {
                                return $rows;
                            }

                            public function headingRow(): int
                            {
                                return 1;
                            }
                        },
                        $absolutePath
                    );

                    $participantsList = $sheets[0] ?? [];
                }
            }
        } catch (\Throwable $e) {
            $participantsList = [];
        }

        $participantCategories = collect();
        $principalTickets = collect();
        $complementaryTickets = collect();
        $textInputs = collect();

        if ($payment->isGroup() && $payment->event) {
            $participantCategories = ParticipantCategory::active()->ordered()->get();
            $eventTickets = $payment->event->tickets()->withCount(EventTicket::soldCountQuery())->get();
            $principalTickets = $eventTickets->filter(fn ($t) => !$t->isComplementary())->values();
            $complementaryTickets = $eventTickets->filter(fn ($t) => $t->isComplementary())->values();

            if ($principalTickets->isEmpty() && $complementaryTickets->isNotEmpty()) {
                $principalTickets = $complementaryTickets;
                $complementaryTickets = collect();
            }

            $textInputs = $payment->event->inputs()->where('type', 'text')->orderBy('id')->get();
        }

        $title = 'Pago Folio #'.$payment->id;
        return view('admin.general.payments.show', compact(
            'payment',
            'title',
            'participantsList',
            'participantsDownloadUrl',
            'participantsCount',
            'participantCategories',
            'principalTickets',
            'complementaryTickets',
            'textInputs'
        ));
    }

    public function createGroup()
    {
        $title = 'Nueva Venta Grupal';
        $events = Event::orderBy('date_init', 'desc')->orderBy('id', 'desc')->get();
        $countries = Country::orderBy('is_other')->orderBy('name')->get();
        $chile = Country::where('name', Country::$CHILE_NAME)->firstOrFail();

        return view('admin.general.payments.create-group', compact('title', 'events', 'countries', 'chile'));
    }

    public function storeGroup(Request $request, GroupPaymentService $groupService)
    {
        $chile = Country::where('name', Country::$CHILE_NAME)->firstOrFail();
        $isChile = (string) $request->input('nationality_country_id') === (string) $chile->id;

        if ($request->filled('rut')) {
            $request->merge(['rut' => GroupPaymentService::cleanRut($request->input('rut'))]);
        }
        if ($request->filled('passport')) {
            $request->merge(['passport' => trim((string) $request->input('passport'))]);
        }
        if ($request->has('invoice_data.rut')) {
            $invoiceData = $request->input('invoice_data');
            $invoiceData['rut'] = GroupPaymentService::cleanRut($invoiceData['rut'] ?? '');
            $request->merge(['invoice_data' => $invoiceData]);
        }

        $validator = Validator::make($request->all(), [
            'event_id' => 'required|exists:events,id',
            'name' => 'required|string|max:100',
            'lastname' => 'required|string|max:100',
            'email' => 'required|email|max:255',
            'gender' => 'nullable|in:female,male,non_binary,other',
            'nationality_country_id' => 'required|exists:countries,id',
            'rut' => $isChile ? 'required|valid_rut' : 'nullable|string|max:20',
            'passport' => !$isChile ? 'required|string|max:50' : 'nullable|string|max:50',
            'amount' => 'required',
            'status' => 'required|in:pending,pagado',
            'managment' => 'required|in:transfer,webpay',
            'billing_method' => 'required|in:receipt,invoice',
            'invoice_data' => 'bail|sometimes|nullable|required_if:billing_method,invoice|array',
            'invoice_data.business_name' => 'bail|sometimes|nullable|required_if:billing_method,invoice|string|max:100',
            'invoice_data.rut' => 'bail|sometimes|nullable|required_if:billing_method,invoice|valid_rut',
            'invoice_data.business_activity' => 'bail|sometimes|nullable|required_if:billing_method,invoice|string|max:100',
            'invoice_data.address' => 'bail|sometimes|nullable|required_if:billing_method,invoice|string|max:200',
            'invoice_data.city' => 'bail|sometimes|nullable|required_if:billing_method,invoice|string|max:100',
            'invoice_data.phone' => 'bail|sometimes|nullable|required_if:billing_method,invoice|string|max:20',
            'invoice_data.note' => 'nullable|string|max:400',
            'po_input_mode' => 'required|in:none,number,file',
            'purchase_order_number' => 'bail|sometimes|nullable|required_if:po_input_mode,number|max:255',
            'purchase_order_file' => 'bail|sometimes|nullable|required_if:po_input_mode,file|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'participants_excel' => 'nullable|file|mimes:xls,xlsx,csv|max:10240',
            'user_observation' => 'nullable|string|max:1000',
            'consumes_capacity' => 'nullable|boolean',
            'approve_now' => 'nullable|boolean',
            'send_participant_emails' => 'nullable|boolean',
            'send_buyer_email' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return \Redirect::back()->withErrors($validator)->withInput();
        }

        $event = Event::findOrFail($request->input('event_id'));
        $amount = intval(str_replace(['.', ',', '$', '-', 'e'], ['', '', '', '', ''], (string) $request->input('amount')));

        if ($amount < 0) {
            \Session::flash('error_alert', 'El monto ingresado no es válido.');
            return \Redirect::back()->withInput();
        }

        $parsedRows = [];
        $participantsExcelFile = null;
        if ($request->hasFile('participants_excel')) {
            $dir = public_path('files/group_participants');
            if (!file_exists($dir)) {
                @mkdir($dir, 0775, true);
            }

            $file = $request->file('participants_excel');
            $safeName = date('YmdHis') . '-' . preg_replace('/[^a-zA-Z0-9._-]/', '_', strtolower($file->getClientOriginalName()));
            $file->move($dir, $safeName);
            $fullPath = $dir . DIRECTORY_SEPARATOR . $safeName;
            $participantsExcelFile = '/files/group_participants/' . $safeName;

            $result = (new EventGroupExcelImport($event, true))->parseAndValidate($fullPath);
            if (empty($result['ok'])) {
                @unlink($fullPath);
                return \Redirect::back()->withErrors($result['bag'])->withInput();
            }
            $parsedRows = $result['rows'];
        }

        $poMode = $request->input('po_input_mode', Payment::PO_TYPE_NONE);
        $poNumber = null;
        $poFile = null;
        if ($poMode === 'file' && $request->hasFile('purchase_order_file')) {
            $dir = public_path('files/purchase_orders');
            if (!file_exists($dir)) {
                @mkdir($dir, 0775, true);
            }
            $file = $request->file('purchase_order_file');
            $safeName = date('YmdHis') . '-' . preg_replace('/[^a-zA-Z0-9._-]/', '_', strtolower($file->getClientOriginalName()));
            $file->move($dir, $safeName);
            $poFile = '/files/purchase_orders/' . $safeName;
        } elseif ($poMode === 'number') {
            $poNumber = trim((string) $request->input('purchase_order_number'));
        }

        $buyerData = [
            'email' => $request->input('email'),
            'name' => $request->input('name'),
            'lastname' => $request->input('lastname'),
            'gender' => $request->input('gender') ?: null,
            'nationality_country_id' => $request->input('nationality_country_id'),
            'rut' => $isChile ? $request->input('rut') : null,
            'passport' => !$isChile ? $request->input('passport') : null,
        ];

        $status = $request->input('status');
        $sendBuyerEmail = $request->boolean('send_buyer_email');
        $approveNow = $status === 'pagado' && $request->boolean('approve_now');
        $sendParticipantEmails = $approveNow && $request->boolean('send_participant_emails');

        $paymentAttrs = [
            'amount' => $amount,
            'status' => $status,
            'managment' => $request->input('managment'),
            'notified' => $sendBuyerEmail ? 0 : 1,
            'billing_method' => $request->input('billing_method'),
            'invoice_data' => $request->input('invoice_data'),
            'purchase_order_type' => $poMode,
            'purchase_order_number' => $poNumber,
            'purchase_order_file' => $poFile,
            'user_observation' => $request->input('user_observation'),
            'participants_excel_file' => $participantsExcelFile,
        ];

        try {
            $payment = $groupService->createGroupPayment(
                $event,
                $buyerData,
                $paymentAttrs,
                $parsedRows,
                $request->boolean('consumes_capacity', true),
                $approveNow,
                $sendParticipantEmails,
                false
            );

            MassoLog::create([
                'area' => 'General',
                'module' => 'Pagos',
                'action' => 'Creó venta grupal folio ' . $payment->id,
                'user_id' => \Auth::user()->id,
            ]);

            \Session::flash('success_alert', 'Venta grupal #' . $payment->id . ' creada exitosamente.');
            return \Redirect::route('payments.show', $payment->id);
        } catch (\Throwable $e) {
            Log::error('Error creando venta grupal desde Admin: ' . $e->getMessage());
            \Session::flash('error_alert', $e instanceof \InvalidArgumentException ? $e->getMessage() : 'Ocurrió un error al crear la venta grupal.');
            return \Redirect::back()->withInput();
        }
    }

    public function downloadGroupTemplate($eventId)
    {
        $event = Event::findOrFail($eventId);
        $filename = 'plantilla-admin-grupal-' . ($event->slug ?: $event->id) . '.xlsx';

        return Excel::download(new EventGroupTemplateExport($event, true), $filename);
    }

    public function importGroupExcel(Request $request, $id, GroupPaymentService $groupService)
    {
        $payment = Payment::with('event')->findOrFail($id);
        if (!$payment->isGroup() || !$payment->event) {
            \Session::flash('error_alert', 'Este pago no corresponde a una venta grupal con evento asociado.');
            return \Redirect::route('payments.show', $payment->id);
        }

        $validator = Validator::make($request->all(), [
            'participants_excel' => 'required|file|mimes:xls,xlsx,csv|max:10240',
            'import_mode' => 'required|in:append,replace',
            'consumes_capacity' => 'nullable|boolean',
            'approve_now' => 'nullable|boolean',
            'send_participant_emails' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return \Redirect::back()->withErrors($validator)->withInput();
        }

        $dir = public_path('files/group_participants');
        if (!file_exists($dir)) {
            @mkdir($dir, 0775, true);
        }

        $file = $request->file('participants_excel');
        $safeName = date('YmdHis') . '-' . preg_replace('/[^a-zA-Z0-9._-]/', '_', strtolower($file->getClientOriginalName()));
        $file->move($dir, $safeName);
        $fullPath = $dir . DIRECTORY_SEPARATOR . $safeName;
        $relativePath = '/files/group_participants/' . $safeName;

        $result = (new EventGroupExcelImport($payment->event, true))->parseAndValidate($fullPath);
        if (empty($result['ok'])) {
            @unlink($fullPath);
            return \Redirect::back()->withErrors($result['bag'])->withInput();
        }

        try {
            $approveNow = $payment->status === 'pagado' && $request->boolean('approve_now');
            $sendEmails = $approveNow && $request->boolean('send_participant_emails');

            $summary = $groupService->attachParticipants(
                $payment,
                $result['rows'],
                $request->input('import_mode', 'append'),
                $request->boolean('consumes_capacity', true),
                $approveNow,
                $sendEmails
            );

            $payment->participants_excel_file = $relativePath;
            $payment->save();

            MassoLog::create([
                'area' => 'General',
                'module' => 'Pagos',
                'action' => 'Importó Excel grupal (' . $summary['added'] . ' participantes) en pago folio ' . $payment->id,
                'user_id' => \Auth::user()->id,
            ]);

            \Session::flash('success_alert', 'Se cargaron ' . $summary['added'] . ' participante(s) desde el Excel.');
        } catch (\InvalidArgumentException $e) {
            \Session::flash('error_alert', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Error importando Excel grupal en pago #' . $payment->id . ': ' . $e->getMessage());
            \Session::flash('error_alert', 'No se pudo procesar el archivo Excel.');
        }

        return \Redirect::route('payments.show', $payment->id);
    }

    public function storeGroupParticipant(Request $request, $id, GroupPaymentService $groupService)
    {
        $payment = Payment::with('event.inputs')->findOrFail($id);
        if (!$payment->isGroup() || !$payment->event) {
            \Session::flash('error_alert', 'Este pago no permite agregar participantes grupales.');
            return \Redirect::route('payments.show', $payment->id);
        }

        if ($request->filled('email')) {
            $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        }
        if ($request->filled('rut')) {
            $request->merge(['rut' => GroupPaymentService::cleanRut($request->input('rut'))]);
        }
        if ($request->filled('passport')) {
            $request->merge(['passport' => trim((string) $request->input('passport'))]);
        }

        $validator = Validator::make($request->all(), [
            'email' => 'required|email|max:255',
            'name' => 'required|string|max:100',
            'lastname' => 'required|string|max:100',
            'document_type' => 'required|in:rut,passport,none',
            'rut' => 'nullable|required_if:document_type,rut|valid_rut',
            'passport' => 'nullable|required_if:document_type,passport|string|max:50',
            'gender' => 'nullable|in:female,male,non_binary,other',
            'participant_category_id' => 'nullable|exists:participant_categories,id',
            'principal_ticket_id' => 'required|integer|exists:events_tickets,id',
            'complementary_qty' => 'nullable|array',
            'complementary_qty.*' => 'nullable|integer|min:0|max:50',
            'required_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'consumes_capacity' => 'nullable|boolean',
            'approve_now' => 'nullable|boolean',
            'send_email' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return \Redirect::back()->withErrors($validator)->withInput();
        }

        $principalTicket = EventTicket::where('event_id', $payment->event_id)
            ->where('id', $request->input('principal_ticket_id'))
            ->first();

        if (!$principalTicket) {
            \Session::flash('error_alert', 'El ticket seleccionado no pertenece al evento de este pago.');
            return \Redirect::back()->withInput();
        }

        $compQtyInput = (array) $request->input('complementary_qty', []);
        $requestedCompIds = [];
        foreach ($compQtyInput as $compId => $qty) {
            if ((int) $qty > 0) {
                $requestedCompIds[(int) $compId] = (int) $qty;
            }
        }

        $compItems = [];
        $compPrices = [];
        if (!empty($requestedCompIds)) {
            $validComps = EventTicket::where('event_id', $payment->event_id)
                ->whereIn('id', array_keys($requestedCompIds))
                ->get()
                ->keyBy('id');
            foreach ($requestedCompIds as $compId => $qty) {
                $compTicket = $validComps->get($compId);
                if ($compTicket) {
                    $compItems[$compId] = $qty;
                    $compPrices[$compId] = (int) $compTicket->price;
                }
            }
        }

        $requiredDocPath = null;
        if ($request->hasFile('required_document')) {
            $dir = public_path('files/events/ticket_documents');
            if (!file_exists($dir)) {
                @mkdir($dir, 0775, true);
            }
            $file = $request->file('required_document');
            $safeName = date('YmdHis') . '-' . $principalTicket->id . '-' . preg_replace('/[^a-zA-Z0-9._-]/', '_', strtolower($file->getClientOriginalName()));
            $file->move($dir, $safeName);
            $requiredDocPath = '/files/events/ticket_documents/' . $safeName;
        }

        $inputValues = [];
        foreach ($payment->event->inputs()->where('type', 'text')->get() as $input) {
            $key = 'event_input_' . $input->id;
            $val = trim((string) $request->input($key, ''));
            if ($val !== '') {
                $inputValues[$input->id] = $val;
            }
        }

        $docType = $request->input('document_type', 'none');
        $row = [
            'email' => $request->input('email'),
            'name' => $request->input('name'),
            'lastname' => $request->input('lastname'),
            'gender' => $request->input('gender') ?: null,
            'rut' => $docType === 'rut' ? $request->input('rut') : null,
            'passport' => $docType === 'passport' ? $request->input('passport') : null,
            'participant_category_id' => $request->input('participant_category_id') ?: null,
            'principal_ticket_id' => $principalTicket->id,
            'principal_price' => (int) $principalTicket->price,
            'complementary_items' => $compItems,
            'complementary_prices' => $compPrices,
            'required_document_file' => $requiredDocPath,
            'input_values' => $inputValues,
        ];

        try {
            $approveNow = $payment->status === 'pagado' && $request->boolean('approve_now');
            $sendEmail = $approveNow && $request->boolean('send_email');

            $groupService->attachParticipants(
                $payment,
                [$row],
                'append',
                $request->boolean('consumes_capacity', true),
                $approveNow,
                $sendEmail
            );

            MassoLog::create([
                'area' => 'General',
                'module' => 'Pagos',
                'action' => 'Agregó participante ' . $row['email'] . ' al pago grupal folio ' . $payment->id,
                'user_id' => \Auth::user()->id,
            ]);

            \Session::flash('success_alert', 'Participante agregado correctamente al pago grupal.');
        } catch (\InvalidArgumentException $e) {
            \Session::flash('error_alert', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Error agregando participante grupal en pago #' . $payment->id . ': ' . $e->getMessage());
            \Session::flash('error_alert', 'No se pudo agregar al participante.');
        }

        return \Redirect::route('payments.show', $payment->id);
    }

    public function destroyGroupParticipant($id, $detailId, GroupPaymentService $groupService)
    {
        $payment = Payment::findOrFail($id);
        $detail = PaymentDetail::where('payment_id', $payment->id)->where('id', $detailId)->firstOrFail();

        try {
            $groupService->removeParticipantDetail($payment, $detail);

            MassoLog::create([
                'area' => 'General',
                'module' => 'Pagos',
                'action' => 'Eliminó ticket #' . $detail->id . ' del pago grupal folio ' . $payment->id,
                'user_id' => \Auth::user()->id,
            ]);

            \Session::flash('success_alert', 'Participante / ticket eliminado del pago grupal.');
        } catch (\Throwable $e) {
            Log::error('Error eliminando participante grupal #' . $detailId . ': ' . $e->getMessage());
            \Session::flash('error_alert', 'No se pudo eliminar el registro.');
        }

        return \Redirect::route('payments.show', $payment->id);
    }

    public function uploadGroupParticipantDocument(Request $request, $id, $detailId)
    {
        $validator = Validator::make($request->all(), [
            'required_document' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ]);

        if ($validator->fails()) {
            return \Redirect::back()->withErrors($validator);
        }

        $payment = Payment::findOrFail($id);
        $detail = PaymentDetail::where('payment_id', $payment->id)->where('id', $detailId)->firstOrFail();

        $dir = public_path('files/events/ticket_documents');
        if (!file_exists($dir)) {
            @mkdir($dir, 0775, true);
        }

        $file = $request->file('required_document');
        $safeName = date('YmdHis') . '-' . $detail->ticket_id . '-' . preg_replace('/[^a-zA-Z0-9._-]/', '_', strtolower($file->getClientOriginalName()));
        $file->move($dir, $safeName);

        $detail->required_document_file = '/files/events/ticket_documents/' . $safeName;
        $detail->save();

        \Session::flash('success_alert', 'Documento de respaldo adjuntado correctamente.');
        return \Redirect::route('payments.show', $payment->id);
    }

    public function approveGroupParticipants(Request $request, $id, GroupPaymentService $groupService)
    {
        $payment = Payment::findOrFail($id);

        try {
            $approved = $groupService->approvePendingParticipants(
                $payment,
                $request->boolean('send_participant_emails')
            );

            MassoLog::create([
                'area' => 'General',
                'module' => 'Pagos',
                'action' => 'Aprobó ' . $approved . ' inscrito(s) en pago grupal folio ' . $payment->id,
                'user_id' => \Auth::user()->id,
            ]);

            \Session::flash('success_alert', "Se aprobaron e inscribieron {$approved} participante(s).");
        } catch (\InvalidArgumentException $e) {
            \Session::flash('error_alert', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Error aprobando participantes en pago #' . $payment->id . ': ' . $e->getMessage());
            \Session::flash('error_alert', 'Ocurrió un error al aprobar los inscritos.');
        }

        return \Redirect::route('payments.show', $payment->id);
    }

    public function notifyGroupParticipants(Request $request, $id, GroupPaymentService $groupService)
    {
        $payment = Payment::findOrFail($id);
        $customerId = $request->filled('customer_id') ? (int) $request->input('customer_id') : null;

        try {
            $sent = $groupService->sendParticipantConfirmations($payment, $customerId);
            \Session::flash('success_alert', $sent > 0
                ? "Se enviaron {$sent} correo(s) de confirmación."
                : 'No había inscritos pendientes de notificación.');
        } catch (\Throwable $e) {
            Log::error('Error enviando confirmaciones grupales en pago #' . $payment->id . ': ' . $e->getMessage());
            \Session::flash('error_alert', 'No se pudieron enviar los correos de confirmación.');
        }

        return \Redirect::route('payments.show', $payment->id);
    }

    public function destroy($id)
    {
        $payment = Payment::where('status', 'pending')->where('id', $id)->first();

        if( !empty($payment) ):
            MassoLog::create(['area'=>'General', 'module'=>'Pagos', 'action'=>'Eliminó pago '.$payment->id, 'user_id'=>\Auth::user()->id]);

            $payment->save();
            $payment->delete();
            \Session::flash('success_alert', 'Se ha eliminado el pago folio #'.$payment->id.'.');
        endif;

        return \Redirect::back()->withInput();
    }

    /**
     * Campos "default" que, desde el ítem 3.3c, se resuelven vía el
     * Customer vinculado en vez de la columna propia del pago -- si se
     * editan acá para un pago ya vinculado, hay que escribir en el
     * Customer (la columna del pago ya no se lee).
     */
    private const CUSTOMER_RESOLVED_FIELDS = [
        'name', 'lastname', 'email', 'rut', 'passport', 'gender',
        'nationality_country_id', 'city_id', 'country_id', 'custom_city',
    ];

    public function updateValue(Request $request, $id)
    {
        $payment = Payment::where('status', 'pending')->where('id', $id)->first();

        if (!empty($payment)) {

            $field = $request->field;

            if (in_array($field, self::CUSTOMER_RESOLVED_FIELDS) && !empty($payment->customer_id)) {
                $value = $field === 'email' ? mb_strtolower(trim($request->value)) : $request->value;

                if ($field === 'email' && Customer::where('email', $value)->where('id', '!=', $payment->customer_id)->exists()) {
                    \Session::flash('error_alert', 'Ese correo ya pertenece a otro cliente.');
                    return \Redirect::back()->withInput();
                }

                $payment->customer->update([$field => $value]);
                \Session::flash('success_alert', 'Dato actualizado (se guardó en el perfil del cliente).');
                return \Redirect::back()->withInput();
            }

            $updateData = [
                $field => $request->value
            ];

            if ($field === 'amount') {
                $updateData['coupon_id'] = null;
                $updateData['discount_amount'] = null;
                $updateData['discount_percentage'] = null;
            }

            $payment->update($updateData);

            \Session::flash('success_alert', 'Dato actualizado');
        }

        return \Redirect::back()->withInput();
    }
}
