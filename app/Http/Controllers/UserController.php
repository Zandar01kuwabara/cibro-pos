<?php

namespace App\Http\Controllers;

use App\Models\Pengguna;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_pengguna' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:60', 'alpha_dash', 'unique:PENGGUNA,username'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(['ADMIN', 'KASIR'])],
            'status_akun' => ['nullable', 'boolean'],
        ]);
        Pengguna::create([
            'nama_pengguna' => $data['nama_pengguna'],
            'username' => $data['username'],
            'password_hash' => Hash::make($data['password']),
            'role' => $data['role'],
            'status_akun' => $request->boolean('status_akun'),
        ]);

        return back()->with('success', 'Akun berhasil dibuat.');
    }

    public function update(Request $request, Pengguna $pengguna): RedirectResponse
    {
        $data = $request->validate([
            'nama_pengguna' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:60', 'alpha_dash', Rule::unique('PENGGUNA', 'username')->ignore($pengguna->id_pengguna, 'id_pengguna')],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'role' => ['required', Rule::in(['ADMIN', 'KASIR'])],
            'status_akun' => ['nullable', 'boolean'],
        ]);
        if ($pengguna->is(auth()->user()) && (! $request->boolean('status_akun') || $data['role'] !== 'ADMIN')) {
            return back()->withErrors(['pengguna' => 'Anda tidak dapat menonaktifkan diri sendiri atau menghapus akses admin sendiri.']);
        }

        $pengguna->fill([
            'nama_pengguna' => $data['nama_pengguna'],
            'username' => $data['username'],
            'role' => $data['role'],
            'status_akun' => $request->boolean('status_akun'),
        ]);
        if (filled($data['password'] ?? null)) {
            $pengguna->password_hash = Hash::make($data['password']);
        }
        $pengguna->save();

        return back()->with('success', 'Akun berhasil diperbarui.');
    }
}
