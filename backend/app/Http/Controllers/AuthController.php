<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin(Request $request)
    {
        if ($request->session()->has('usuario_id')) {
            return redirect()->route('dashboard');
        }

        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $usuario = DB::table('usuarios')
            ->whereRaw('lower(email) = lower(?)', [$credentials['email']])
            ->where('activo', true)
            ->first();

        if (! $usuario || ! Hash::check($credentials['password'], $usuario->password_hash)) {
            return back()->withErrors(['email' => 'Credenciales incorrectas']);
        }

        $roles = DB::table('usuario_roles')
            ->where('usuario_id', $usuario->id)
            ->pluck('rol_codigo')
            ->all();

        $sedes = DB::table('usuario_sedes')
            ->where('usuario_id', $usuario->id)
            ->where('activa', true)
            ->pluck('sede_id')
            ->all();

        $request->session()->regenerate();
        $request->session()->put([
            'usuario_id' => $usuario->id,
            'usuario_nombre' => $usuario->nombre,
            'usuario_roles' => $roles,
            'usuario_sedes' => $sedes,
        ]);

        return redirect()->route('dashboard');
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}
