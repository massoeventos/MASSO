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

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="row">
                        <div class="col-12">
                            <h4 class="card-title">
                                Ficha Asistente {{ $assistant->getName() }}
                                <small class="b-block">
                                    Inscripción: {{ $assistant->id }}
                                </small>
                            </h4>
                        </div>
                        <div class="col-12">
                            <h6 class="card-subtitle">A continuación se muestra la ficha del usuario.</h6>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12 left-wrapper loading-wrapper">
                            <div class="row">
                                <div class="col-md-12">
                                    <div class="alert alert-success">
                                        El usuario está asociado al evento: <b>{{ $event->name }}</b>.
                                        Su fecha de inscripción fue: {{ date('d-m-Y H:i', strtotime($assistant->created_at)) }}.
                                        @if($assistant->isManual())
                                            <span class="badge badge-info ml-2">Agregado manualmente</span>
                                        @elseif($assistant->payment && $assistant->payment->isGroup())
                                            <span class="badge badge-dark ml-2">Compra grupal</span>
                                        @else
                                            <span class="badge badge-primary text-white ml-2">Compra web</span>
                                        @endif
                                        <span class="badge badge-dark ml-1">{{ $assistant->participantCategoryName() }}</span>
                                    </div>
                                </div>

                                <div class="col-12" style="background-color: #f4f4f4; padding: 20px 20px;">
                                    <div class="row">
                                        <div class="col-12">
                                            <h5>INFORMACIÓN GENERAL</h5>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="m-t-20">Nombre Asistente</label>
                                            <span class="form-control">{{ $assistant->name }}</span>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="m-t-20">Apellido Asistente</label>
                                            <span class="form-control">{{ $assistant->lastname }}</span>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="m-t-20">RUT</label>
                                            <span class="form-control">{{ $assistant->rut_print }}</span>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="m-t-20">DNI o Pasaporte</label>
                                            <span class="form-control">{{ $assistant->passport }}</span>
                                        </div>
                                        <div class="col-md-4">
                                            <label class="m-t-20">Correo Asistente</label>
                                            <span class="form-control">{{ $assistant->email }}</span>
                                        </div>

                                        <div class="col-md-4">
                                            <label class="m-t-20">Ticket Asignado</label>
                                            <span class="form-control">{{ $assistant->ticket ? $assistant->ticket->name : '-' }}</span>
                                            @php $entry = $assistant->entry(); @endphp
                                            @if ($entry)
                                                <small class="text-muted">Va con: {{ $entry->name }} (entrada {{ $entry->number }}) · <a href="{{ route('payments.show', $entry->payment_id) }}">Ver pago #{{ $entry->payment_id }}</a></small>
                                            @endif
                                        </div>

                                        <div class="col-md-4">
                                            <label class="m-t-20">Origen de inscripción</label>
                                            <span class="form-control">{{ $assistant->isManual() ? 'Agregado manualmente' : ($assistant->payment && $assistant->payment->isGroup() ? 'Compra grupal' : 'Compra / Registro web') }}</span>
                                        </div>

                                        <div class="col-md-4">
                                            <label class="m-t-20">¿Descuenta cupo?</label>
                                            <span class="form-control">
                                                @if($assistant->paymentDetail)
                                                    {{ $assistant->paymentDetail->consumes_capacity ? 'Sí, descuenta cupo' : 'No descuenta cupo' }}
                                                @else
                                                    Registro sin detalle de pago
                                                @endif
                                            </span>
                                        </div>

                                        <div class="col-md-4">
                                            <label class="m-t-20">Categoría de Participante</label>
                                            <form method="POST" action="{{ route('enrolls.updateCategory', [$event->id, $assistant->id]) }}" class="input-group">
                                                @csrf
                                                <select name="participant_category_id" class="form-control">
                                                    @foreach($categories as $category)
                                                        <option
                                                            value="{{ $category->id }}"
                                                            {{ (int) ($assistant->participant_category_id ?: ($categories->firstWhere('slug', 'asistente')->id ?? 0)) === (int) $category->id ? 'selected' : '' }}
                                                        >
                                                            {{ $category->name }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                <div class="input-group-append">
                                                    <button type="submit" class="btn btn-dark">Guardar</button>
                                                </div>
                                            </form>
                                        </div>

                                        @if ($assistant->payment && !empty($assistant->payment->user_observation))
                                            <div class="col-md-12">
                                                <label class="m-t-20">Observación</label>
                                                <span class="form-control" style="height: auto; min-height: 38px;">{{ $assistant->payment->user_observation }}</span>
                                            </div>
                                        @endif

                                        @if ($assistant->nationalityCountry)
                                            <div class="col-md-12">
                                                <label class="m-t-20">Nacionalidad</label>
                                                <span class="form-control text-uppercase">{{ $assistant->nationalityCountry->name }}</span>
                                            </div>
                                        @endif

                                        @if ($assistant->countryRel)
                                            <div class="col-md-4">
                                                <label class="m-t-20">País de residencia</label>
                                                <span class="form-control text-uppercase">{{ $assistant->countryRel->name }}</span>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="m-t-20">Ciudad</label>
                                                <span class="form-control text-uppercase">{{ $assistant->custom_city }}</span>
                                            </div>
                                        @else
                                            @if ($assistant->cityRel)
                                                <div class="col-md-4">
                                                    <label class="m-t-20">País</label>
                                                    <span class="form-control text-uppercase">{{ $assistant->cityRel->region->country->name }}</span>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="m-t-20">Región</label>
                                                    <span class="form-control text-uppercase">{{ $assistant->cityRel->region->name }}</span>
                                                </div>
                                                <div class="col-md-4">
                                                    <label class="m-t-20">Ciudad</label>
                                                    <span class="form-control text-uppercase">{{ $assistant->cityRel->name }}</span>
                                                </div>
                                            @endif
                                        @endif

                                    </div>
                                </div>

                                @if( !empty($assistant->enrolldata) )
                                <div class="col-12">
                                    <hr>
                                </div>
                                <div class="col-12" style="background-color: #f4f4f4; padding: 20px 20px;">
                                    <div class="row">
                                        <div class="col-12">
                                            <h5>INFORMACIÓN DE INSCRIPCIÓN</h5>
                                        </div>
                                        @foreach( $assistant->enrolldata as $key => $data )
                                        <div class="col-md-4">
                                            <label class="m-t-20">{{ $key }}</label>
                                            <span class="form-control">{{ $data }}</span>
                                        </div>
                                        @endforeach
                                    </div>
                                </div>
                                @endif

                                @if( !empty($assistant->payment) )
                                <div class="col-12">
                                    <hr>
                                </div>
                                <div class="col-12" style="background-color: #f4f4f4; padding: 20px 20px;">
                                    <div class="row">
                                        <div class="col-12">
                                            <h5>INFORMACIÓN DE REGISTRO / PAGO</h5>
                                        </div>

                                        <div class="col-md-4">
                                            <label class="m-t-20">Folio</label>
                                            <span class="form-control">{{ $assistant->payment->id }}</span>
                                        </div>

                                        <div class="col-md-4">
                                            <label class="m-t-20">Fecha de Registro</label>
                                            <span class="form-control">{{ date('d-m-Y H:i', strtotime($assistant->payment->created_at)) }}</span>
                                        </div>

                                        <div class="col-md-4">
                                            <label class="m-t-20">Total Pago</label>
                                            <span class="form-control">${{ number_format($assistant->payment->amount, 0, ',', '.') }}</span>
                                        </div>

                                        @if ($assistant->payment->coupon)
                                            <div class="col-md-4">
                                                <label class="m-t-20">Cupón aplicado ({{ $assistant->payment->discount_percentage }}%)</label>
                                                <span class="form-control">{{ $assistant->payment->coupon->code }}</span>
                                            </div>
                                            <div class="col-md-4">
                                                <label class="m-t-20">Descuento aplicado</label>
                                                <span class="form-control">${{ number_format($assistant->payment->discount_amount, 0, ',', '.') }}</span>
                                            </div>
                                        @endif

                                        <div class="col-md-4">
                                            <label class="m-t-20">DTE</label>
                                            <span class="form-control">{{ $assistant->payment->dte ?: '-' }}</span>
                                        </div>

                                        <div class="col-md-4">
                                            <label class="m-t-20">Documento</label>
                                            <span class="form-control">{{ $assistant->payment->dte != '' ? route('payments.dte', $assistant->payment->id) : '-' }}</span>
                                        </div>

                                        <div class="col-md-4">
                                            <label class="m-t-20">Forma de Pago</label>
                                            <span class="form-control">{{ $assistant->payment->getCanal() }}</span>
                                        </div>

                                        @if($assistant->isManual())
                                            <div class="col-md-4">
                                                <label class="m-t-20">Estado Correo Confirmación</label>
                                                <span class="form-control">{{ (int) $assistant->payment->notified >= 1 ? 'Enviado / Omitido' : 'En cola de envío (masso:send)' }}</span>
                                            </div>
                                        @endif

                                        @if( !empty($assistant->payment->transactions->first()) )
                                        <div class="col-md-4">
                                            <label class="m-t-20">Tipo de Pago</label>
                                            <span class="form-control">{{ $assistant->payment->transactions->first()->typePayment() }}</span>
                                        </div>

                                        <div class="col-md-4">
                                            <label class="m-t-20">Tarjeta</label>
                                            <span class="form-control">{{ $assistant->payment->transactions->first()->card_number }}</span>
                                        </div>

                                        <div class="col-md-4">
                                            <label class="m-t-20">Cod. Autorización</label>
                                            <span class="form-control">{{ $assistant->payment->transactions->first()->auth_code }}</span>
                                        </div>
                                        @endif
                                    </div>
                                </div>
                                @endif

                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection

@section('footer')
    <style type="text/css">
        .left-wrapper.loading-wrapper {
            padding-right: 35px;
        }
        .card-body {
            flex: 1 1 auto;
            padding: 40px;
        }
    </style>
@endsection
