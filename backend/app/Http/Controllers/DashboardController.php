<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $query = DB::table('paz_y_salvos as p')
            ->join('colaboradores as c', 'c.id', '=', 'p.colaborador_id')
            ->join('sedes as s', 's.id', '=', 'p.sede_id')
            ->select(
                'p.*',
                'c.nombre_completo',
                'c.numero_documento',
                's.nombre as sede'
            );

        $roles = $request->session()->get('usuario_roles', []);
        $sedes = $request->session()->get('usuario_sedes', []);

        if (! in_array('admin', $roles, true)
            && ! in_array('talento_humano', $roles, true)) {
            $query->whereIn('p.sede_id', $sedes);
        }

        $pendientes = (clone $query)
            ->whereIn('p.estado', ['pendiente_director', 'pendiente_soporte'])
            ->count();
        $aprobados = (clone $query)->where('p.estado', 'aprobado')->count();

        $items = $query->orderByDesc('p.creado_en')->limit(10)->get();

        $notificaciones = DB::table('notificaciones')
            ->where('usuario_id', $request->session()->get('usuario_id'))
            ->whereNull('leida_en')
            ->orderByDesc('creada_en')
            ->limit(10)
            ->get();

        return view('dashboard', compact('pendientes', 'aprobados', 'items', 'notificaciones'));
    }
}
