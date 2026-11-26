<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class PazYSalvoController extends Controller
{
    private function hasRole(Request $request, array $roles): bool
    {
        return count(array_intersect(
            $request->session()->get('usuario_roles', []),
            $roles
        )) > 0;
    }

    public function index(Request $request)
    {
        $query = DB::table('paz_y_salvos as p')
            ->join('colaboradores as c', 'c.id', '=', 'p.colaborador_id')
            ->join('sedes as s', 's.id', '=', 'p.sede_id')
            ->select('p.*', 'c.nombre_completo', 'c.numero_documento', 's.nombre as sede');

        $roles = $request->session()->get('usuario_roles', []);
        if (! in_array('admin', $roles, true)
            && ! in_array('talento_humano', $roles, true)
            && ! in_array('soporte', $roles, true)) {
            $query->whereIn('p.sede_id', $request->session()->get('usuario_sedes', []));
        }

        if ($request->filled('estado')) {
            $query->where('p.estado', $request->string('estado'));
        }

        if ($request->filled('q')) {
            $term = '%' . str_replace(['%', '_'], ['\\%', '\\_'], $request->string('q')) . '%';
            $query->where(function ($builder) use ($term) {
                $builder->whereRaw('lower(c.nombre_completo) like lower(?)', [$term])
                    ->orWhereRaw('lower(c.numero_documento) like lower(?)', [$term]);
            });
        }

        $items = $query->orderByDesc('p.creado_en')->paginate(20)->withQueryString();

        return view('paz.index', compact('items'));
    }

    public function create(Request $request)
    {
        abort_unless(
            $this->hasRole($request, ['admin', 'talento_humano']),
            403
        );

        $sedes = DB::table('sedes')->where('activa', true)->orderBy('nombre')->get();
        $colaboradores = DB::table('colaboradores')->where('activo', true)
            ->orderBy('nombre_completo')->get();
        $directores = DB::table('usuarios as u')
            ->join('usuario_roles as ur', 'ur.usuario_id', '=', 'u.id')
            ->where('ur.rol_codigo', 'director_sede')
            ->where('u.activo', true)
            ->select('u.*')
            ->distinct()
            ->orderBy('u.nombre')
            ->get();

        return view('paz.create', compact('sedes', 'colaboradores', 'directores'));
    }

    public function store(Request $request)
    {
        abort_unless(
            $this->hasRole($request, ['admin', 'talento_humano']),
            403
        );

        $data = $request->validate([
            'colaborador_id' => ['required', 'integer', 'exists:colaboradores,id'],
            'sede_id' => ['required', 'integer', 'exists:sedes,id'],
            'director_id' => ['required', 'integer', 'exists:usuarios,id'],
        ]);

        $directorTieneSede = DB::table('usuario_sedes')
            ->where('usuario_id', $data['director_id'])
            ->where('sede_id', $data['sede_id'])
            ->where('activa', true)
            ->exists();

        abort_unless($directorTieneSede, 422, 'El director no esta asignado a esa sede');

        $id = DB::table('paz_y_salvos')->insertGetId([
            'colaborador_id' => $data['colaborador_id'],
            'sede_id' => $data['sede_id'],
            'solicitado_por_id' => $request->session()->get('usuario_id'),
            'director_id' => $data['director_id'],
            'estado' => 'pendiente_director',
            'creado_en' => now(),
            'actualizado_en' => now(),
        ], 'id');

        DB::table('notificaciones')->insert([
            'usuario_id' => $data['director_id'],
            'paz_y_salvo_id' => $id,
            'tipo' => 'solicitud_paz_y_salvo',
            'mensaje' => 'Talento Humano te envio una solicitud de paz y salvo.',
            'creada_en' => now(),
        ]);

        DB::table('auditoria')->insert([
            'actor_id' => $request->session()->get('usuario_id'),
            'paz_y_salvo_id' => $id,
            'accion' => 'SOLICITUD_CREADA',
            'detalle' => json_encode([
                'director_id' => $data['director_id'],
                'sede_id' => $data['sede_id'],
            ]),
            'creado_en' => now(),
        ]);

        return redirect()->route('paz.show', $id)
            ->with('success', 'Solicitud enviada al director');
    }

    public function show(Request $request, int $id)
    {
        $item = DB::table('paz_y_salvos as p')
            ->join('colaboradores as c', 'c.id', '=', 'p.colaborador_id')
            ->join('sedes as s', 's.id', '=', 'p.sede_id')
            ->select('p.*', 'c.nombre_completo', 'c.numero_documento', 'c.cargo',
                's.nombre as sede', 's.codigo as sede_codigo')
            ->where('p.id', $id)
            ->first();

        abort_if(! $item, 404);

        $roles = $request->session()->get('usuario_roles', []);
        $sedes = $request->session()->get('usuario_sedes', []);
        abort_if(
            ! in_array('admin', $roles, true)
            && ! in_array('talento_humano', $roles, true)
            && ! in_array('soporte', $roles, true)
            && ! in_array($item->sede_id, $sedes, true),
            403
        );

        $evidencias = DB::table('evidencias_fotograficas')
            ->where('paz_y_salvo_id', $id)
            ->orderBy('id')
            ->get();

        return view('paz.show', compact('item', 'evidencias'));
    }

    public function submit(Request $request, int $id)
    {
        abort_unless($this->hasRole($request, ['admin', 'director_sede']), 403);

        $data = $request->validate([
            'marca' => ['required', 'string', 'max:100'],
            'modelo' => ['nullable', 'string', 'max:120'],
            'serial' => ['required', 'string', 'max:150'],
            'descripcion_equipo' => ['required', 'string', 'max:5000'],
            'estado_fisico' => ['required', 'string', 'max:5000'],
            'firma' => ['required', 'image', 'mimes:png,jpeg,webp', 'max:5120'],
            'evidencias' => ['required', 'array', 'min:1', 'max:10'],
            'evidencias.*' => ['image', 'mimes:jpeg,png,webp', 'max:20480'],
        ]);

        $item = DB::table('paz_y_salvos')->where('id', $id)->first();
        abort_if(! $item, 404);
        abort_unless($item->estado === 'pendiente_director', 422,
            'La solicitud ya no esta pendiente');

        $roles = $request->session()->get('usuario_roles', []);
        if (! in_array('admin', $roles, true)
            && $item->director_id !== $request->session()->get('usuario_id')) {
            abort(403);
        }

        $signature = $request->file('firma');
        $apiUrl = rtrim(config('services.evidence.url'), '/');
        $signatureResponse = Http::withToken(config('services.evidence.token'))
            ->attach('file', fopen($signature->getRealPath(), 'r'), $signature->getClientOriginalName())
            ->post($apiUrl . '/signature/' . $id);

        if (! $signatureResponse->successful()) {
            abort(502, 'No fue posible procesar la firma');
        }

        $signatureKey = $signatureResponse->json('storage_key');
        $signatureHash = $signatureResponse->json('sha256');

        DB::table('paz_y_salvos')->where('id', $id)->update([
            'marca' => $data['marca'],
            'modelo' => $data['modelo'] ?? null,
            'serial' => $data['serial'],
            'descripcion_equipo' => $data['descripcion_equipo'],
            'estado_fisico' => $data['estado_fisico'],
            'firma_storage_key' => $signatureKey,
            'firma_sha256' => $signatureHash,
            'firmado_en' => now(),
        ]);

        foreach ($request->file('evidencias') as $file) {
            $response = Http::withToken(config('services.evidence.token'))
                ->attach('file', fopen($file->getRealPath(), 'r'), $file->getClientOriginalName())
                ->post($apiUrl . '/evidence/' . $id . '?uploaded_by='
                    . $request->session()->get('usuario_id'));

            if (! $response->successful()) {
                abort(502, 'No fue posible procesar una evidencia');
            }
        }

        $sede = DB::table('sedes')->where('id', $item->sede_id)->first();
        $estado = $sede->codigo === 'BOG'
            ? 'pendiente_soporte'
            : 'aprobado';

        DB::table('paz_y_salvos')->where('id', $id)->update([
            'estado' => $estado,
            'director_enviado_en' => now(),
            'resuelto_por_id' => $estado === 'aprobado'
                ? $request->session()->get('usuario_id')
                : null,
            'resuelto_en' => $estado === 'aprobado' ? now() : null,
            'actualizado_en' => now(),
        ]);

        $destinatarios = $estado === 'pendiente_soporte'
            ? DB::table('usuario_roles')
                ->where('rol_codigo', 'soporte')
                ->pluck('usuario_id')
            : DB::table('usuario_roles')
                ->whereIn('rol_codigo', ['talento_humano', 'admin'])
                ->pluck('usuario_id');

        foreach ($destinatarios as $usuarioId) {
            DB::table('notificaciones')->insert([
                'usuario_id' => $usuarioId,
                'paz_y_salvo_id' => $id,
                'tipo' => $estado === 'pendiente_soporte'
                    ? 'requiere_aprobacion_soporte'
                    : 'paz_y_salvo_aprobado',
                'mensaje' => $estado === 'pendiente_soporte'
                    ? 'Hay un paz y salvo de Bogota pendiente de soporte.'
                    : 'Un director aprobo una solicitud de paz y salvo.',
                'creada_en' => now(),
            ]);
        }

        DB::table('auditoria')->insert([
            'actor_id' => $request->session()->get('usuario_id'),
            'paz_y_salvo_id' => $id,
            'accion' => 'DIRECCION_ENVIO',
            'detalle' => json_encode(['estado' => $estado]),
            'creado_en' => now(),
        ]);

        return redirect()->route('paz.show', $id)
            ->with('success', $estado === 'pendiente_soporte'
                ? 'Enviado a aprobacion de soporte'
                : 'Paz y salvo aprobado');
    }

    public function resolve(Request $request, int $id)
    {
        abort_unless($this->hasRole($request, ['admin', 'soporte']), 403);

        $data = $request->validate([
            'decision' => ['required', 'in:aprobado,rechazado'],
            'motivo_rechazo' => ['nullable', 'required_if:decision,rechazado', 'max:2000'],
        ]);

        $item = DB::table('paz_y_salvos as p')
            ->join('sedes as s', 's.id', '=', 'p.sede_id')
            ->select('p.*', 's.codigo as sede_codigo')
            ->where('p.id', $id)
            ->first();

        abort_if(! $item, 404);
        abort_unless(
            $item->estado === 'pendiente_soporte'
            && $item->sede_codigo === 'BOG',
            422
        );

        DB::table('paz_y_salvos')->where('id', $id)->update([
            'estado' => $data['decision'],
            'motivo_rechazo' => $data['decision'] === 'rechazado'
                ? $data['motivo_rechazo']
                : null,
            'resuelto_por_id' => $request->session()->get('usuario_id'),
            'resuelto_en' => now(),
            'actualizado_en' => now(),
        ]);

        DB::table('auditoria')->insert([
            'actor_id' => $request->session()->get('usuario_id'),
            'paz_y_salvo_id' => $id,
            'accion' => $data['decision'] === 'aprobado'
                ? 'SOPORTE_APROBO'
                : 'SOPORTE_RECHAZO',
            'detalle' => json_encode([
                'motivo' => $data['motivo_rechazo'] ?? null,
            ]),
            'creado_en' => now(),
        ]);

        if ($data['decision'] === 'aprobado') {
            $response = Http::withToken(config('services.evidence.token'))
                ->post(rtrim(config('services.evidence.url'), '/')
                    . '/pdf/' . $id);

            if (! $response->successful()) {
                report(new \RuntimeException(
                    'No fue posible generar el PDF del paz y salvo ' . $id
                ));
            }
        }

        return back()->with('success', 'Resolucion registrada');
    }
}
