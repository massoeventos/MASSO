@extends('layouts.panel')

@section('content')

    <style type="text/css">
        h5.card-title {
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-left: 3px;
        }
        .table .thead-dark th {
            color: #fff;
            background-color: #761A7D;
            border-color: #761A7D;
            text-transform: uppercase;
            padding: 10px;
        }
        div.card-body > div.row > div.col-md-12 > div.row > div {
            padding: 0px 30px;
        }
        span.form-control label {
            margin: 0!important;
        }
        div.loading-wrapper div.col-md-6 label {
            text-transform: uppercase;
            font-size: 11px;
            margin-bottom: 0;
            margin-top: 12px;
        }
        div.loading-wrapper span.form-control {
            font-size: 13px;
            line-height: 23px;
        }
    </style>
    <div class="row page-titles">
        <div class="col-md-5 align-self-center">
            <h4 class="text-themecolor">{{ $title }}</h4>
        </div>
        <div class="col-md-7 align-self-center text-right">
            <div class="d-flex justify-content-end align-items-center">
                <ol class="breadcrumb d-none d-lg-flex">
                    <li class="breadcrumb-item"><a href="{{ route('dashboard.index') }}">Inicio</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('payments.index') }}">Listado de Pagos</a></li>
                    <li class="breadcrumb-item active">{{ $title }}</li>
                </ol>

                <a href="{{ route('payments.index') }}" class="btn btn-danger m-l-15">
                    <i class="fa fa-arrow-left"></i>  Volver a Pagos
                </a>

            </div>
        </div>
    </div>


    <div class="row">
        <div class="col-12 flash-container">
            @include('admin.common.flash')
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        @if( $payment->status == 'pending' )
                            <div class="col-12">
                                <div class="alert alert-danger">
                                    Este pago se encuentra pendiente.
                                </div>
                            </div>
                        @elseif( $payment->status == 'pagado' && empty($payment->dte))

                            <div class="col-12">
                                <div class="alert alert-info">
                                    Este pago se encuentra ratificado. No tiene asociado un DTE.
                                </div>
                            </div>
                        @elseif( $payment->status == 'pagado' && !empty($payment->dte))

                            <div class="col-12">
                                <div class="alert alert-success">
                                    Pago ratificado y boleta electrónica emitida. 
                                </div>
                            </div>


                        @endif
                    </div>


                    <div class="row">
                        <div class="col-md-12 loading-wrapper">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <h5 class="mt-2 card-title">Información del Pago</h5>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <label class="m-t-10">Fecha</label>
                                            <span class="form-control">{{ date('d-m-Y H:i', strtotime($payment->created_at)) }}</span>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="m-t-10">Estado del Pago</label>
                                            <span class="form-control"><label class="label label-{{ $payment->status=='pending' ? 'warning' : 'primary' }}">{{ $payment->status=='pending' ? 'PENDIENTE' : strtoupper($payment->status) }}</label></span>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="m-t-10">Monto del Pago</label>
                                            <span
                                                id="monto"
                                                class="form-control {{ $payment->status=='pending' ? 'allow-edit' : '' }}"
                                            >
                                                ${{ number_format($payment->amount,0,',','.') }}
                                            </span>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="m-t-10">Método de Pago</label>
                                            <span
                                                id="managment"
                                                class="form-control {{ $payment->status=='pending' ? 'allow-edit' : '' }}"
                                            >
                                                {{ $payment->getCanal() }}
                                            </span>
                                        </div>
                                        @if ($payment->isGroup())
                                            <div class="col-md-6">
                                                <label class="m-t-10">Tipo de Venta</label>
                                                <span class="form-control"><span class="badge badge-dark">VENTA GRUPAL</span></span>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="m-t-10">Suma Ref. Tickets Cargados</label>
                                                <span class="form-control">
                                                    ${{ number_format($payment->referenceTicketsTotal(), 0, ',', '.') }}
                                                    <small class="text-muted">({{ $payment->confirmedParticipantsCount() }} inscrito(s) · {{ $payment->pendingApprovalCount() }} por aprobar)</small>
                                                </span>
                                            </div>
                                        @endif
                                        @if ($payment->isManual())
                                            <div class="col-md-12">
                                                <label class="m-t-10">Categoría de Participante</label>
                                                <span class="form-control text-uppercase">
                                                    {{ $payment->participantCategoryName() }}
                                                </span>
                                            </div>
                                        @endif
                                        @if ($payment->coupon)
                                            <div class="col-md-6">
                                                <label class="m-t-10">Cupón aplicado ({{ $payment->discount_percentage }}%)</label>
                                                <span
                                                    id=""
                                                    class="form-control"
                                                >
                                                    {{ $payment->coupon->code }}
                                                </span>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="m-t-10">Descuento aplicado</label>
                                                <span
                                                    id="coupon_id"
                                                    class="form-control"
                                                >
                                                    ${{ number_format($payment->discount_amount,0,',','.') }}
                                                </span>
                                            </div>
                                        @endif
                                        
                                        <div class="col-md-12">
                                            <label class="m-t-10">Tickets asociados</label>
                                            <span class="form-control text-uppercase">
                                                @if ($payment->details && $payment->details->count() > 0)
                                                    @php $dependents = \Masso\Services\Checkout\DependentTickets::forPayment($payment); @endphp
                                                    <ul>
                                                        @foreach ($payment->ticketLines() as $line)
                                                            @if ($line->ticket)
                                                                @php
                                                                    $ticketDoc = trim((string) $line->details->pluck('required_document_file')->filter()->first());
                                                                @endphp
                                                                <li>
                                                                    @if ($line->quantity > 1){{ $line->quantity }} × @endif{{ $line->name }}
                                                                    @if ($ticketDoc !== '')
                                                                        - <a href="{{ url($ticketDoc) }}" target="_blank" rel="noopener">Ver documento</a>
                                                                    @endif
                                                                    @php
                                                                        // la entrada y sus complementarios ya se listan en esta línea
                                                                        $ownItems = $line->details->map(fn ($d) => $d->ticket ? $d->ticket->name : null)->filter();
                                                                        $lineDependents = $line->details->flatMap(fn ($d) => $dependents[$d->id] ?? [])->unique()->diff($ownItems)->values();
                                                                    @endphp
                                                                    @if ($lineDependents->isNotEmpty())
                                                                        <br><small class="text-muted" style="text-transform: none;" title="Si se reembolsa o cede, revise también estos tickets">Dependen de esta: {{ $lineDependents->implode(', ') }}</small>
                                                                    @endif
                                                                </li>
                                                            @endif
                                                        @endforeach
                                                    </ul>
                                                @else
                                                    -
                                                @endif
                                            </span>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="m-t-10">Cliente</label>
                                            <span class="form-control text-uppercase">{{ $payment->name }} {{ $payment->lastname }}</span>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="m-t-10">Género</label>
                                            <span class="form-control text-uppercase">
                                                {{ $payment->getGenderLabel() }}
                                            </span>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="m-t-10">RUT</label>
                                            <span class="form-control text-uppercase">{{ $payment->rut_print }}</span>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="m-t-10">DNI/Pasaporte</label>
                                            <span class="form-control text-uppercase">{{ $payment->passport }}</span>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="m-t-10">Correo Cliente</label>
                                            <span
                                                id="email"
                                                class="form-control text-uppercase {{ $payment->status=='pending' ? 'allow-edit' : '' }}"
                                            >
                                                {{ $payment->email }}
                                            </span>
                                        </div>

                                        @if ($payment->nationalityCountry)
                                            <div class="col-md-12">
                                                <label class="m-t-10">Nacionalidad</label>
                                                <span class="form-control text-uppercase">{{ $payment->nationalityCountry->name }}</span>
                                            </div>
                                        @endif

                                        @if ($payment->country_id)
                                            <div class="col-md-6">
                                                <label class="m-t-10">País de residencia</label>
                                                <span class="form-control text-uppercase">{{ $payment->country->name }}</span>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="m-t-10">Ciudad</label>
                                                <span class="form-control text-uppercase">{{ $payment->custom_city }}</span>
                                            </div>
                                        @else
                                            @if ($payment->city)
                                                <div class="col-md-4">
                                                    <label class="m-t-10">País</label>
                                                    <span class="form-control text-uppercase">{{ $payment->city->region->country->name }}</span>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="m-t-10">Región</label>
                                                    <span class="form-control text-uppercase">{{ $payment->city->region->name }}</span>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="m-t-10">Ciudad</label>
                                                    <span class="form-control text-uppercase">{{ $payment->city->name }}</span>
                                                </div>
                                            @endif
                                        @endif
                                        

                                        <div class="col-12">
                                            <label class="m-t-10">Descripción del Pago</label>
                                            <span class="form-control text-uppercase">{{ $payment->description }}</span>
                                        </div>

                                        <div class="col-12">
                                            <label class="m-t-10">Observación (Nota del cliente)</label>
                                            <span
                                                id="user_observation"
                                                class="form-control text-uppercase {{ $payment->status=='pending' ? 'allow-edit' : '' }}"
                                            >
                                                {{ $payment->user_observation }}
                                            </span>
                                        </div>

                                        <div class="col-12">
                                            <label class="m-t-10">Orden de compra / documento asociado</label>
                                            <span class="form-control">
                                                @php
                                                    $poNumber = trim((string) $payment->purchase_order_number);
                                                    $poFile = trim((string) $payment->purchase_order_file);
                                                    $hasNumber = $poNumber !== '';
                                                    $hasFile = $poFile !== '';
                                                @endphp

                                                @if ($hasNumber || $hasFile)
                                                    @if ($hasNumber)
                                                        <div><span class="text-uppercase">{{ $poNumber }}</span></div>
                                                    @endif
                                                    @if ($hasFile)
                                                        <div><a href="{{ url($poFile) }}" target="_blank" rel="noopener">Ver documento</a></div>
                                                    @endif
                                                @else
                                                    -
                                                @endif
                                            </span>
                                        </div>

                                    </div>
                                </div>

                                @if( $payment->status == 'pending' )
                                    <div class="col-md-6 mb-3">
                                        <style type="text/css">
                                            .wrapper-gray {background-color: #f3f3f3;padding: 10px 25px 60px;}
                                        </style>
                                        <div class="wrapper-gray">
                                            <h5 class="mt-2 card-title">¿Confirmar Pago?</h5>

                                            <p>El pago aún está pendinte. ¿Desea confirmar este pago? Para proceder haga clic en el botón que aparece a continuación.</p>
                                            <form class="row" action="{{ route('payments.ticket', $payment->id) }}" method="POST">
                                                @csrf
                                                @if($payment->isGroup() && $payment->pendingApprovalCount() > 0)
                                                    <div class="col-12 mb-2">
                                                        <label class="d-flex align-items-center mb-1" style="cursor: pointer; text-transform: none; font-size: 13px;">
                                                            <input type="checkbox" name="approve_participants" value="1" checked style="position: static; opacity: 1; margin-right: 6px;">
                                                            Aprobar e inscribir también a los {{ $payment->pendingApprovalCount() }} asistente(s) cargados
                                                        </label>
                                                        <label class="d-flex align-items-center mb-0" style="cursor: pointer; text-transform: none; font-size: 13px;">
                                                            <input type="checkbox" name="send_participant_emails" value="1" style="position: static; opacity: 1; margin-right: 6px;">
                                                            Enviar correo de confirmación individual a los asistentes
                                                        </label>
                                                    </div>
                                                @endif
                                                <div class="col-12 text-right">
                                                    <input type="hidden" name="pending_pay" value="1">
                                                    <button class="btn btn-dark btn-sm" onclick="javascript:return confirm('¿Esta seguro de confirmar este pago?')">Confirmar Pago</button>
                                                </div>

                                             </form>
                                        </div>

                                    </div>
                                @else
                                    <div class="col-md-6 mb-3">
                                        <h5 class="mt-2 card-title">Información de la boleta</h5>


                                        @if( !empty($payment->dte) )
                                            <div class="col-12">
                                                <p>La boleta ya ha sido emitida para este pago. Puede descargar el documento haciendo clic en el siguiente botón.</p>
                                            </div>
                                            <div class="col-12 text-right">
                                                <a href="{{ route('payments.dte', $payment->id) }}" class="btn btn-success"><i class="fa fa-pdf"></i> Descargar {{ $payment->dte }}</a>
                                            </div>
                                        @elseif( $payment->isManual() || (int) $payment->amount <= 0 )
                                            <div class="col-12">
                                                <div class="alert alert-secondary mb-0">
                                                    Esta inscripción no requiere emisión de boleta electrónica ($0 / inscripción manual).
                                                </div>
                                            </div>
                                        @else
                                            <form class="row" action="{{ route('payments.ticket', $payment->id) }}" method="POST">
                                                @csrf
                                                <div class="col-12">
                                                    <label class="m-t-10 align-left text-left">Glosa de la Boleta</label>
                                                    <input
                                                        type="text"
                                                        class="form-control"
                                                        required
                                                        name="description"
                                                        value="{{ old('description', $payment->description) }}"
                                                    >
                                                </div>
                                                <div class="col-12">
                                                    <label class="m-t-10 align-left text-left">Referencia del Pago (Opcional)</label>
                                                    <input
                                                        type="text"
                                                        class="form-control"
                                                        name="reference"
                                                        value="{{ old('reference') }}"
                                                    >
                                                    <small>Texto que aparece en la parte inferior de la boleta.</small>
                                                </div>
                                                <div class="col-12 text-right">
                                                    <button class="btn btn-dark btn-sm" onclick="javascript:return confirm('¿Esta seguro de emitir una boleta para este pago?')">Emitir Boleta</button>
                                                </div>

                                             </form>
                                        @endif
                                    </div>
                                @endif

                                <div class="col-md-6">
                                    <label class="m-t-10">Método de facturación</label>
                                    <span class="form-control text-uppercase">{{ $payment->billing_method_print }}</span>
                                </div>

                                
                                @if ($payment->invoice_data)
                                    <div class="col-md-12">
                                        <div class="row">
                                            <div class="col-12">
                                                <h5 class="mt-3 card-title">Datos de facturación</h5>
                                            </div>
        
                                            <div class="col-md-6">
                                                <label class="m-t-10">Nombre o Razón Social</label>
                                                <span class="form-control text-uppercase">{{ $payment->invoice_data['business_name'] }}</span>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="m-t-10">RUT</label>
                                                <span class="form-control text-uppercase">{{ $payment->invoice_rut_print }}</span>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="m-t-10">Giro</label>
                                                <span class="form-control text-uppercase">{{ $payment->invoice_data['business_activity'] }}</span>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="m-t-10">Dirección</label>
                                                <span class="form-control text-uppercase">{{ $payment->invoice_data['address'] }}</span>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="m-t-10">Ciudad</label>
                                                <span class="form-control text-uppercase">{{ $payment->invoice_data['city'] }}</span>
                                            </div>
                                            <div class="col-md-6">
                                                <label class="m-t-10">Teléfono</label>
                                                <span class="form-control text-uppercase">{{ $payment->invoice_data['phone'] }}</span>
                                            </div>
                                            <div class="col-12">
                                                <label class="m-t-10">Notas</label>
                                                <span class="form-control text-uppercase">{{ $payment->invoice_data['note'] }}</span>
                                            </div>
                                
                                        </div>
                                    </div>
                                @endif
                                    
                                
                                <div class="col-md-12 mt-3" style="padding-bottom: 40px;">
                                    <hr>
                                    <h5 class="card-title mt-3" style="padding: 10px 0px;">Resultados de Transacciones</h5>
                                    <div class="row">
                                        <div class="col-12">
                                            <table class="table table-striped table-hover">
                                                <thead class="thead-dark">
                                                    <tr>
                                                        <th>Fecha</th>
                                                        <th>Monto</th>
                                                        <th>Cód Auth</th>
                                                        <th>Resultado</th>
                                                    </tr>
                                                </thead>
                                                <tbody>

                                                    @foreach( $payment->transactions as $transaction)
                                                    <tr>
                                                        <td>{{ date('d-m-Y H:i', strtotime($transaction->created_at) ) }}</td>
                                                        <td>${{ number_format($transaction->amount,0,',','.') }}</td>
                                                        <td>{{ $transaction->auth_code }}</td>
                                                        <td>{{ $transaction->getStatus() }}</td>
                                                    </tr>

                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                </div>

                                @if ($payment->consents && $payment->consents->count() > 0)
                                    <div class="col-md-12 mt-2" style="padding-bottom: 30px;">
                                        <hr>
                                        <h5 class="card-title mt-3" style="padding: 10px 0px;">Consentimientos Legales Registrados</h5>
                                        <div class="row">
                                            <div class="col-12">
                                                <div class="table-responsive">
                                                    <table class="table table-striped table-hover">
                                                        <thead class="thead-dark">
                                                            <tr>
                                                                <th>Tipo</th>
                                                                <th>Estado</th>
                                                                <th>Versión</th>
                                                                <th>Fecha y Hora</th>
                                                                <th>IP</th>
                                                                <th>Navegador</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($payment->consents as $consent)
                                                                <tr>
                                                                    <td>{{ $consent->typeLabel() }}</td>
                                                                    <td>
                                                                        @if ($consent->accepted)
                                                                            <label class="label label-success">Aceptado</label>
                                                                        @else
                                                                            <label class="label label-default">No aceptado</label>
                                                                        @endif
                                                                    </td>
                                                                    <td>{{ $consent->policy_version }}</td>
                                                                    <td>{{ $consent->accepted_at ? $consent->accepted_at->format('d-m-Y H:i:s') : '-' }}</td>
                                                                    <td>{{ $consent->ip_address ?: '-' }}</td>
                                                                    <td style="max-width: 320px; word-break: break-word;"><small>{{ $consent->user_agent ?: '-' }}</small></td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                {{-- Gestión grupal multi-ticket --}}
                                @if ($payment->isGroup() && $payment->event)
                                    @php
                                        $groupPrincipals = $payment->activeDetails()->whereNull('parent_id');
                                        $pendingCount = $payment->pendingApprovalCount();
                                        $unnotifiedCount = $payment->activeDetails()
                                            ->where('status', \Masso\PaymentDetail::STATUS_CONFIRMED)
                                            ->whereNull('notified_at')
                                            ->pluck('customer_id')
                                            ->filter()
                                            ->unique()
                                            ->count();
                                    @endphp
                                    <div class="col-md-12 mt-3" id="group-management-section">
                                        <hr>
                                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
                                            <div>
                                                <h5 class="card-title mb-0">Asistentes y Tickets (Venta Grupal)</h5>
                                                <small class="text-muted">
                                                    Evento: <strong>{{ $payment->event->name }}</strong> ·
                                                    Total pactado: <strong>${{ number_format($payment->amount, 0, ',', '.') }}</strong> vs.
                                                    Ref. tickets: <strong>${{ number_format($payment->referenceTicketsTotal(), 0, ',', '.') }}</strong>
                                                </small>
                                            </div>
                                            <div class="mt-2 mt-md-0">
                                                <a href="{{ route('payments.group.template', $payment->event->id) }}" class="btn btn-sm btn-outline-primary">
                                                    <i class="fa fa-download mr-1"></i> Plantilla Excel
                                                </a>
                                                <button type="button" class="btn btn-sm btn-outline-dark" data-toggle="collapse" data-target="#collapseImportExcel">
                                                    <i class="fa fa-file-excel-o mr-1"></i> Cargar Excel
                                                </button>
                                                <button type="button" class="btn btn-sm btn-dark" data-toggle="collapse" data-target="#collapseAddParticipant">
                                                    <i class="fa fa-user-plus mr-1"></i> Agregar Asistente / Ticket
                                                </button>
                                            </div>
                                        </div>

                                        @if ($payment->status === 'pagado' && $pendingCount > 0)
                                            <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center">
                                                <div>
                                                    <strong>Hay {{ $pendingCount }} asistente(s) pendiente(s) de aprobación.</strong>
                                                    Al aprobarlos, se descontará su cupo (si corresponde) y quedarán inscritos en el evento.
                                                </div>
                                                <form method="POST" action="{{ route('payments.group.approve', $payment->id) }}" class="d-flex flex-wrap align-items-center mt-2 mt-md-0 mb-0">
                                                    @csrf
                                                    <label class="mr-3 mb-0 d-inline-flex align-items-center" style="cursor: pointer; font-weight: normal;">
                                                        <input type="checkbox" name="send_participant_emails" value="1" style="position: static; opacity: 1; margin-right: 6px;">
                                                        Enviar correo de confirmación a los asistentes
                                                    </label>
                                                    <button type="submit" class="btn btn-sm btn-dark" onclick="return confirm('¿Aprobar e inscribir a los {{ $pendingCount }} asistente(s) pendientes?')">
                                                        Aprobar e Inscribir ({{ $pendingCount }})
                                                    </button>
                                                </form>
                                            </div>
                                        @endif

                                        @if ($payment->status === 'pagado' && $unnotifiedCount > 0)
                                            <div class="mb-3 text-right">
                                                <form method="POST" action="{{ route('payments.group.notify', $payment->id) }}" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-outline-info" onclick="return confirm('¿Enviar correo de confirmación a los {{ $unnotifiedCount }} asistente(s) aún no notificados?')">
                                                        <i class="fa fa-envelope mr-1"></i> Notificar a {{ $unnotifiedCount }} inscrito(s) sin correo enviado
                                                    </button>
                                                </form>
                                            </div>
                                        @endif

                                        {{-- Collapse Cargar Excel --}}
                                        <div class="collapse mb-3" id="collapseImportExcel">
                                            <div class="p-3 rounded" style="background: #f8f9fa; border: 1px solid #dee2e6;">
                                                <h6 class="mb-2">Cargar nómina desde Excel</h6>
                                                <form method="POST" action="{{ route('payments.group.import', $payment->id) }}" enctype="multipart/form-data" class="row">
                                                    @csrf
                                                    <div class="col-md-5 form-group">
                                                        <label>Archivo Excel (.xlsx / .xls / .csv)</label>
                                                        <input type="file" name="participants_excel" class="form-control-file" accept=".xlsx,.xls,.csv" required>
                                                    </div>
                                                    <div class="col-md-4 form-group">
                                                        <label>Modo de carga</label>
                                                        <select name="import_mode" class="form-control">
                                                            <option value="append">Sumar a existentes</option>
                                                            <option value="replace">Reemplazar pendientes de aprobar</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-3 form-group d-flex align-items-end">
                                                        <button type="submit" class="btn btn-primary btn-block">Importar Excel</button>
                                                    </div>
                                                    <div class="col-12">
                                                        <input type="hidden" name="consumes_capacity" value="0">
                                                        <label class="mr-3" style="cursor: pointer; font-weight: normal;">
                                                            <input type="checkbox" name="consumes_capacity" value="1" checked style="position: static; opacity: 1; margin-right: 5px;">
                                                            Descontar cupo del ticket
                                                        </label>
                                                        @if($payment->status === 'pagado')
                                                            <input type="hidden" name="approve_now" value="0">
                                                            <label class="mr-3" style="cursor: pointer; font-weight: normal;">
                                                                <input type="checkbox" name="approve_now" value="1" style="position: static; opacity: 1; margin-right: 5px;">
                                                                Aprobar e inscribir inmediatamente
                                                            </label>
                                                            <input type="hidden" name="send_participant_emails" value="0">
                                                            <label style="cursor: pointer; font-weight: normal;">
                                                                <input type="checkbox" name="send_participant_emails" value="1" style="position: static; opacity: 1; margin-right: 5px;">
                                                                Enviar correo a asistentes (si se aprueban)
                                                            </label>
                                                        @endif
                                                    </div>
                                                </form>
                                            </div>
                                        </div>

                                        {{-- Collapse Agregar Asistente Directo --}}
                                        <div class="collapse mb-3" id="collapseAddParticipant">
                                            <div class="p-3 rounded" style="background: #f8f9fa; border: 1px solid #dee2e6;">
                                                <h6 class="mb-3">Agregar Asistente y Tickets Directamente</h6>
                                                <form method="POST" action="{{ route('payments.group.participants.store', $payment->id) }}" enctype="multipart/form-data" class="row">
                                                    @csrf
                                                    <div class="col-md-4 form-group">
                                                        <label>Correo <span class="text-danger">*</span></label>
                                                        <input type="email" name="email" class="form-control" required>
                                                    </div>
                                                    <div class="col-md-4 form-group">
                                                        <label>Nombres <span class="text-danger">*</span></label>
                                                        <input type="text" name="name" class="form-control" required>
                                                    </div>
                                                    <div class="col-md-4 form-group">
                                                        <label>Apellidos <span class="text-danger">*</span></label>
                                                        <input type="text" name="lastname" class="form-control" required>
                                                    </div>
                                                    <div class="col-md-3 form-group">
                                                        <label>Documento</label>
                                                        <select name="document_type" id="gp-doc-type" class="form-control">
                                                            <option value="rut">RUT chileno</option>
                                                            <option value="passport">DNI / Pasaporte</option>
                                                            <option value="none">Sin documento</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-3 form-group" id="gp-rut-wrap">
                                                        <label>RUT <span class="text-danger">*</span></label>
                                                        <input type="text" name="rut" id="gp-rut-input" class="form-control" placeholder="12345678-9">
                                                    </div>
                                                    <div class="col-md-3 form-group d-none" id="gp-passport-wrap">
                                                        <label>DNI / Pasaporte <span class="text-danger">*</span></label>
                                                        <input type="text" name="passport" id="gp-passport-input" class="form-control">
                                                    </div>
                                                    <div class="col-md-3 form-group">
                                                        <label>Género</label>
                                                        <select name="gender" class="form-control">
                                                            <option value="">Sin especificar</option>
                                                            <option value="female">Femenino</option>
                                                            <option value="male">Masculino</option>
                                                            <option value="non_binary">No binario</option>
                                                            <option value="other">Otro</option>
                                                        </select>
                                                    </div>
                                                    <div class="col-md-3 form-group">
                                                        <label>Categoría</label>
                                                        <select name="participant_category_id" class="form-control">
                                                            @foreach($participantCategories as $cat)
                                                                <option value="{{ $cat->id }}" {{ $cat->slug === 'asistente' ? 'selected' : '' }}>{{ $cat->name }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>

                                                    <div class="col-md-6 form-group">
                                                        <label>Ticket Principal <span class="text-danger">*</span></label>
                                                        <select name="principal_ticket_id" class="form-control" required>
                                                            <option value="">Selecciona un ticket</option>
                                                            @foreach($principalTickets as $ticket)
                                                                <option value="{{ $ticket->id }}">
                                                                    {{ $ticket->name }} (${{ number_format((int) $ticket->price, 0, ',', '.') }} · disp: {{ $ticket->availableCount() }})
                                                                </option>
                                                            @endforeach
                                                        </select>
                                                    </div>

                                                    <div class="col-md-6 form-group">
                                                        <label>Documento de respaldo (Opcional)</label>
                                                        <input type="file" name="required_document" class="form-control-file" accept=".pdf,.jpg,.jpeg,.png">
                                                    </div>

                                                    @if($complementaryTickets->isNotEmpty())
                                                        <div class="col-12 form-group">
                                                            <label class="d-block">Tickets Complementarios (Cantidad)</label>
                                                            <div class="row">
                                                                @foreach($complementaryTickets as $comp)
                                                                    <div class="col-md-4 mb-2">
                                                                        <div class="input-group input-group-sm">
                                                                            <div class="input-group-prepend">
                                                                                <span class="input-group-text">{{ $comp->name }} (${{ number_format((int) $comp->price, 0, ',', '.') }})</span>
                                                                            </div>
                                                                            <input type="number" name="complementary_qty[{{ $comp->id }}]" value="0" min="0" max="50" class="form-control">
                                                                        </div>
                                                                    </div>
                                                                @endforeach
                                                            </div>
                                                        </div>
                                                    @endif

                                                    @if($textInputs->isNotEmpty())
                                                        @foreach($textInputs as $input)
                                                            <div class="col-md-4 form-group">
                                                                <label>{{ $input->name }}</label>
                                                                <input type="text" name="event_input_{{ $input->id }}" class="form-control">
                                                            </div>
                                                        @endforeach
                                                    @endif

                                                    <div class="col-12">
                                                        <input type="hidden" name="consumes_capacity" value="0">
                                                        <label class="mr-3" style="cursor: pointer; font-weight: normal;">
                                                            <input type="checkbox" name="consumes_capacity" value="1" checked style="position: static; opacity: 1; margin-right: 5px;">
                                                            Descontar cupo
                                                        </label>
                                                        @if($payment->status === 'pagado')
                                                            <input type="hidden" name="approve_now" value="0">
                                                            <label class="mr-3" style="cursor: pointer; font-weight: normal;">
                                                                <input type="checkbox" name="approve_now" value="1" checked style="position: static; opacity: 1; margin-right: 5px;">
                                                                Aprobar e inscribir de inmediato
                                                            </label>
                                                            <input type="hidden" name="send_email" value="0">
                                                            <label style="cursor: pointer; font-weight: normal;">
                                                                <input type="checkbox" name="send_email" value="1" style="position: static; opacity: 1; margin-right: 5px;">
                                                                Enviar correo al asistente
                                                            </label>
                                                        @endif
                                                    </div>

                                                    <div class="col-12 text-right mt-2">
                                                        <button type="submit" class="btn btn-dark btn-sm">Agregar Participante</button>
                                                    </div>
                                                </form>
                                            </div>
                                        </div>

                                        {{-- Tabla de asistentes cargados --}}
                                        <div class="table-responsive">
                                            <table class="table table-striped table-hover">
                                                <thead class="thead-dark">
                                                    <tr>
                                                        <th>Asistente</th>
                                                        <th>Documento</th>
                                                        <th>Tickets</th>
                                                        <th>Ref. Precio</th>
                                                        <th>Estado</th>
                                                        <th>Respaldo / Correo</th>
                                                        <th>Acciones</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @forelse($groupPrincipals as $detail)
                                                        @php
                                                            $pCustomer = $detail->customer;
                                                            $children = $detail->children->whereNull('deleted_at')->filter(fn ($c) => !in_array($c->status, [\Masso\PaymentDetail::STATUS_VOIDED, \Masso\PaymentDetail::STATUS_REPLACED], true));
                                                            $entryPrice = (int) $detail->price + (int) $children->sum('price');
                                                            $isConfirmed = $detail->status === \Masso\PaymentDetail::STATUS_CONFIRMED;
                                                        @endphp
                                                        <tr>
                                                            <td>
                                                                <strong>{{ $pCustomer ? ($pCustomer->name . ' ' . $pCustomer->lastname) : '-' }}</strong><br>
                                                                <small class="text-muted">{{ $pCustomer ? $pCustomer->email : '' }}</small><br>
                                                                <span class="badge badge-light">{{ $detail->participantCategory ? $detail->participantCategory->name : \Masso\ParticipantCategory::DEFAULT_NAME }}</span>
                                                            </td>
                                                            <td>
                                                                @if($pCustomer && $pCustomer->rut)
                                                                    RUT: {{ \Masso\Payment::getRutPrint($pCustomer->rut) }}
                                                                @elseif($pCustomer && $pCustomer->passport)
                                                                    DNI/Pas: {{ $pCustomer->passport }}
                                                                @else
                                                                    -
                                                                @endif
                                                            </td>
                                                            <td>
                                                                <strong>{{ $detail->ticket ? $detail->ticket->name : 'Ticket' }}</strong>
                                                                @if($children->isNotEmpty())
                                                                    <ul class="mb-0 pl-3 small text-muted">
                                                                        @foreach($children->groupBy('ticket_id') as $compRows)
                                                                            <li>{{ $compRows->count() > 1 ? $compRows->count() . ' × ' : '' }}{{ $compRows->first()->ticket ? $compRows->first()->ticket->name : 'Complementario' }}</li>
                                                                        @endforeach
                                                                    </ul>
                                                                @endif
                                                                <small class="d-block text-muted">{{ $detail->consumes_capacity ? 'Descuenta cupo' : 'No descuenta cupo' }}</small>
                                                            </td>
                                                            <td>${{ number_format($entryPrice, 0, ',', '.') }}</td>
                                                            <td>
                                                                @if($isConfirmed)
                                                                    <span class="badge badge-success">Inscrito</span>
                                                                    @if($detail->enroll)
                                                                        <br><a href="{{ route('enrolls.show', [$payment->event_id, $detail->enroll->id]) }}" class="small">Ver ficha</a>
                                                                    @endif
                                                                @else
                                                                    <span class="badge badge-warning">Pendiente de aprobar</span>
                                                                @endif
                                                            </td>
                                                            <td>
                                                                @if($detail->required_document_file)
                                                                    <a href="{{ url($detail->required_document_file) }}" target="_blank" rel="noopener" class="small d-block mb-1">Ver respaldo</a>
                                                                @endif
                                                                <form method="POST" action="{{ route('payments.group.participants.document', [$payment->id, $detail->id]) }}" enctype="multipart/form-data" class="mb-1">
                                                                    @csrf
                                                                    <label class="btn btn-xs btn-outline-secondary mb-0" style="cursor: pointer;">
                                                                        {{ $detail->required_document_file ? 'Cambiar' : 'Subir respaldo' }}
                                                                        <input type="file" name="required_document" accept=".pdf,.jpg,.jpeg,.png" class="d-none" onchange="this.form.submit()">
                                                                    </label>
                                                                </form>
                                                                @if($isConfirmed)
                                                                    @if($detail->notified_at)
                                                                        <small class="text-success d-block">Correo enviado ({{ $detail->notified_at->format('d-m-Y') }})</small>
                                                                    @else
                                                                        <small class="text-muted d-block">Correo sin enviar</small>
                                                                    @endif
                                                                    @if($pCustomer)
                                                                        <form method="POST" action="{{ route('payments.group.notify', $payment->id) }}" class="d-inline">
                                                                            @csrf
                                                                            <input type="hidden" name="customer_id" value="{{ $pCustomer->id }}">
                                                                            <button type="submit" class="btn btn-link btn-xs p-0">
                                                                                {{ $detail->notified_at ? 'Reenviar' : 'Enviar correo' }}
                                                                            </button>
                                                                        </form>
                                                                    @endif
                                                                @endif
                                                            </td>
                                                            <td>
                                                                <form method="POST" action="{{ route('payments.group.participants.destroy', [$payment->id, $detail->id]) }}" class="d-inline">
                                                                    @csrf
                                                                    @method('DELETE')
                                                                    <button type="submit" class="btn btn-danger btn-xs" onclick="return confirm('¿Eliminar este asistente y sus tickets del pago grupal?')">
                                                                        <i class="fa fa-trash"></i>
                                                                    </button>
                                                                </form>
                                                            </td>
                                                        </tr>
                                                    @empty
                                                        <tr>
                                                            <td colspan="7" class="text-center text-muted">
                                                                Aún no hay asistentes ni tickets cargados en este pago grupal. Puedes cargar un Excel o agregarlos manualmente arriba.
                                                            </td>
                                                        </tr>
                                                    @endforelse
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                @endif

                                {{-- Participantes, excel (respaldo histórico o archivo original) --}}
                                <div class="col-md-12 mt-3">
                                    @if (!empty($participantsDownloadUrl))
                                        @php
                                            $participantHeaders = array_keys($participantsList[0] ?? []);
                                        @endphp

                                        <div class="col-12 mt-3">
                                            <h5 class="mt-2 card-title">Archivo Excel Adjunto</h5>
                                            <div class="d-flex justify-content-between align-items-center mb-2">
                                                <small class="text-muted">
                                                    {{ $participantsCount ? ($participantsCount . ' participantes registrados') : 'Archivo adjunto' }}
                                                </small>
                                                <a href="{{ $participantsDownloadUrl }}" class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener">Descargar Excel</a>
                                            </div>

                                            @if (!empty($participantsList) && !empty($participantHeaders))
                                                <div class="table-responsive" style="max-height: 320px; overflow:auto;">
                                                    <table class="table table-sm table-striped mb-0">
                                                        <thead class="thead-light">
                                                            <tr>
                                                                @foreach ($participantHeaders as $header)
                                                                    <th class="text-uppercase">{{ str_replace('_', ' ', $header) }}</th>
                                                                @endforeach
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach ($participantsList as $row)
                                                                <tr>
                                                                    @foreach ($participantHeaders as $header)
                                                                        <td>{{ $row[$header] ?? '' }}</td>
                                                                    @endforeach
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal for edit data -->
    <div class="modal fade" tabindex="-1" aria-hidden="true" id="modalEdit">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Editar dato</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                    <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <form action="{{route('payments.updateValue', $payment->id)}}" method="post">
                    {{ csrf_field() }}
                    <div class="modal-body">
                        <div class="form-group">
                            <label for="input-edit" id="label-input"></label>
                            <select name="value" id="select-edit" class="form-control" required>
                                <option value="webpay">WebPay</option>
                                <option value="transfer2">Transferencia</option>
                            </select>
                            <input type="text" name="value" class="form-control" id="input-edit" required>
                            <input type="hidden" name="field" class="form-control" id="input-field" required>
                            <input type="hidden" name="id" class="form-control" value="{{ $payment->id }}">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancelar</button>
                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>


@endsection

@section('footer')
    <script>
        $(document).ready(function () {
            $('.allow-edit').on('click', function(e) {
                const element_id = $(this).attr('id');
                $('input#input-edit').show();
                $('select#select-edit').hide();

                let value;
                let label;
                let field;

                if (element_id === 'monto') {
                    label = 'Monto del pago';
                    value = '{{ $payment->amount }}';
                    field = 'amount';
                }
                
                if (element_id === 'email') {
                    label = 'Correo Cliente';
                    value = '{{ $payment->email }}';
                    field = 'email';
                }

                if (element_id === 'user_observation') {
                    label = 'Observación (Nota del cliente)';
                    value = '{{ $payment->user_observation }}';
                    field = 'user_observation';
                }

                if (element_id === 'managment') {
                    console.log('{{ $payment->managment }}')
                    $('select#select-edit').show().val('{{ $payment->managment }}');
                    $('input#input-edit').hide();
                    label = 'Método de Pago';
                    value = '{{ $payment->managment }}';
                    field = 'managment';
                }


                $('#label-input').text(label);
                $('#input-edit').val(value);
                $('#input-field').val(field);

                // Show modal
                $('#modalEdit').modal('show');

            });

            $('select#select-edit').on('change', function(e) {
                const value = $(this).val();

                $('#input-edit').val(value);
            });

            function syncGroupParticipantDoc() {
                var type = $('#gp-doc-type').val();
                $('#gp-rut-wrap').toggleClass('d-none', type !== 'rut');
                $('#gp-passport-wrap').toggleClass('d-none', type !== 'passport');
                $('#gp-rut-input').prop('required', type === 'rut').prop('disabled', type !== 'rut');
                $('#gp-passport-input').prop('required', type === 'passport').prop('disabled', type !== 'passport');
            }
            if ($('#gp-doc-type').length) {
                $('#gp-doc-type').on('change', syncGroupParticipantDoc);
                syncGroupParticipantDoc();
            }
        })
    </script>
@endsection
