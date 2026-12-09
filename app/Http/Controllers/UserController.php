<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Menampilkan daftar pengguna & matriks hak akses RBAC PT DID Grup Indonesia.
     */
    public function index(): View
    {
        $users = User::orderByRaw("CASE role WHEN 'direktur' THEN 1 WHEN 'admin' THEN 2 ELSE 3 END")
            ->orderBy('id')
            ->get();

        return view('users.index', [
            'users' => $users,
        ]);
    }

    /**
     * Menambahkan akun pengguna baru (khusus Direktur — Full Access).
     */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email', ''))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'string',
                'max:255',
                'email:rfc',
                'regex:/^[a-zA-Z0-9._%+-]+@gmail\.com$/i',
                'unique:users,email',
            ],
            'role' => ['required', Rule::in([User::ROLE_DIREKTUR, User::ROLE_ADMIN, User::ROLE_MARKETING])],
            'jabatan' => ['required', 'string', 'max:100'],
            'password' => ['required', 'string', 'min:8', 'max:128'],
        ], [
            'email.regex' => 'Email pengguna wajib menggunakan domain @gmail.com yang valid.',
        ]);

        User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'jabatan' => $validated['jabatan'],
            'password' => Hash::make($validated['password']),
            'email_verified_at' => now(),
        ]);

        return back()->with('success', "Akun pengguna {$validated['name']} ({$validated['jabatan']}) berhasil ditambahkan.");
    }

    /**
     * Memperbarui data, peran RBAC, jabatan, atau password pengguna.
     */
    public function update(Request $request, User $user): RedirectResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email', ''))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => [
                'required',
                'string',
                'max:255',
                'email:rfc',
                'regex:/^[a-zA-Z0-9._%+-]+@gmail\.com$/i',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'role' => ['required', Rule::in([User::ROLE_DIREKTUR, User::ROLE_ADMIN, User::ROLE_MARKETING])],
            'jabatan' => ['required', 'string', 'max:100'],
            'password' => ['nullable', 'string', 'min:8', 'max:128'],
        ], [
            'email.regex' => 'Email pengguna wajib menggunakan domain @gmail.com yang valid.',
        ]);

        // Cegah Direktur menurunkan peran dirinya sendiri hingga kehilangan akses penuh
        if ($user->id === $request->user()->id && $validated['role'] !== User::ROLE_DIREKTUR) {
            return back()->withErrors(['role' => 'Anda tidak dapat menurunkan peran akun Direktur yang sedang Anda gunakan.']);
        }

        $payload = [
            'name' => $validated['name'],
            'email' => $validated['email'],
            'role' => $validated['role'],
            'jabatan' => $validated['jabatan'],
        ];

        if (! empty($validated['password'])) {
            $payload['password'] = Hash::make($validated['password']);
        }

        $user->update($payload);

        return back()->with('success', "Data pengguna {$user->name} berhasil diperbarui.");
    }

    /**
     * Menghapus akun pengguna (tidak diperbolehkan menghapus akun sendiri).
     */
    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Anda tidak dapat menghapus akun yang sedang aktif digunakan.']);
        }

        $nama = $user->name;
        $user->delete();

        return back()->with('success', "Akun pengguna {$nama} berhasil dihapus.");
    }
}
