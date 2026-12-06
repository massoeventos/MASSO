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
                    <li class="breadcrumb-item"><a href="{{ route('enrolls.index', $event->id) }}">{{ $event->name }}</a></li>
                    <li class="breadcrumb-item active">{{ $title }}</li>
                </ol>

                <a href="{{ route('enrolls.index', $event->id) }}" class="btn btn-danger m-l-15">
                    <i class="fa fa-arrow-left"></i> Volver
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
        $defaultCategory = $categories->firstWhere('slug', 'speaker') ?? $categories->first();
        $selectedCategoryId = old('participant_category_id', $defaultCategory ? $defaultCategory->id : '');
        $selectedCategoryObj = $categories->firstWhere('id', (int) $selectedCategoryId) ?? $defaultCategory;
        $defaultConsumesCapacity = $selectedCategoryObj ? $selectedCategoryObj->consumes_capacity_default : true;
        $consumesCapacityChecked = old('_submitted') ? (bool) old('consumes_capacity') : $defaultConsumesCapacity;
        $sendEmailChecked = old('_submitted') ? (bool) old('send_email') : true;
        $docType = old('document_type', 'rut');
        $oldTicketIds = array_map('intval', (array) old('ticket_ids', []));
    @endphp

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-12">
                            <h4 class="card-title">Nuevo Asistente Evento</h4>
                        </div>
                        <div class="col-12">
                            <h6 class="card-subtitle">
                                La inscripción quedará integrada al perfil del asistente (acceso a Mi Cuenta), con costo $0 y categoría asignada.
                            </h6>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('enrolls.store', $event->id) }}" enctype="multipart/form-data" class="row">
                        @csrf
                        <input type="hidden" name="_submitted" value="1">

                        <div class="col-md-12 left-wrapper loading-wrapper">
                            <div class="row">
                                <div class="col-md-4">
                                    <label class="m-t-20">Nombre Asistente <span class="text-danger">*</span></label>
                                    <input type="text" name="name" value="{{ old('name') }}" class="form-control" required placeholder="Ej: Paola">
                                </div>
                                <div class="col-md-4">
                                    <label class="m-t-20">Apellido Asistente <span class="text-danger">*</span></label>
                                    <input type="text" name="lastname" value="{{ old('lastname') }}" class="form-control" required placeholder="Ej: Massó">
                                </div>
                                <div class="col-md-4">
                                    <label class="m-t-20">Correo Asistente <span class="text-danger">*</span></label>
                                    <input type="email" name="email" value="{{ old('email') }}" class="form-control" required placeholder="Ej: paola@massoeventos.cl">
                                </div>

                                <div class="col-md-4">
                                    <label class="m-t-20">Categoría de Participante <span class="text-danger">*</span></label>
                                    <select name="participant_category_id" id="participant_category_id" class="form-control" required>
                                        @foreach($categories as $category)
                                            <option
                                                value="{{ $category->id }}"
                                                data-consumes-capacity="{{ $category->consumes_capacity_default ? '1' : '0' }}"
                                                {{ (int) $selectedCategoryId === (int) $category->id ? 'selected' : '' }}
                                            >
                                                {{ $category->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted">Define el rol del participante (Speaker, Staff, Becado, etc.).</small>
                                </div>

                                <div class="col-md-4">
                                    <label class="m-t-20">Tipo de Documento</label>
                                    <select name="document_type" id="document_type" class="form-control">
                                        <option value="rut" {{ $docType === 'rut' ? 'selected' : '' }}>RUT chileno</option>
                                        <option value="passport" {{ $docType === 'passport' ? 'selected' : '' }}>DNI o Pasaporte (extranjero)</option>
                                        <option value="none" {{ $docType === 'none' ? 'selected' : '' }}>Sin documento (opcional)</option>
                                    </select>
                                </div>

                                <div class="col-md-4" id="doc-rut-wrapper">
                                    <label class="m-t-20">RUT <span class="text-danger">*</span></label>
                                    <input type="text" name="rut" id="input_rut" value="{{ old('rut') }}" class="form-control" placeholder="Ej: 11.111.111-1">
                                </div>

                                <div class="col-md-4" id="doc-passport-wrapper" style="display: none;">
                                    <label class="m-t-20">DNI o Pasaporte <span class="text-danger">*</span></label>
                                    <input type="text" name="passport" id="input_passport" value="{{ old('passport') }}" class="form-control" placeholder="Ej: AB123456">
                                </div>

                                <div class="col-12 m-t-20">
                                    <label class="d-block">Entradas / Tickets asignados (costo $0) <span class="text-danger">*</span></label>
                                    <small class="text-muted d-block mb-2">Puedes seleccionar uno o más tickets del evento, incluso si están agotados o fuera de fecha de venta pública.</small>
                                    <div class="ticket-selector-grid">
                                        @forelse($tickets as $ticket)
                                            @php
                                                $isChecked = in_array((int) $ticket->id, $oldTicketIds, true);
                                                $available = $ticket->availableCount();
                                                $onWindow = $ticket->isOnSaleWindow();
                                            @endphp
                                            <label class="ticket-option-card {{ $isChecked ? 'is-selected' : '' }}">
                                                <input
                                                    type="checkbox"
                                                    name="ticket_ids[]"
                                                    value="{{ $ticket->id }}"
                                                    class="ticket-checkbox"
                                                    {{ $isChecked ? 'checked' : '' }}
                                                >
                                                <div class="ticket-option-body">
                                                    <div class="ticket-option-title">
                                                        <strong>{{ $ticket->name }}</strong>
                                                        @if($ticket->isComplementary())
                                                            <span class="badge badge-secondary ml-1">Complementario</span>
                                                        @endif
                                                    </div>
                                                    <div class="ticket-option-meta text-muted">
                                                        Valor público: ${{ number_format((int) $ticket->price, 0, ',', '.') }}
                                                        · Cupos disponibles: <strong>{{ $available }}</strong>
                                                        @if(!$ticket->is_active)
                                                            <span class="badge badge-dark ml-1">Inactivo</span>
                                                        @elseif(!$onWindow)
                                                            <span class="badge badge-warning ml-1">Fuera de fecha</span>
                                                        @elseif($available < 1)
                                                            <span class="badge badge-danger ml-1">Agotado</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </label>
                                        @empty
                                            <div class="alert alert-warning mb-0">Este evento no tiene tickets creados aún.</div>
                                        @endforelse
                                    </div>
                                </div>

                                <div class="col-12 m-t-20">
                                    <div class="p-3 rounded" style="background-color: #f8f9fa; border: 1px solid #e9ecef;">
                                        <div class="row">
                                            <div class="col-md-6">
                                                <input type="hidden" name="consumes_capacity" value="0">
                                                <label class="d-flex align-items-start mb-0" style="cursor: pointer;">
                                                    <input
                                                        type="checkbox"
                                                        id="consumes_capacity"
                                                        name="consumes_capacity"
                                                        value="1"
                                                        {{ $consumesCapacityChecked ? 'checked' : '' }}
                                                        style="position: static; opacity: 1; width: 16px; height: 16px; margin-top: 3px; margin-right: 8px; flex-shrink: 0;"
                                                    >
                                                    <span>
                                                        <strong>Descontar del cupo disponible del ticket</strong>
                                                        <small class="form-text text-muted">
                                                            Se ajusta automáticamente según la categoría (desmarcado por defecto para Staff y Prensa).
                                                        </small>
                                                    </span>
                                                </label>
                                            </div>
                                            <div class="col-md-6 mt-2 mt-md-0">
                                                <input type="hidden" name="send_email" value="0">
                                                <label class="d-flex align-items-start mb-0" style="cursor: pointer;">
                                                    <input
                                                        type="checkbox"
                                                        id="send_email"
                                                        name="send_email"
                                                        value="1"
                                                        {{ $sendEmailChecked ? 'checked' : '' }}
                                                        style="position: static; opacity: 1; width: 16px; height: 16px; margin-top: 3px; margin-right: 8px; flex-shrink: 0;"
                                                    >
                                                    <span>
                                                        <strong>Enviar correo de confirmación al asistente</strong>
                                                        <small class="form-text text-muted">
                                                            Se encola en el próximo envío automático (sin copiar a pagos).
                                                        </small>
                                                    </span>
                                                </label>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12 m-t-20">
                                    <a class="btn btn-outline-secondary btn-sm" data-toggle="collapse" href="#extraFieldsCollapse" role="button" aria-expanded="false" aria-controls="extraFieldsCollapse">
                                        <i class="fa fa-plus-square mr-1"></i> Información adicional (opcional)
                                    </a>
                                    <div class="collapse mt-3 {{ old('user_observation') ? 'show' : '' }}" id="extraFieldsCollapse">
                                        <div class="p-3 rounded" style="background-color: #f7f7f7; border: 1px solid #e5e5e5;">
                                            <div class="row">
                                                <div class="col-12">
                                                    <label>Observación interna / Nota administrativa</label>
                                                    <textarea name="user_observation" rows="2" class="form-control" placeholder="Ej: Speaker invitado por Dr. Pérez / Beca Laboratorio X">{{ old('user_observation') }}</textarea>
                                                </div>

                                                @if($inputs->isNotEmpty())
                                                    <div class="col-12 mt-3">
                                                        <h6 class="text-uppercase text-muted mb-2" style="font-size: 11px;">Campos personalizados del evento (opcionales)</h6>
                                                    </div>
                                                    @foreach($inputs as $input)
                                                        @php $fieldKey = str_replace(' ', '_', $input->name); @endphp
                                                        <div class="col-md-6 mt-2">
                                                            <label>{{ $input->name }}</label>
                                                            @if($input->type === 'file')
                                                                <input type="file" name="{{ $fieldKey }}" class="form-control-file" accept=".png,.jpg,.jpeg,.pdf">
                                                            @else
                                                                <input type="text" name="{{ $fieldKey }}" value="{{ old($fieldKey) }}" class="form-control">
                                                            @endif
                                                        </div>
                                                    @endforeach
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12 mt-4 add-ticket text-right">
                                    <button type="submit" class="btn btn-dark" @if($tickets->isEmpty()) disabled @endif>
                                        <i class="fa fa-check mr-1"></i> Añadir Asistente
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

@endsection

@section('footer')
    <style type="text/css">
        .card-body {
            flex: 1 1 auto;
            padding: 35px;
        }
        .ticket-selector-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(290px, 1fr));
            gap: 10px;
        }
        .ticket-option-card {
            display: flex;
            align-items: flex-start;
            gap: 10px;
            padding: 12px 14px;
            border: 1px solid #dee2e6;
            border-radius: 6px;
            background: #fff;
            cursor: pointer;
            margin-bottom: 0;
            transition: border-color .15s ease, background-color .15s ease;
        }
        .ticket-option-card:hover {
            border-color: #761A7D;
        }
        .ticket-option-card.is-selected {
            border-color: #761A7D;
            background-color: #faf4fb;
        }
        .ticket-option-card input[type="checkbox"] {
            position: static;
            opacity: 1;
            margin-top: 3px;
            flex-shrink: 0;
        }
        .ticket-option-body {
            flex: 1;
            min-width: 0;
        }
        .ticket-option-meta {
            font-size: 12px;
            margin-top: 3px;
        }
        .custom-control-input {
            position: absolute;
            z-index: 1;
        }
    </style>
    <script type="text/javascript">
        $(document).ready(function () {
            function syncDocumentFields() {
                var docType = $('#document_type').val();
                if (docType === 'rut') {
                    $('#doc-rut-wrapper').show();
                    $('#input_rut').prop('required', true);
                    $('#doc-passport-wrapper').hide();
                    $('#input_passport').prop('required', false);
                } else if (docType === 'passport') {
                    $('#doc-rut-wrapper').hide();
                    $('#input_rut').prop('required', false);
                    $('#doc-passport-wrapper').show();
                    $('#input_passport').prop('required', true);
                } else {
                    $('#doc-rut-wrapper').hide();
                    $('#input_rut').prop('required', false);
                    $('#doc-passport-wrapper').hide();
                    $('#input_passport').prop('required', false);
                }
            }

            $('#document_type').on('change', syncDocumentFields);
            syncDocumentFields();

            $('#participant_category_id').on('change', function () {
                var selected = $(this).find('option:selected');
                var consumesDefault = String(selected.data('consumes-capacity')) === '1';
                $('#consumes_capacity').prop('checked', consumesDefault);
            });

            $('.ticket-checkbox').on('change', function () {
                $(this).closest('.ticket-option-card').toggleClass('is-selected', $(this).is(':checked'));
            });
        });
    </script>
@endsection
