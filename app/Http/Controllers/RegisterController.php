<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\User;
use App\Models\Kantin;
use App\Services\SupabaseStorageService;
use Illuminate\Support\Facades\Hash;

class RegisterController extends Controller
{
    public function showForm()
    {
        return view('register');
    }

    public function process(Request $request)
    {
        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'password' => 'required|string|min:6|confirmed',
            'role' => 'required|in:kantin,mahasiswa',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png|max:2048',
        ];

        if ($request->role === 'kantin') {
            $rules['no_telp'] = 'required|string|min:9|max:20';
            $rules['nama_kantin'] = 'required|string|max:255';
            $rules['no_stand'] = 'required|string|max:100';
        }

        $request->validate($rules);

        $photoPath = $request->hasFile('photo')
            ? SupabaseStorageService::uploadFile($request->file('photo'), 'profiles', 'photos')
            : null;

        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'no_telp' => $request->role === 'kantin' ? $request->no_telp : null,
            'no_telp' => $request->role === 'kantin' ? $request->no_telp : null,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'photo' => $photoPath,
        ]);

        // Jika mendaftar sebagai kantin, buat data kantin juga
        if ($request->role === 'kantin') {
            Kantin::create([
                'user_id' => $user->id,
                'nama_kantin' => $request->nama_kantin,
                'no_stand' => $request->no_stand,
                'status_verifikasi' => 'pending',
            ]);
        }

        return redirect('/login')->with('success', 'Registrasi berhasil! Silakan login.');
    }
}
