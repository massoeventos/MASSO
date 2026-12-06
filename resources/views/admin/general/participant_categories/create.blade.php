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
                    <li class="breadcrumb-item"><a href="{{ route('participant-categories.index') }}">Categorías de Participantes</a></li>
                    <li class="breadcrumb-item active">Crear</li>
                </ol>
                <a href="{{ route('participant-categories.index') }}" class="btn btn-danger m-l-15">
                    <i class="fa fa-arrow-left"></i> Volver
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
                    <h4 class="card-title">Nueva Categoría de Participante</h4>
                    <h6 class="card-subtitle mb-3">Complete los datos de la categoría que estará disponible al inscribir participantes.</h6>

                    <form method="POST" action="{{ route('participant-categories.store') }}">
                        @csrf
                        <div class="row">
                            <div class="col-md-6">
                                <label class="m-t-10">Nombre <span class="text-danger">*</span></label>
                                <input type="text" name="name" value="{{ old('name') }}" class="form-control" required maxlength="80" placeholder="Ej: Residente / Alumno">
                            </div>
                            <div class="col-md-3">
                                <label class="m-t-10">Orden</label>
                                <input type="number" name="position" value="{{ old('position', $nextPosition) }}" class="form-control" min="0" max="9999">
                            </div>
                            <div class="col-md-12 mt-3">
                                <label>Descripción (opcional)</label>
                                <input type="text" name="description" value="{{ old('description') }}" class="form-control" maxlength="255" placeholder="Breve descripción del rol">
                            </div>
                            <div class="col-md-6 mt-3">
                                <input type="hidden" name="consumes_capacity_default" value="0">
                                <label class="d-inline-flex align-items-center mb-0" style="cursor: pointer;">
                                    <input type="checkbox" name="consumes_capacity_default" value="1" {{ old('consumes_capacity_default', '1') ? 'checked' : '' }} style="position: static; opacity: 1; width: 16px; height: 16px; margin-right: 8px;">
                                    Descuenta cupo por defecto
                                </label>
                            </div>
                            <div class="col-md-6 mt-3">
                                <input type="hidden" name="is_active" value="0">
                                <label class="d-inline-flex align-items-center mb-0" style="cursor: pointer;">
                                    <input type="checkbox" name="is_active" value="1" {{ old('is_active', '1') ? 'checked' : '' }} style="position: static; opacity: 1; width: 16px; height: 16px; margin-right: 8px;">
                                    Categoría activa
                                </label>
                            </div>
                            <div class="col-12 mt-4 text-right">
                                <button type="submit" class="btn btn-dark">Guardar Categoría</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

@endsection
