<?php

namespace App\Http\Controllers;

use App\Models\ProfilPublik;

class BerandaController extends Controller
{
    public function __invoke()
    {
        return view('beranda', ['profil' => ProfilPublik::aktif()]);
    }
}
