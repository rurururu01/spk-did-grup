@extends('layouts.app')

@section('title', 'Manajemen Pengguna & Hak Akses RBAC')
@section('page_title', 'Manajemen Pengguna & Hak Akses (RBAC 3 Peran)')

@section('content')
<div x-data="{
        openAddUser: false,
        openEditUser: false,
        editUser: { id: null, name: '', email: '', role: 'marketing', jabatan: '' }
     }" class="space-y-6">

    <!-- Ringkasan 3 Peran RBAC (Subbab 2.3 Laporan SPK) -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="flex items-center justify-between">
                <span class="px-2.5 py-0.5 rounded-md bg-[#E5192E]/15 text-[#E5192E] text-[11px] font-bold uppercase">Role 1: direktur</span>
                <span class="font-mono text-xs font-bold text-zinc-400">{{ $users->where('role', 'direktur')->count() }} Akun</span>
            </div>
            <div class="mt-3 font-bold text-sm text-zinc-900 dark:text-white">Pengambil Keputusan & Penilai Pakar</div>
            <p class="mt-1 text-xs text-zinc-400 leading-relaxed">
                Akses penuh (Full Access): Dashboard, CRUD data, mengubah matriks pairwise AHP, simulasi sensitivitas, manajemen pengguna, dan pengesahan laporan.
            </p>
        </div>

        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="flex items-center justify-between">
                <span class="px-2.5 py-0.5 rounded-md bg-blue-500/15 text-blue-500 text-[11px] font-bold uppercase">Role 2: admin</span>
                <span class="font-mono text-xs font-bold text-zinc-400">{{ $users->where('role', 'admin')->count() }} Akun</span>
            </div>
            <div class="mt-3 font-bold text-sm text-zinc-900 dark:text-white">Administrator Sistem</div>
            <p class="mt-1 text-xs text-zinc-400 leading-relaxed">
                CRUD master kriteria, 13 armada, 99 penyewa (+ merge alias), transaksi & impor CSV, melihat AHP (matriks read-only), serta laporan peringkat.
            </p>
        </div>

        <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] p-5">
            <div class="flex items-center justify-between">
                <span class="px-2.5 py-0.5 rounded-md bg-emerald-500/15 text-emerald-500 text-[11px] font-bold uppercase">Role 3: marketing</span>
                <span class="font-mono text-xs font-bold text-zinc-400">{{ $users->where('role', 'marketing')->count() }} Akun</span>
            </div>
            <div class="mt-3 font-bold text-sm text-zinc-900 dark:text-white">Pengguna Operasional (Read-Only)</div>
            <p class="mt-1 text-xs text-zinc-400 leading-relaxed">
                Akses baca (Read-Only) pada Dashboard ringkasan, Insight, hasil peringkat TOPSIS (kuota reward maks. 2 order), dan laporan resmi PDF/Excel.
            </p>
        </div>
    </div>

    <!-- Tabel Daftar Pengguna -->
    <div class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200/80 dark:border-[#222227] overflow-hidden">
        <div class="p-6 border-b border-zinc-200/70 dark:border-[#222227] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-bold text-zinc-900 dark:text-white">Daftar Akun Pengguna Resmi PT DID Grup Indonesia</h2>
                <p class="text-xs text-zinc-400 mt-0.5">Kelola akun dan penetapan hak akses berbasis peran (Role-Based Access Control)</p>
            </div>
            <button type="button" @click="openAddUser = true"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#E5192E] hover:bg-[#c91427] text-white text-xs font-bold transition shadow-sm shadow-[#E5192E]/25">
                <span>+ Tambah Pengguna</span>
            </button>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="border-b border-zinc-200/70 dark:border-[#222227] text-[11px] font-semibold uppercase tracking-wider text-zinc-400">
                        <th class="py-3.5 px-5">Nama Pengguna</th>
                        <th class="py-3.5 px-5">Email (@gmail.com)</th>
                        <th class="py-3.5 px-5">Jabatan</th>
                        <th class="py-3.5 px-5 text-center">Peran RBAC</th>
                        <th class="py-3.5 px-5">Tingkat Akses</th>
                        <th class="py-3.5 px-5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200/60 dark:divide-[#1F1F26] text-sm">
                    @foreach ($users as $u)
                        <tr class="hover:bg-zinc-50 dark:hover:bg-[#1A1A20] transition">
                            <td class="py-3.5 px-5 font-semibold text-zinc-900 dark:text-white">
                                {{ $u->name }}
                                @if ($u->id === auth()->id())
                                    <span class="ml-1.5 px-2 py-0.5 rounded-md bg-zinc-100 dark:bg-[#22222A] text-[10px] font-bold text-zinc-500">Anda</span>
                                @endif
                            </td>
                            <td class="py-3.5 px-5 font-mono text-xs text-zinc-600 dark:text-zinc-300">{{ $u->email }}</td>
                            <td class="py-3.5 px-5 text-xs font-medium text-zinc-700 dark:text-zinc-200">{{ $u->jabatan }}</td>
                            <td class="py-3.5 px-5 text-center">
                                @if ($u->isDirektur())
                                    <span class="px-2.5 py-0.5 rounded-md bg-[#E5192E]/15 text-[#E5192E] border border-[#E5192E]/20 text-xs font-bold uppercase">
                                        Direktur
                                    </span>
                                @elseif ($u->isAdmin())
                                    <span class="px-2.5 py-0.5 rounded-md bg-blue-500/15 text-blue-500 border border-blue-500/20 text-xs font-bold uppercase">
                                        Admin
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-md bg-emerald-500/15 text-emerald-600 dark:text-emerald-400 border border-emerald-500/20 text-xs font-bold uppercase">
                                        Marketing
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-5 text-xs text-zinc-500 dark:text-zinc-400">
                                {{ $u->roleLabel() }} ({{ $u->roleBadge() }})
                            </td>
                            <td class="py-3.5 px-5 text-right whitespace-nowrap">
                                <div class="inline-flex items-center gap-1.5">
                                    <button type="button"
                                            @click="editUser = {
                                                id: {{ $u->id }},
                                                name: '{{ addslashes($u->name) }}',
                                                email: '{{ addslashes($u->email) }}',
                                                role: '{{ $u->role }}',
                                                jabatan: '{{ addslashes($u->jabatan) }}'
                                            }; openEditUser = true"
                                            class="px-2.5 py-1 rounded-lg bg-zinc-100 dark:bg-[#1E1E24] border border-zinc-200 dark:border-[#2C2C35] text-zinc-700 dark:text-zinc-200 text-xs font-medium">
                                        Edit
                                    </button>
                                    @if ($u->id !== auth()->id())
                                        <form method="POST" action="{{ route('users.destroy', $u) }}"
                                              onsubmit="return confirm('Hapus akun {{ addslashes($u->name) }}?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit"
                                                    class="px-2.5 py-1 rounded-lg bg-rose-500/10 text-rose-500 text-xs font-medium">
                                                Hapus
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <!-- Modal Tambah Pengguna -->
    <div x-show="openAddUser" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-xs p-4">
        <div @click.away="openAddUser = false" class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200 dark:border-[#26262E] shadow-2xl max-w-md w-full overflow-hidden">
            <div class="px-6 py-4 border-b border-zinc-200 dark:border-[#222227] flex items-center justify-between">
                <h3 class="font-bold text-sm text-zinc-900 dark:text-white">Tambah Akun Pengguna</h3>
                <button @click="openAddUser = false" class="text-zinc-400 hover:text-white">&times;</button>
            </div>
            <form method="POST" action="{{ route('users.store') }}" class="p-6 space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" required class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-white outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Email (@gmail.com)</label>
                    <input type="email" name="email" required placeholder="nama@gmail.com" class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm font-mono text-zinc-900 dark:text-white outline-none">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Peran (Role)</label>
                        <select name="role" class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3 py-2 text-sm text-zinc-900 dark:text-white outline-none">
                            <option value="direktur">Direktur (Full)</option>
                            <option value="admin">Admin (CRUD)</option>
                            <option value="marketing" selected>Marketing (Read-Only)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Jabatan</label>
                        <input type="text" name="jabatan" required placeholder="Contoh: Marketing" class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-white outline-none">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Password (min. 8 karakter)</label>
                    <input type="password" name="password" required minlength="8" class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-white outline-none">
                </div>
                <div class="pt-3 flex items-center justify-end gap-2 border-t border-zinc-200 dark:border-[#222227]">
                    <button type="button" @click="openAddUser = false" class="px-4 py-2 rounded-xl bg-zinc-100 dark:bg-[#1E1E24] text-xs font-semibold text-zinc-500">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-[#E5192E] text-white text-xs font-bold">Simpan Akun</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Modal Edit Pengguna -->
    <div x-show="openEditUser" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-xs p-4">
        <div @click.away="openEditUser = false" class="bg-white dark:bg-[#141417] rounded-2xl border border-zinc-200 dark:border-[#26262E] shadow-2xl max-w-md w-full overflow-hidden">
            <div class="px-6 py-4 border-b border-zinc-200 dark:border-[#222227] flex items-center justify-between">
                <h3 class="font-bold text-sm text-zinc-900 dark:text-white">Edit Akun Pengguna</h3>
                <button @click="openEditUser = false" class="text-zinc-400 hover:text-white">&times;</button>
            </div>
            <form method="POST" :action="'{{ url('/users') }}/' + editUser.id" class="p-6 space-y-4">
                @csrf
                @method('PUT')
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Nama Lengkap</label>
                    <input type="text" name="name" x-model="editUser.name" required class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-white outline-none">
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Email (@gmail.com)</label>
                    <input type="email" name="email" x-model="editUser.email" required class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm font-mono text-zinc-900 dark:text-white outline-none">
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Peran (Role)</label>
                        <select name="role" x-model="editUser.role" class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3 py-2 text-sm text-zinc-900 dark:text-white outline-none">
                            <option value="direktur">Direktur (Full)</option>
                            <option value="admin">Admin (CRUD)</option>
                            <option value="marketing">Marketing (Read-Only)</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-medium text-zinc-400 mb-1">Jabatan</label>
                        <input type="text" name="jabatan" x-model="editUser.jabatan" required class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-white outline-none">
                    </div>
                </div>
                <div>
                    <label class="block text-xs font-medium text-zinc-400 mb-1">Password Baru (opsional)</label>
                    <input type="password" name="password" minlength="8" placeholder="Biarkan kosong jika tidak diubah" class="w-full rounded-xl bg-zinc-100 dark:bg-[#1A1A1F] border border-zinc-200 dark:border-[#282830] px-3.5 py-2 text-sm text-zinc-900 dark:text-white outline-none">
                </div>
                <div class="pt-3 flex items-center justify-end gap-2 border-t border-zinc-200 dark:border-[#222227]">
                    <button type="button" @click="openEditUser = false" class="px-4 py-2 rounded-xl bg-zinc-100 dark:bg-[#1E1E24] text-xs font-semibold text-zinc-500">Batal</button>
                    <button type="submit" class="px-5 py-2 rounded-xl bg-[#E5192E] text-white text-xs font-bold">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
