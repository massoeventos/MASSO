@extends('layouts.panel')

@section('content')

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
                    <i class="fa fa-arrow-left"></i> Volver a Pagos
                </a>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12 flash-container">
            @include('admin.common.flash')
        </div>
    </div>

    @php
        $oldNationalityId = old('nationality_country_id', $chile->id);
        $initialIsChile = (string) $oldNationalityId === (string) $chile->id;
        $initialBilling = old('billing_method', 'receipt');
        $initialPoMode = old('po_input_mode', 'none');
        $initialStatus = old('status', 'pending');
    @endphp

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Registrar Venta Grupal</h4>
                    <h6 class="card-subtitle mb-4">
                        Registra una venta multi-ticket o convenio grupal recibida por correo u orden de compra. Podrás cargar el Excel ahora o agregar los tickets luego en la ficha del pago.
                    </h6>

                    <form method="POST" action="{{ route('payments.group.store') }}" enctype="multipart/form-data" class="row">
                        @csrf

                        <div class="col-12 mb-2">
                            <h5 class="text-uppercase text-muted" style="font-size: 12px;">1. Evento y Responsable del Pago</h5>
                            <hr class="mt-1">
                        </div>

                        <div class="col-md-6 form-group">
                            <label>Evento <span class="text-danger">*</span></label>
                            <select name="event_id" id="admin-event-select" class="form-control" required>
                                <option value="">Selecciona un evento</option>
                                @foreach($events as $event)
                                    <option value="{{ $event->id }}" {{ (string) old('event_id') === (string) $event->id ? 'selected' : '' }}>
                                        {{ $event->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6 form-group">
                            <label>Correo Responsable del Pago <span class="text-danger">*</span></label>
                            <input type="email" name="email" value="{{ old('email') }}" class="form-control" required placeholder="Ej: finanzas@empresa.cl">
                        </div>

                        <div class="col-md-4 form-group">
                            <label>Nombres <span class="text-danger">*</span></label>
                            <input type="text" name="name" value="{{ old('name') }}" class="form-control" required>
                        </div>

                        <div class="col-md-4 form-group">
                            <label>Apellidos <span class="text-danger">*</span></label>
                            <input type="text" name="lastname" value="{{ old('lastname') }}" class="form-control" required>
                        </div>

                        <div class="col-md-4 form-group">
                            <label>Género (Opcional)</label>
                            <select name="gender" class="form-control">
                                <option value="">Sin especificar</option>
                                <option value="female" {{ old('gender') === 'female' ? 'selected' : '' }}>Femenino</option>
                                <option value="male" {{ old('gender') === 'male' ? 'selected' : '' }}>Masculino</option>
                                <option value="non_binary" {{ old('gender') === 'non_binary' ? 'selected' : '' }}>No binario</option>
                                <option value="other" {{ old('gender') === 'other' ? 'selected' : '' }}>Otro / Prefiere no responder</option>
                            </select>
                        </div>

                        <div class="col-md-4 form-group">
                            <label>Nacionalidad <span class="text-danger">*</span></label>
                            <select name="nationality_country_id" id="admin-nationality-select" class="form-control" required>
                                @foreach($countries as $country)
                                    <option value="{{ $country->id }}" {{ (string) $oldNationalityId === (string) $country->id ? 'selected' : '' }}>
                                        {{ $country->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-4 form-group {{ $initialIsChile ? '' : 'd-none' }}" id="admin-rut-group">
                            <label>RUT <span class="text-danger">*</span></label>
                            <input type="text" name="rut" id="admin-rut-input" value="{{ old('rut') }}" class="form-control" placeholder="Ej: 12345678-9" {{ $initialIsChile ? 'required' : 'disabled' }}>
                        </div>

                        <div class="col-md-4 form-group {{ $initialIsChile ? 'd-none' : '' }}" id="admin-passport-group">
                            <label>DNI / Pasaporte <span class="text-danger">*</span></label>
                            <input type="text" name="passport" id="admin-passport-input" value="{{ old('passport') }}" class="form-control" {{ $initialIsChile ? 'disabled' : 'required' }}>
                        </div>

                        <div class="col-12 mt-3 mb-2">
                            <h5 class="text-uppercase text-muted" style="font-size: 12px;">2. Pago, Facturación y Orden de Compra</h5>
                            <hr class="mt-1">
                        </div>

                        <div class="col-md-3 form-group">
                            <label>Monto Pactado / Pagado (CLP) <span class="text-danger">*</span></label>
                            <input type="text" name="amount" value="{{ old('amount') }}" class="form-control" required placeholder="Ej: 500000">
                        </div>

                        <div class="col-md-3 form-group">
                            <label>Canal de Pago <span class="text-danger">*</span></label>
                            <select name="managment" class="form-control" required>
                                <option value="transfer" {{ old('managment', 'transfer') === 'transfer' ? 'selected' : '' }}>Transferencia</option>
                                <option value="webpay" {{ old('managment') === 'webpay' ? 'selected' : '' }}>WebPay</option>
                            </select>
                        </div>

                        <div class="col-md-3 form-group">
                            <label>Estado del Pago <span class="text-danger">*</span></label>
                            <select name="status" id="admin-status-select" class="form-control" required>
                                <option value="pending" {{ $initialStatus === 'pending' ? 'selected' : '' }}>Pendiente</option>
                                <option value="pagado" {{ $initialStatus === 'pagado' ? 'selected' : '' }}>Pagado</option>
                            </select>
                        </div>

                        <div class="col-md-3 form-group">
                            <label>Facturación <span class="text-danger">*</span></label>
                            <select name="billing_method" id="admin-billing-select" class="form-control" required>
                                <option value="receipt" {{ $initialBilling !== 'invoice' ? 'selected' : '' }}>Boleta</option>
                                <option value="invoice" {{ $initialBilling === 'invoice' ? 'selected' : '' }}>Factura</option>
                            </select>
                        </div>

                        <div id="admin-invoice-wrapper" class="col-12 {{ $initialBilling === 'invoice' ? '' : 'd-none' }}">
                            <div class="row p-3 mb-3 rounded" style="background-color: #f8f9fa; border: 1px solid #dee2e6;">
                                <div class="col-md-4 form-group">
                                    <label>Razón Social <span class="text-danger">*</span></label>
                                    <input type="text" name="invoice_data[business_name]" value="{{ old('invoice_data.business_name') }}" class="form-control admin-invoice-req">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>RUT Empresa <span class="text-danger">*</span></label>
                                    <input type="text" name="invoice_data[rut]" value="{{ old('invoice_data.rut') }}" class="form-control admin-invoice-req">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>Giro <span class="text-danger">*</span></label>
                                    <input type="text" name="invoice_data[business_activity]" value="{{ old('invoice_data.business_activity') }}" class="form-control admin-invoice-req">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>Dirección <span class="text-danger">*</span></label>
                                    <input type="text" name="invoice_data[address]" value="{{ old('invoice_data.address') }}" class="form-control admin-invoice-req">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>Ciudad <span class="text-danger">*</span></label>
                                    <input type="text" name="invoice_data[city]" value="{{ old('invoice_data.city') }}" class="form-control admin-invoice-req">
                                </div>
                                <div class="col-md-4 form-group">
                                    <label>Teléfono <span class="text-danger">*</span></label>
                                    <input type="text" name="invoice_data[phone]" value="{{ old('invoice_data.phone') }}" class="form-control admin-invoice-req">
                                </div>
                                <div class="col-12 form-group mb-0">
                                    <label>Observación de facturación</label>
                                    <input type="text" name="invoice_data[note]" value="{{ old('invoice_data.note') }}" class="form-control">
                                </div>
                            </div>
                        </div>

                        <div class="col-md-4 form-group">
                            <label>Orden de compra (Opcional)</label>
                            <select name="po_input_mode" id="admin-po-mode" class="form-control">
                                <option value="none" {{ $initialPoMode === 'none' ? 'selected' : '' }}>No aplica</option>
                                <option value="number" {{ $initialPoMode === 'number' ? 'selected' : '' }}>Número</option>
                                <option value="file" {{ $initialPoMode === 'file' ? 'selected' : '' }}>Documento</option>
                            </select>
                        </div>

                        <div class="col-md-4 form-group {{ $initialPoMode === 'number' ? '' : 'd-none' }}" id="admin-po-number-wrap">
                            <label>Número de Orden de Compra</label>
                            <input type="text" name="purchase_order_number" value="{{ old('purchase_order_number') }}" class="form-control">
                        </div>

                        <div class="col-md-4 form-group {{ $initialPoMode === 'file' ? '' : 'd-none' }}" id="admin-po-file-wrap">
                            <label>Archivo Orden de Compra</label>
                            <input type="file" name="purchase_order_file" class="form-control-file" accept=".pdf,.jpg,.jpeg,.png">
                        </div>

                        <div class="col-md-12 form-group">
                            <label>Observación interna / nota del cliente (Opcional)</label>
                            <input type="text" name="user_observation" value="{{ old('user_observation') }}" class="form-control">
                        </div>

                        <div class="col-12 mt-3 mb-2">
                            <h5 class="text-uppercase text-muted" style="font-size: 12px;">3. Nómina de Asistentes (Excel opcional)</h5>
                            <hr class="mt-1">
                        </div>

                        <div class="col-md-12 form-group">
                            <div class="p-3 rounded" style="background-color: #f8f9fa; border: 1px solid #dee2e6;">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <label class="mb-0"><strong>Cargar Excel de participantes</strong></label>
                                    <a href="#" id="admin-template-btn" class="btn btn-sm btn-outline-secondary" title="Primero selecciona un evento en el paso 1">
                                        <i class="fa fa-download mr-1"></i> Descargar plantilla Excel del evento
                                    </a>
                                </div>
                                <small id="admin-template-hint" class="text-warning d-block mb-2">
                                    Selecciona primero un evento en la sección 1 para habilitar la descarga de su plantilla.
                                </small>
                                <input type="file" name="participants_excel" class="form-control-file" accept=".xlsx,.xls,.csv">
                                <small class="text-muted d-block mt-1">Es el mismo formato Excel que puedes enviar al cliente para completar la nómina; al importarlo desde Administración también se aceptan tickets cerrados o sin cupo público.</small>

                                <div class="mt-3">
                                    <input type="hidden" name="consumes_capacity" value="0">
                                    <label class="d-inline-flex align-items-center mr-4" style="cursor: pointer;">
                                        <input type="checkbox" name="consumes_capacity" value="1" {{ old('consumes_capacity', '1') ? 'checked' : '' }} style="position: static; opacity: 1; margin-right: 6px;">
                                        Descontar del cupo disponible de los tickets
                                    </label>

                                    <input type="hidden" name="send_buyer_email" value="0">
                                    <label class="d-inline-flex align-items-center mr-4" style="cursor: pointer;">
                                        <input type="checkbox" name="send_buyer_email" value="1" {{ old('send_buyer_email') ? 'checked' : '' }} style="position: static; opacity: 1; margin-right: 6px;">
                                        Enviar correo de pago/solicitud al responsable del pago
                                    </label>
                                </div>

                                <div id="admin-approve-now-box" class="mt-2 {{ $initialStatus === 'pagado' ? '' : 'd-none' }}">
                                    <input type="hidden" name="approve_now" value="0">
                                    <label class="d-inline-flex align-items-center mr-4" style="cursor: pointer;">
                                        <input type="checkbox" name="approve_now" id="admin-approve-now-check" value="1" {{ old('approve_now', '1') ? 'checked' : '' }} style="position: static; opacity: 1; margin-right: 6px;">
                                        Aprobar e inscribir asistentes cargados de inmediato
                                    </label>

                                    <input type="hidden" name="send_participant_emails" value="0">
                                    <label class="d-inline-flex align-items-center" style="cursor: pointer;">
                                        <input type="checkbox" name="send_participant_emails" value="1" {{ old('send_participant_emails') ? 'checked' : '' }} style="position: static; opacity: 1; margin-right: 6px;">
                                        Enviar correo de confirmación individual a los asistentes
                                    </label>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 text-right mt-3">
                            <button type="submit" class="btn btn-dark">
                                <i class="fa fa-check mr-1"></i> Guardar Venta Grupal
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

@endsection

@section('footer')
    <script>
        $(document).ready(function () {
            var chileId = '{{ $chile->id }}';
            var templateBase = '/pagos/grupal/plantilla';

            function syncNationality() {
                var isChile = String($('#admin-nationality-select').val()) === String(chileId);
                $('#admin-rut-group').toggleClass('d-none', !isChile);
                $('#admin-passport-group').toggleClass('d-none', isChile);
                $('#admin-rut-input').prop('disabled', !isChile).prop('required', isChile);
                $('#admin-passport-input').prop('disabled', isChile).prop('required', !isChile);
            }
            $('#admin-nationality-select').on('change', syncNationality);
            syncNationality();

            function syncBilling() {
                var isInvoice = $('#admin-billing-select').val() === 'invoice';
                $('#admin-invoice-wrapper').toggleClass('d-none', !isInvoice);
                $('.admin-invoice-req').prop('disabled', !isInvoice).prop('required', isInvoice);
            }
            $('#admin-billing-select').on('change', syncBilling);
            syncBilling();

            function syncPo() {
                var mode = $('#admin-po-mode').val();
                $('#admin-po-number-wrap').toggleClass('d-none', mode !== 'number');
                $('#admin-po-file-wrap').toggleClass('d-none', mode !== 'file');
            }
            $('#admin-po-mode').on('change', syncPo);
            syncPo();

            function syncStatus() {
                var isPaid = $('#admin-status-select').val() === 'pagado';
                $('#admin-approve-now-box').toggleClass('d-none', !isPaid);
            }
            $('#admin-status-select').on('change', syncStatus);
            syncStatus();

            function syncTemplate() {
                var eventId = $('#admin-event-select').val();
                var $btn = $('#admin-template-btn');
                var $hint = $('#admin-template-hint');
                if (eventId) {
                    $btn.attr('href', templateBase + '/' + eventId)
                        .removeClass('btn-outline-secondary')
                        .addClass('btn-primary')
                        .attr('title', 'Descargar plantilla Excel del evento seleccionado');
                    $hint.addClass('d-none').removeClass('text-danger font-weight-bold').addClass('text-warning');
                    $('#admin-event-select').removeClass('is-invalid');
                } else {
                    $btn.attr('href', '#')
                        .removeClass('btn-primary')
                        .addClass('btn-outline-secondary')
                        .attr('title', 'Primero selecciona un evento en el paso 1');
                    $hint.removeClass('d-none');
                }
            }
            $('#admin-event-select').on('change', syncTemplate);
            $('#admin-template-btn').on('click', function (e) {
                var $eventSelect = $('#admin-event-select');
                if (!$eventSelect.val()) {
                    e.preventDefault();
                    $eventSelect.addClass('is-invalid');
                    $('#admin-template-hint')
                        .removeClass('d-none text-warning')
                        .addClass('text-danger font-weight-bold');
                    $eventSelect[0].scrollIntoView({ behavior: 'smooth', block: 'center' });
                    $eventSelect.trigger('focus');
                }
            });
            syncTemplate();
        });
    </script>
@endsection
