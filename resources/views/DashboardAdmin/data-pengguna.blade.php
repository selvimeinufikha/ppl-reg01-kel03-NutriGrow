<!DOCTYPE html>
@php
    $errors = $errors ?? new \Illuminate\Support\ViewErrorBag();
@endphp
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Data Pengguna - NutriGrow | Portal Admin & Tenaga Kesehatan</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('images/nutrigrow-icon.png') }}">

    <!-- Google Fonts: Plus Jakarta Sans -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    },
                    colors: {
                        medical: {
                            50: '#f0f9ff',
                            100: '#e0f2fe',
                            600: '#0284c7',
                            700: '#0369a1',
                        }
                    }
                }
            }
        }
    </script>
    <style>
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
    </style>
</head>
<body class="min-h-screen bg-[#f8fafc] font-sans antialiased text-slate-800">

    <!-- Mobile Top Bar -->
    <div class="lg:hidden bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between sticky top-0 z-40">
        <div class="flex items-center gap-2">
            <img src="{{ asset('images/nutrigrow-logo.png') }}" alt="NutriGrow" class="h-7 w-auto">
            <span class="text-[10px] font-black uppercase tracking-wider text-[#0284c7] bg-sky-50 px-2 py-0.5 rounded-md">
                PORTAL ADMIN
            </span>
        </div>
        <button type="button" onclick="toggleAdminSidebar()" class="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition cursor-pointer">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>
    </div>

    <!-- Backdrop Mobile -->
    <div id="adminSidebarBackdrop" onclick="toggleAdminSidebar()" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-40 hidden lg:hidden"></div>

    <div class="min-h-screen flex flex-col lg:flex-row">
        <!-- Unified Sidebar -->
        @include('components.admin-sidebar', ['active' => 'data-pengguna'])

        <!-- Main Content Area -->
        <main class="flex-1 min-w-0 flex flex-col justify-between">
            <div class="p-4 sm:p-6 lg:p-8 space-y-6 max-w-7xl w-full mx-auto">

                <!-- Header / Breadcrumb -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="flex items-center gap-2 text-xs font-semibold text-slate-400 mb-1">
                            <span>Portal Admin</span>
                            <span>/</span>
                            <span class="text-sky-600 font-bold">Data Pengguna</span>
                        </div>
                        <h1 class="text-xl sm:text-2xl font-black text-slate-900 tracking-tight">Kelola Data Pengguna & Keluarga</h1>
                        <p class="text-xs text-slate-500 mt-1">Daftar akun keluarga, ibu hamil, dan wali balita yang terhubung dalam sistem pemantauan NutriGrow.</p>
                    </div>

                    <div class="flex items-center gap-2.5">
                        @if(!$isSuperAdmin)
                            <button
                                type="button"
                                onclick="openTambahModal()"
                                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#0284c7] hover:bg-[#0369a1] text-white text-xs font-bold transition shadow-sm hover:shadow cursor-pointer"
                            >
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/>
                                </svg>
                                <span>Tambah Pengguna</span>
                            </button>
                        @endif
                    </div>
                </div>

                <!-- Flash Message Alerts -->
                @if(session('success'))
                    <div class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center justify-between shadow-2xs">
                        <div class="flex items-center gap-2.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span>{{ session('success') }}</span>
                        </div>
                        <button onclick="this.parentElement.remove()" class="text-emerald-500 hover:text-emerald-700 font-bold">&times;</button>
                    </div>
                @endif
                @if($errors->any())
                    <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold flex items-center justify-between shadow-2xs">
                        <div class="flex items-center gap-2.5">
                            <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                            <span>{{ $errors->first() }}</span>
                        </div>
                        <button onclick="this.parentElement.remove()" class="text-rose-500 hover:text-rose-700 font-bold">&times;</button>
                    </div>
                @endif

                <!-- Statistik Ringkas -->
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
                    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-2xs">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Total Pengguna</p>
                        <p class="text-2xl font-black text-slate-900 mt-1">{{ $totalPengguna }}</p>
                        <p class="text-[10px] text-slate-500 mt-0.5">Akun keluarga terdaftar</p>
                    </div>
                    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-2xs">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Ibu Hamil Aktif</p>
                        <p class="text-2xl font-black text-rose-600 mt-1">{{ $totalIbuHamil }}</p>
                        <p class="text-[10px] text-slate-500 mt-0.5">Kehamilan berlangsung</p>
                    </div>
                    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-2xs">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Balita Terdata</p>
                        <p class="text-2xl font-black text-sky-600 mt-1">{{ $totalAnak }}</p>
                        <p class="text-[10px] text-slate-500 mt-0.5">Anak usia 0-59 bulan</p>
                    </div>
                    <div class="bg-white rounded-2xl p-4 border border-slate-200/80 shadow-2xs">
                        <p class="text-[10px] font-black uppercase tracking-wider text-slate-400">Wilayah / Faskes</p>
                        <p class="text-2xl font-black text-emerald-600 mt-1">{{ $totalWilayah }}</p>
                        <p class="text-[10px] text-slate-500 mt-0.5">Cakupan binaan faskes</p>
                    </div>
                </div>

                <!-- Table Card Container -->
                <div class="bg-white rounded-2xl border border-slate-200/80 shadow-2xs overflow-hidden">
                    <!-- Search Header -->
                    <div class="p-4 border-b border-slate-100 flex flex-col sm:flex-row items-center justify-between gap-3">
                        <form method="GET" action="{{ route('admin.pengguna.index') }}" class="w-full sm:w-80">
                            <div class="relative">
                                <svg class="w-4 h-4 text-slate-400 absolute left-3 top-1/2 -translate-y-1/2" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                                </svg>
                                <input
                                    type="text"
                                    name="search"
                                    value="{{ $search }}"
                                    placeholder="Cari nama, email, NIK, alamat..."
                                    class="w-full pl-9 pr-4 py-2 rounded-xl border border-slate-200 text-xs text-slate-800 placeholder-slate-400 focus:outline-hidden focus:border-sky-500 focus:ring-1 focus:ring-sky-500"
                                >
                            </div>
                        </form>
                        <div class="text-xs text-slate-400 font-semibold self-end sm:self-auto">
                            Menampilkan <span class="text-slate-800 font-bold">{{ count($penggunaList) }}</span> pengguna
                        </div>
                    </div>

                    <!-- Table -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-slate-50/70 border-b border-slate-200 text-[11px] font-bold text-slate-500 uppercase tracking-wider">
                                <tr>
                                    <th class="py-3.5 px-4">Nama & Email</th>
                                    <th class="py-3.5 px-4">Kontak / NIK</th>
                                    <th class="py-3.5 px-4">Faskes / Wilayah</th>
                                    <th class="py-3.5 px-4">Status Klinis</th>
                                    <th class="py-3.5 px-4 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-medium">
                                @forelse($penggunaList as $p)
                                    <tr class="hover:bg-slate-50/70 transition">
                                        <!-- Nama & Email -->
                                        <td class="py-3.5 px-4">
                                            <div class="flex items-center gap-3">
                                                <div class="w-8 h-8 rounded-full bg-sky-100 text-sky-700 font-black text-xs flex items-center justify-center shrink-0">
                                                    {{ strtoupper(substr($p->name, 0, 1)) }}
                                                </div>
                                                <div class="min-w-0">
                                                    <p class="font-bold text-slate-900 truncate">{{ $p->name }}</p>
                                                    <p class="text-[11px] text-slate-400 truncate">{{ $p->email }}</p>
                                                </div>
                                            </div>
                                        </td>

                                        <!-- Kontak & NIK -->
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <p class="text-slate-700 font-semibold">{{ $p->phone ?: '-' }}</p>
                                            <p class="text-[10px] text-slate-400">NIK: {{ $p->nik ?: 'Belum diisi' }}</p>
                                        </td>

                                        <!-- Faskes / Wilayah -->
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-sky-50 text-sky-700 text-[11px] font-semibold">
                                                {{ $p->faskes_name ?: 'Puskesmas Gambir' }}
                                            </span>
                                        </td>

                                        <!-- Status Klinis -->
                                        <td class="py-3.5 px-4 whitespace-nowrap">
                                            @if($p->kehamilanAktif)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 border border-rose-200 text-[10.5px] font-bold">
                                                    🤰 Ibu Hamil
                                                </span>
                                            @elseif($p->anaks && $p->anaks->count() > 0)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 text-[10.5px] font-bold">
                                                    👶 {{ $p->anaks->count() }} Balita
                                                </span>
                                            @else
                                                <span class="text-slate-400 text-[11px]">Keluarga Umum</span>
                                            @endif
                                        </td>

                                        <!-- Aksi -->
                                        <td class="py-3.5 px-4 text-center whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                <!-- Detail Button (Always Available) -->
                                                <button
                                                    type="button"
                                                    onclick="lihatDetailPengguna({{ json_encode($p) }})"
                                                    class="p-1.5 rounded-lg text-slate-500 hover:text-sky-600 hover:bg-sky-50 transition cursor-pointer"
                                                    title="Lihat Detail Pengguna"
                                                >
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                                    </svg>
                                                </button>

                                                @if(!$isSuperAdmin)
                                                    <!-- Edit Button (Nakes only) -->
                                                    <button
                                                        type="button"
                                                        onclick="openEditPenggunaModal({{ json_encode($p) }})"
                                                        class="p-1.5 rounded-lg text-slate-500 hover:text-amber-600 hover:bg-amber-50 transition cursor-pointer"
                                                        title="Edit Data Pengguna"
                                                    >
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                                        </svg>
                                                    </button>

                                                    <!-- Delete Button (Nakes only) -->
                                                    <button
                                                        type="button"
                                                        onclick="konfirmasiHapusPengguna('{{ route('admin.pengguna.destroy', $p->id) }}', '{{ addslashes($p->name) }}')"
                                                        class="p-1.5 rounded-lg text-slate-500 hover:text-rose-600 hover:bg-rose-50 transition cursor-pointer"
                                                        title="Hapus Data Pengguna"
                                                    >
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                                            <path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                                        </svg>
                                                    </button>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-12 text-center text-slate-400">
                                            <p class="font-bold text-sm text-slate-600">Belum ada data pengguna keluarga ditemukan.</p>
                                            <p class="text-xs text-slate-400 mt-1">Coba gunakan kata kunci lain dalam pencarian.</p>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

            </div>
        </main>
    </div>

    <!-- MODAL DETAIL PENGGUNA (Read-Only) -->
    <div id="modalDetailPengguna" class="fixed inset-0 z-50 overflow-y-auto hidden items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" onclick="closeDetailPenggunaModal()"></div>
        <div class="relative bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl space-y-4 z-10 animate-scale-up">
            <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                <div class="flex items-center gap-2.5">
                    <div class="w-9 h-9 rounded-xl bg-sky-100 text-[#0284c7] flex items-center justify-center font-bold">
                        👤
                    </div>
                    <div>
                        <h3 class="text-base font-bold text-slate-900" id="detailNamaPengguna">Detail Pengguna</h3>
                        <p class="text-xs text-slate-400" id="detailEmailPengguna"></p>
                    </div>
                </div>
                <button type="button" onclick="closeDetailPenggunaModal()" class="text-slate-400 hover:text-slate-600 font-bold text-lg cursor-pointer">&times;</button>
            </div>

            <div class="space-y-3 text-xs">
                <div class="grid grid-cols-2 gap-3 p-3 rounded-2xl bg-slate-50 border border-slate-100">
                    <div>
                        <span class="text-[10px] text-slate-400 font-semibold block uppercase">Nomor HP / WhatsApp</span>
                        <span id="detailHpPengguna" class="font-bold text-slate-800">-</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 font-semibold block uppercase">NIK KTP</span>
                        <span id="detailNikPengguna" class="font-bold text-slate-800">-</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 font-semibold block uppercase">Tanggal Lahir</span>
                        <span id="detailTglLahirPengguna" class="font-bold text-slate-800">-</span>
                    </div>
                    <div>
                        <span class="text-[10px] text-slate-400 font-semibold block uppercase">Faskes / Posyandu</span>
                        <span id="detailFaskesPengguna" class="font-bold text-slate-800">-</span>
                    </div>
                </div>

                <div>
                    <span class="text-[10px] text-slate-400 font-semibold block uppercase mb-1">Alamat Domisili</span>
                    <p id="detailAlamatPengguna" class="p-3 rounded-xl bg-slate-50 border border-slate-100 text-slate-700 leading-relaxed">-</p>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex justify-end">
                <button type="button" onclick="closeDetailPenggunaModal()" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">
                    Tutup
                </button>
            </div>
        </div>
    </div>

    @if(!$isSuperAdmin)
        <!-- MODAL TAMBAH PENGGUNA (Khusus Tenaga Kesehatan) -->
        <div id="modalTambahPengguna" class="fixed inset-0 z-50 overflow-y-auto hidden items-center justify-center p-4">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" onclick="closeTambahModal()"></div>
            <div class="relative bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl z-10 animate-scale-up space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900">Tambah Akun Pengguna / Keluarga</h3>
                    <button type="button" onclick="closeTambahModal()" class="text-slate-400 hover:text-slate-600 font-bold text-lg cursor-pointer">&times;</button>
                </div>

                <form method="POST" action="{{ route('admin.pengguna.store') }}" class="space-y-3.5 text-xs">
                    @csrf
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nama Lengkap *</label>
                        <input type="text" name="name" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-hidden focus:border-sky-500">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Alamat Email (Login) *</label>
                            <input type="email" name="email" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-hidden focus:border-sky-500">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Kata Sandi Akun *</label>
                            <input type="password" name="password" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-hidden focus:border-sky-500">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">No. WhatsApp / HP</label>
                            <input type="text" name="phone" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-hidden focus:border-sky-500">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Nomor NIK KTP</label>
                            <input type="text" name="nik" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-hidden focus:border-sky-500">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Faskes / Posyandu Binaan</label>
                        <input type="text" name="faskes_name" value="Puskesmas Gambir" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-hidden focus:border-sky-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Alamat Domisili</label>
                        <textarea name="alamat" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 focus:outline-hidden focus:border-sky-500"></textarea>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                        <button type="button" onclick="closeTambahModal()" class="px-4 py-2.5 rounded-xl border border-slate-200 font-bold text-slate-600 hover:bg-slate-50 transition cursor-pointer">Batal</button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0284c7] hover:bg-sky-700 text-white font-bold transition shadow-xs cursor-pointer">Daftarkan Pengguna</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL EDIT PENGGUNA (Khusus Tenaga Kesehatan) -->
        <div id="modalEditPengguna" class="fixed inset-0 z-50 overflow-y-auto hidden items-center justify-center p-4">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" onclick="closeEditModal()"></div>
            <div class="relative bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl z-10 animate-scale-up space-y-4">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3">
                    <h3 class="text-base font-bold text-slate-900">Perbarui Data Pengguna</h3>
                    <button type="button" onclick="closeEditModal()" class="text-slate-400 hover:text-slate-600 font-bold text-lg cursor-pointer">&times;</button>
                </div>

                <form id="formEditPengguna" method="POST" class="space-y-3.5 text-xs">
                    @csrf
                    @method('PUT')
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Nama Lengkap *</label>
                        <input type="text" id="editName" name="name" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-hidden focus:border-sky-500">
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Email *</label>
                            <input type="email" id="editEmail" name="email" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-hidden focus:border-sky-500">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Ganti Password (Opsional)</label>
                            <input type="password" name="password" placeholder="Kosongkan jika tidak diubah" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-hidden focus:border-sky-500">
                        </div>
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">No. WhatsApp / HP</label>
                            <input type="text" id="editPhone" name="phone" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-hidden focus:border-sky-500">
                        </div>
                        <div>
                            <label class="block font-bold text-slate-700 mb-1">Nomor NIK KTP</label>
                            <input type="text" id="editNik" name="nik" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-hidden focus:border-sky-500">
                        </div>
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Faskes / Posyandu Binaan</label>
                        <input type="text" id="editFaskes" name="faskes_name" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-200 focus:outline-hidden focus:border-sky-500">
                    </div>
                    <div>
                        <label class="block font-bold text-slate-700 mb-1">Alamat Domisili</label>
                        <textarea id="editAlamat" name="alamat" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-slate-200 focus:outline-hidden focus:border-sky-500"></textarea>
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2.5">
                        <button type="button" onclick="closeEditModal()" class="px-4 py-2.5 rounded-xl border border-slate-200 font-bold text-slate-600 hover:bg-slate-50 transition cursor-pointer">Batal</button>
                        <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0284c7] hover:bg-sky-700 text-white font-bold transition shadow-xs cursor-pointer">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL KONFIRMASI HAPUS (Khusus Tenaga Kesehatan) -->
        <div id="modalHapusPengguna" class="fixed inset-0 z-50 overflow-y-auto hidden items-center justify-center p-4">
            <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" onclick="closeHapusModal()"></div>
            <div class="relative bg-white rounded-3xl max-w-sm w-full p-6 shadow-2xl z-10 text-center space-y-4">
                <div class="w-12 h-12 rounded-2xl bg-rose-100 text-rose-600 mx-auto flex items-center justify-center text-xl font-bold">
                    ⚠️
                </div>
                <div>
                    <h3 class="text-base font-bold text-slate-900">Hapus Akun Pengguna?</h3>
                    <p class="text-xs text-slate-500 mt-1">Anda yakin ingin menghapus akun <span id="namaHapusPengguna" class="font-bold text-slate-800"></span>? Tindakan ini tidak dapat dibatalkan.</p>
                </div>
                <form id="formHapusPengguna" method="POST">
                    @csrf
                    @method('DELETE')
                    <div class="flex items-center justify-center gap-2.5 mt-4">
                        <button type="button" onclick="closeHapusModal()" class="px-4 py-2 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition cursor-pointer">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition shadow-xs cursor-pointer">Ya, Hapus</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <script>
        function toggleAdminSidebar() {
            const sidebar = document.getElementById('adminSidebar');
            const backdrop = document.getElementById('adminSidebarBackdrop');
            if (sidebar.classList.contains('-translate-x-full')) {
                sidebar.classList.remove('-translate-x-full');
                backdrop.classList.remove('hidden');
            } else {
                sidebar.classList.add('-translate-x-full');
                backdrop.classList.add('hidden');
            }
        }

        function lihatDetailPengguna(p) {
            document.getElementById('detailNamaPengguna').textContent = p.name || 'Pengguna';
            document.getElementById('detailEmailPengguna').textContent = p.email || '-';
            document.getElementById('detailHpPengguna').textContent = p.phone || '-';
            document.getElementById('detailNikPengguna').textContent = p.nik || '-';
            document.getElementById('detailTglLahirPengguna').textContent = p.tanggal_lahir || '-';
            document.getElementById('detailFaskesPengguna').textContent = p.faskes_name || 'Puskesmas Gambir';
            document.getElementById('detailAlamatPengguna').textContent = p.alamat || 'Belum mencantumkan alamat domisili.';

            const modal = document.getElementById('modalDetailPengguna');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeDetailPenggunaModal() {
            const modal = document.getElementById('modalDetailPengguna');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        @if(!$isSuperAdmin)
        function openTambahModal() {
            const modal = document.getElementById('modalTambahPengguna');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeTambahModal() {
            const modal = document.getElementById('modalTambahPengguna');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function openEditPenggunaModal(p) {
            document.getElementById('formEditPengguna').action = "{{ url('/admin/data-pengguna') }}/" + p.id;
            document.getElementById('editName').value = p.name || '';
            document.getElementById('editEmail').value = p.email || '';
            document.getElementById('editPhone').value = p.phone || '';
            document.getElementById('editNik').value = p.nik || '';
            document.getElementById('editFaskes').value = p.faskes_name || '';
            document.getElementById('editAlamat').value = p.alamat || '';

            const modal = document.getElementById('modalEditPengguna');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeEditModal() {
            const modal = document.getElementById('modalEditPengguna');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function konfirmasiHapusPengguna(url, nama) {
            document.getElementById('formHapusPengguna').action = url;
            document.getElementById('namaHapusPengguna').textContent = nama;

            const modal = document.getElementById('modalHapusPengguna');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function closeHapusModal() {
            const modal = document.getElementById('modalHapusPengguna');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }
        @endif
    </script>
</body>
</html>
