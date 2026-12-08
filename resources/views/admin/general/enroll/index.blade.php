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
                @if( $authUser->canDo('events.create') )
                    <a class="btn btn-info m-l-15" href="{{ route('enrolls.create', $event->id) }}">
                        <i class="fa fa-plus-circle"></i> Inscribir Asistente
                    </a>
                @endif
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            @include('admin.common.flash')
        </div>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">

                    @php
                        $downloadParams = array_filter([
                            'search' => request('search'),
                            'category' => request('category'),
                            'download' => 1,
                        ], fn ($v) => $v !== null && $v !== '');
                        $downloadUrl = route('enrolls.index', $event->id) . '?' . http_build_query($downloadParams);
                    @endphp

                    <h4 class="card-title" style="z-index: 1;">
                        <b>Inscritos para: </b>
                        {{ $event->name }}
                        @if ($people !== null)
                            <small>({{ $people }} {{ $people === 1 ? 'persona' : 'personas' }} · {{ sizeof($assistants) }} tickets)</small>
                        @else
                            <small>({{ sizeof($assistants) }} Inscritos)</small>
                        @endif
                        <small>(<b>{{ $total_format }}</b> Total recaudación)</small>
                        <div class="float-right pull-right" style="z-index: 999">
                            @if( $authUser->canDo('payments.group.template') )
                                <a href="{{ route('payments.group.template', $event->id) }}" class="btn btn-outline-primary m-l-10" title="Descargar formato Excel de carga masiva para pagos grupales de este evento">
                                    <i class="fa fa-file-excel-o mr-1"></i> Plantilla Excel (Grupal)
                                </a>
                            @endif
                            @if( sizeof($assistants) > 0 )
                                <a href="{{ $downloadUrl }}" class="btn btn-dark m-l-10">Descargar Inscritos</a>
                            @endif
                        </div>
                    </h4>
                    <h6 class="card-subtitle mb-3" style="z-index: 1;">A continuación se muestran los inscritos al evento.</h6>

                    <form method="GET" class="row">
                        <div class="col-md-7 mb-3">
                            <input type="text" name="search" value="{{ request('search') }}" class="form-control" placeholder="Buscar por nombre, apellido o correo.">
                        </div>
                        <div class="col-md-5 mb-3">
                            <div class="input-group">
                                <select name="category" class="form-control">
                                    <option value="">Todas las categorías</option>
                                    @foreach($categories as $category)
                                        @php $optValue = $category->slug === 'asistente' ? 'asistente' : (string) $category->id; @endphp
                                        <option value="{{ $optValue }}" {{ (string) $categoryFilter === $optValue ? 'selected' : '' }}>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                                <div class="input-group-append">
                                    <button class="btn btn-info" type="submit">Filtrar</button>
                                </div>
                            </div>
                        </div>
                    </form>

                    <div class="table-responsive mt-1">
                        <table class="table">
                            <thead>
                                <tr>
                                    <th>Fecha</th>
                                    <th>Nombre</th>
                                    <th>RUT</th>
                                    <th>DNI</th>
                                    <th>Email</th>
                                    <th>Categoría</th>
                                    <th>Ticket</th>
                                    @if(count($event->coupons))
                                        <th>Cupón</th>
                                    @endif
                                    <th>¿Asistió?</th>
                                    <th width='15%'>Acción</th>
                                </tr>
                            </thead>
                            <tbody>

                                @if( sizeof($assistants) > 0 && count($assistants) > 0)

                                    @foreach( $assistants as $assistant )
                                    @php
                                        $catName = $assistant->participantCategoryName();
                                        $isDefaultCat = $catName === \Masso\ParticipantCategory::DEFAULT_NAME;
                                    @endphp
                                    <tr>
                                        <td>{{ date('d-m-Y H:i', strtotime($assistant->created_at)) }}</td>
                                        <td>{{ $assistant->getName() }}</td>
                                        <td>{{ $assistant->rut_print }}</td>
                                        <td>{{ $assistant->passport }}</td>
                                        <td>{{ $assistant->email }}</td>
                                        <td>
                                            <span class="badge {{ $isDefaultCat ? 'badge-light' : 'text-white' }}" @if(!$isDefaultCat) style="background-color: #761A7D;" @endif>{{ $catName }}</span>
                                            @if ($assistant->isManual())
                                                <span class="badge badge-info" title="Agregado desde el admin">Manual</span>
                                            @elseif ($assistant->payment && $assistant->payment->isGroup())
                                                <span class="badge badge-dark" title="Inscripción por compra grupal">Grupal</span>
                                            @endif
                                        </td>
                                        <td>
                                            {{ $assistant->ticket ? $assistant->ticket->name : '-' }}
                                            @php $entry = $people !== null ? $assistant->entry() : null; @endphp
                                            @if ($entry)
                                                <br><small class="text-muted">de {{ $entry->name }} (entrada {{ $entry->number }}, folio {{ $entry->payment_id }})</small>
                                            @endif
                                        </td>
                                        @if(count($event->coupons))
                                            <td>
                                                @if ($assistant->payment && $assistant->payment->coupon)
                                                    {{ $assistant->payment->coupon->code }}
                                                @endif
                                            </td>
                                        @endif
                                        <td><label class="badge badge-dark">No</label></td>
                                        <td>
                                            <a title="Ver Inscripción" class="btn btn-primary btn-sm" href="{{ route('enrolls.show', [$event->id, $assistant->id]) }}"><i class="fa fa-search"></i></a>
                                            <form class="form-inline" action="{{ route('enrolls.destroy', [$event->id, $assistant->id]) }}" method="POST" style="display:inline">
                                                @csrf
                                                @method('DELETE')
                                                <button title="Eliminar Inscrito" class="btn btn-danger btn-sm" onclick="javascript:return confirm('¿Esta seguro de eliminar este inscrito al evento?')"><i class="fa fa-trash"></i></button>
                                            </form>
                                        </td>
                                    </tr>
                                    @endforeach

                                @else
                                    <tr>
                                        <td colspan="10">
                                            No se encontraron asistentes inscritos.
                                        </td>
                                    </tr>
                                @endif

                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>

@endsection

@section('footer')
    <script type="text/javascript">
        $('#mdate').bootstrapMaterialDatePicker({ weekStart: 1, time: false });
    </script>
@endsection
