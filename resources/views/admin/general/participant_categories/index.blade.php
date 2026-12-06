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
                <a class="btn btn-info m-l-15" href="{{ route('participant-categories.create') }}">
                    <i class="fa fa-plus-circle"></i> Nueva Categoría
                </a>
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
                    <h4 class="card-title">Catálogo de Categorías de Participantes</h4>
                    <h6 class="card-subtitle mb-3">
                        Roles disponibles para clasificar asistentes manuales (Speakers, Staff, Becados, Auspiciadores, etc.) y determinar si descuentan cupo por defecto.
                    </h6>

                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Orden</th>
                                    <th>Nombre</th>
                                    <th>Descripción</th>
                                    <th>Cupo por defecto</th>
                                    <th>Estado</th>
                                    <th>Inscritos</th>
                                    <th width="140px">Acción</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($categories as $category)
                                    <tr>
                                        <td>{{ $category->position }}</td>
                                        <td>
                                            <strong>{{ $category->name }}</strong>
                                            @if($category->is_system)
                                                <span class="badge badge-secondary ml-1">Sistema</span>
                                            @endif
                                        </td>
                                        <td>{{ $category->description ?: '-' }}</td>
                                        <td>
                                            @if($category->consumes_capacity_default)
                                                <span class="badge badge-info">Descuenta cupo</span>
                                            @else
                                                <span class="badge badge-light">No descuenta cupo</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if($category->is_active)
                                                <span class="badge badge-success">Activa</span>
                                            @else
                                                <span class="badge badge-danger">Inactiva</span>
                                            @endif
                                        </td>
                                        <td>{{ $category->enrolls_count }}</td>
                                        <td>
                                            <a href="{{ route('participant-categories.edit', $category->id) }}" class="btn btn-primary btn-sm" title="Editar">
                                                <i class="fa fa-edit"></i>
                                            </a>
                                            @if(!$category->is_system)
                                                <form action="{{ route('participant-categories.destroy', $category->id) }}" method="POST" style="display:inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-danger btn-sm" title="Eliminar" onclick="return confirm('¿Está seguro de eliminar la categoría {{ $category->name }}?')">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7">No hay categorías registradas.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection
