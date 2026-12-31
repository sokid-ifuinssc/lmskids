<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProfilPublik;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ProfilPublikController extends Controller
{
    public function edit()
    {
        return view('admin.profil-publik', ['profil' => ProfilPublik::aktif()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'nama' => 'required|string|max:255',
            'jabatan' => 'nullable|string|max:255',
            'instansi' => 'nullable|string|max:255',
            'bio' => 'nullable|string|max:3000',
            'keahlian' => 'nullable|string|max:2000',
            'pendidikan' => 'nullable|string|max:2000',
            'publikasi' => 'nullable|string|max:5000',
            'email' => 'nullable|email:rfc|max:255',
            'whatsapp' => ['nullable', 'regex:/^[0-9+\-\s]{9,20}$/'],
            'website' => 'nullable|url:http,https|max:255',
            'foto_baru' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'tampil' => 'nullable|array',
            'tampil.*' => 'in:' . implode(',', array_keys(ProfilPublik::BAGIAN)),
        ], ['whatsapp.regex' => 'Nomor WhatsApp hanya boleh berisi angka.'], ['foto_baru' => 'Foto']);

        $profil = ProfilPublik::aktif();
        $data['tampil'] = $data['tampil'] ?? [];

        if ($request->hasFile('foto_baru')) {
            $lama = $profil->foto;
            $file = $request->file('foto_baru');
            $nama = Str::random(24) . '.' . $file->guessExtension();
            $file->move(public_path('uploads/profil'), $nama);
            $data['foto'] = 'uploads/profil/' . $nama;
            if ($lama) {
                File::delete(public_path($lama));
            }
        }
        unset($data['foto_baru']);
        $profil->fill($data)->save();

        return back()->with('success', 'Profil publik diperbarui.');
    }
}
