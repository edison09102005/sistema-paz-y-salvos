@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between mb-3">
    <h1 class="h3">Paz y salvo #{{ $item->id }}</h1>
    <span class="badge text-bg-primary align-self-start">{{ $item->estado }}</span>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card"><div class="card-body">
            <dl class="row mb-0">
                <dt class="col-4">Sede</dt><dd class="col-8">{{ $item->sede }}</dd>
                <dt class="col-4">Colaborador</dt><dd class="col-8">{{ $item->nombre_completo }}</dd>
                <dt class="col-4">Documento</dt><dd class="col-8">{{ $item->numero_documento }}</dd>
                <dt class="col-4">Cargo</dt><dd class="col-8">{{ $item->cargo ?: 'No informado' }}</dd>
                <dt class="col-4">Marca</dt><dd class="col-8">{{ $item->marca ?: 'Pendiente' }}</dd>
                <dt class="col-4">Modelo</dt><dd class="col-8">{{ $item->modelo ?: 'Pendiente' }}</dd>
                <dt class="col-4">Serial</dt><dd class="col-8">{{ $item->serial ?: 'Pendiente' }}</dd>
                <dt class="col-4">Estado físico</dt><dd class="col-8">{{ $item->estado_fisico ?: 'Pendiente' }}</dd>
            </dl>
            @if($item->motivo_rechazo)
                <div class="alert alert-danger mt-3 mb-0">Motivo: {{ $item->motivo_rechazo }}</div>
            @endif
        </div></div>
    </div>

    <div class="col-lg-7">
        @if($item->estado === 'pendiente_director'
            && (in_array('director_sede', session('usuario_roles', [])) || in_array('admin', session('usuario_roles', []))))
            <div class="card"><div class="card-header">Completar como director</div><div class="card-body">
                <form method="POST" action="{{ route('paz.submit', $item->id) }}" enctype="multipart/form-data">
                    @csrf
                    <div class="row g-2">
                        <div class="col-md-6"><label class="form-label">Marca</label><input class="form-control" name="marca" required></div>
                        <div class="col-md-6"><label class="form-label">Modelo</label><input class="form-control" name="modelo"></div>
                        <div class="col-md-6"><label class="form-label">Serial</label><input class="form-control" name="serial" required></div>
                        <div class="col-md-6"><label class="form-label">Firma PNG/JPG</label><input class="form-control" type="file" name="firma" accept="image/png,image/jpeg,image/webp" required></div>
                        <div class="col-12"><label class="form-label">Descripcion</label><textarea class="form-control" name="descripcion_equipo" required></textarea></div>
                        <div class="col-12"><label class="form-label">Estado físico</label><textarea class="form-control" name="estado_fisico" required></textarea></div>
                        <div class="col-12"><label class="form-label">Evidencias fotográficas</label><input class="form-control" type="file" name="evidencias[]" accept="image/jpeg,image/png,image/webp" multiple required></div>
                    </div>
                    <button class="btn btn-success mt-3">Enviar paz y salvo</button>
                </form>
            </div></div>
        @elseif($item->estado === 'pendiente_soporte'
            && (in_array('soporte', session('usuario_roles', [])) || in_array('admin', session('usuario_roles', []))))
            <div class="card"><div class="card-header">Aprobacion de soporte - Bogota</div><div class="card-body">
                <form method="POST" action="{{ route('paz.resolve', $item->id) }}">
                    @csrf
                    <select class="form-select mb-2" name="decision" required>
                        <option value="aprobado">Aprobar</option>
                        <option value="rechazado">Rechazar</option>
                    </select>
                    <textarea class="form-control mb-2" name="motivo_rechazo" placeholder="Motivo obligatorio al rechazar"></textarea>
                    <button class="btn btn-primary">Registrar resolucion</button>
                </form>
            </div></div>
        @endif
    </div>
</div>

<div class="card mt-3"><div class="card-header">Evidencias</div><div class="card-body">
    @forelse($evidencias as $evidencia)
        <div class="border rounded p-2 mb-2">
            {{ $evidencia->nombre_original }} · {{ number_format($evidencia->tamano_bytes / 1024, 1) }} KB
        </div>
    @empty
        <span class="text-muted">Aun no hay evidencias</span>
    @endforelse
</div></div>
@endsection
