@extends('layouts.app')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3">Paz y salvos</h1>
    @if(in_array('talento_humano', session('usuario_roles', [])) || in_array('admin', session('usuario_roles', [])))
        <a class="btn btn-primary" href="{{ route('paz.create') }}">Nueva solicitud</a>
    @endif
</div>

<form class="row g-2 mb-3">
    <div class="col-md-4">
        <input class="form-control" name="q" value="{{ request('q') }}" placeholder="Nombre o documento">
    </div>
    <div class="col-md-3">
        <select class="form-select" name="estado">
            <option value="">Todos los estados</option>
            @foreach(['pendiente_director','pendiente_soporte','aprobado','rechazado','cancelado'] as $estado)
                <option value="{{ $estado }}" @selected(request('estado') === $estado)>{{ $estado }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-md-2"><button class="btn btn-outline-primary">Filtrar</button></div>
</form>

<div class="card"><div class="table-responsive"><table class="table table-hover mb-0">
    <thead><tr><th>ID</th><th>Colaborador</th><th>Documento</th><th>Sede</th><th>Estado</th><th></th></tr></thead>
    <tbody>
    @foreach($items as $item)
        <tr><td>{{ $item->id }}</td><td>{{ $item->nombre_completo }}</td><td>{{ $item->numero_documento }}</td>
            <td>{{ $item->sede }}</td><td>{{ $item->estado }}</td>
            <td><a href="{{ route('paz.show', $item->id) }}">Abrir</a></td></tr>
    @endforeach
    </tbody>
</table></div></div>
<div class="mt-3">{{ $items->links() }}</div>
@endsection
