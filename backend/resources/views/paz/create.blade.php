@extends('layouts.app')

@section('content')
<h1 class="h3 mb-3">Nueva solicitud de paz y salvo</h1>
<div class="card"><div class="card-body">
    <form method="POST" action="{{ route('paz.store') }}">
        @csrf
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Colaborador</label>
                <select class="form-select" name="colaborador_id" required>
                    @foreach($colaboradores as $colaborador)
                        <option value="{{ $colaborador->id }}">{{ $colaborador->nombre_completo }} - {{ $colaborador->numero_documento }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Sede</label>
                <select class="form-select" name="sede_id" required>
                    @foreach($sedes as $sede)
                        <option value="{{ $sede->id }}">{{ $sede->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Director</label>
                <select class="form-select" name="director_id" required>
                    @foreach($directores as $director)
                        <option value="{{ $director->id }}">{{ $director->nombre }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <button class="btn btn-primary mt-3">Enviar solicitud</button>
    </form>
</div></div>
@endsection
