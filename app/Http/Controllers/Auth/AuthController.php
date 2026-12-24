<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class AuthController extends Controller
{
    public function login()
    {
        // Admin yang sudah login tidak perlu membuka halaman login.
        if (Auth::check()) {
            return redirect()->route('dashboard');
        }

        return Inertia::render('Admin/Auth/Login');
    }

    public function dashboard(Request $request)
    {
        return Inertia::render('Admin/Dashboard/Index', [
            'user' => $request->user(),
        ]);
    }
}