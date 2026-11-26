@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3">Dashboard</h1>
    @if(in_array('talento_humano', session('usuario_roles', [])) || in_array('admin', session('usuario_roles', [])))
        <a class="btn btn-primary" href="{{ route('paz.create') }}">Nueva solicitud</a>
    @endif
</div>

<div class="row g-3 mb-4">
    <div class="col-md-6"><div class="card border-warning"><div class="card-body">
        <div class="text-muted">Pendientes</div><div class="fs-2 fw-bold">{{ $pendientes }}</div>
    </div></div></div>
    <div class="col-md-6"><div class="card border-success"><div class="card-body">
        <div class="text-muted">Aprobados</div><div class="fs-2 fw-bold">{{ $aprobados }}</div>
    </div></div></div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card"><div class="card-header">Ultimas solicitudes</div>
            <div class="table-responsive"><table class="table table-hover mb-0">
                <thead><tr><th>Colaborador</th><th>Sede</th><th>Estado</th><th></th></tr></thead>
                <tbody>
                @foreach($items as $item)
                    <tr><td>{{ $item->nombre_completo }}</td><td>{{ $item->sede }}</td>
                    <td><span class="badge text-bg-secondary">{{ $item->estado }}</span></td>
                    <td><a href="{{ route('paz.show', $item->id) }}">Ver</a></td></tr>
                @endforeach
                </tbody>
            </table></div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card"><div class="card-header">Notificaciones</div>
            <div class="list-group list-group-flush">
                @forelse($notificaciones as $notification)
                    <div class="list-group-item">
                        <div>{{ $notification->mensaje }}</div>
                        @if($notification->paz_y_salvo_id)
                            <a href="{{ route('paz.show', $notification->paz_y_salvo_id) }}">Abrir solicitud</a>
                        @endif
                    </div>
                @empty
                    <div class="list-group-item text-muted">Sin pendientes</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
