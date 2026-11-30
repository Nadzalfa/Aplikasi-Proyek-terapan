<?php

namespace App\Http\Controllers;

use App\Models\LogAktivitas;

class LogAktivitasController extends Controller
{
    public function index()
    {
        return view('log-aktivitas.index', ['log' => LogAktivitas::with('pengguna')->latest()->paginate(30)]);
    }
}
