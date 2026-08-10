<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;

class DashboardController extends Controller
{
    /**
     * Dipanggil setelah login berhasil (ganti tujuan redirect di LoginController
     * kamu jadi route('dashboard') supaya lewat sini).
     */
    public function __invoke(): RedirectResponse
    {
        return redirect()->to(auth()->user()->routeSetelahLogin());
    }
}
