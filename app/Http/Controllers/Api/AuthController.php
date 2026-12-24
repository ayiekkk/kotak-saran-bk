<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    /**
     * Login admin menggunakan Laravel Session.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'name' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        // Verifikasi kredensial menggunakan guard web.
        if (!Auth::guard('web')->attempt($credentials)) {
            return response()->json([
                'message' => 'Username atau password salah.',
            ], 401);
        }

        // Mencegah session fixation.
        $request->session()->regenerate();

        return response()->json([
            'message' => 'Login berhasil.',
            'user' => Auth::guard('web')->user(),
        ]);
    }

    /**
     * Logout admin.
     */
    public function logout(Request $request)
    {
        Auth::guard('web')->logout();

        // Hapus session lama dan buat token CSRF baru.
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'message' => 'Logout berhasil.',
        ]);
    }

    /**
     * Mengambil informasi admin yang sedang login.
     */
    public function me(Request $request)
    {
        return response()->json([
            'user' => $request->user(),
        ]);
    }
}