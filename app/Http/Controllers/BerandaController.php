<?php

namespace App\Http\Controllers;

use App\Models\ProfilPublik;

class BerandaController extends Controller
{
    public function __invoke()
    {
        if ($user = auth()->user()) {
            session()->reflash();

            return redirect()->route($user->isAdmin() ? 'admin.dashboard' : 'mhs.dashboard');
        }

        return view('beranda', ['profil' => ProfilPublik::aktif()]);
    }
}
