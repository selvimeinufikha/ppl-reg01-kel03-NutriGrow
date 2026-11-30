<!DOCTYPE html>
@php
    $userName = Auth::check() ? Auth::user()->name : 'Pengguna';
    \Carbon\Carbon::setLocale('id');
@endphp
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Ubah Data Pasangan - NutriGrow</title>
    <link rel="icon" type="image/png" href="{{ asset('images/nutrigrow-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: { sans: ['"Plus Jakarta Sans"', 'sans-serif'] },
                    colors: {
                        brand: { 50:'#fff1f2',100:'#ffe4e6',200:'#fecdd3',300:'#fda4af',400:'#fb7185',500:'#f43f5e',600:'#e11d48',700:'#be123c',800:'#9f1239',900:'#881337' }
                    }
                }
            }
        }
    </script>
    <style>
        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
        input:-webkit-autofill,
        input:-webkit-autofill:hover,
        input:-webkit-autofill:focus,
        textarea:-webkit-autofill,
        textarea:-webkit-autofill:hover,
        textarea:-webkit-autofill:focus {
            -webkit-box-shadow: 0 0 0 1000px #ffffff inset !important;
            box-shadow: 0 0 0 1000px #ffffff inset !important;
            -webkit-text-fill-color: #1e293b !important;
            background-color: #ffffff !important;
            transition: background-color 9999s ease-in-out 0s;
        }
    </style>
</head>
<body class="h-full font-sans antialiased text-slate-800 bg-[#f8fafc] flex overflow-hidden selection:bg-brand-500 selection:text-white">

    <!-- SIDEBAR -->
@include('components.user-sidebar', ['active' => 'pasangan'])


    <!-- MAIN -->
    <div class="flex-1 flex flex-col h-full overflow-hidden">
        <header class="h-16 bg-white/90 backdrop-blur-md border-b border-slate-200/80 px-4 sm:px-8 flex items-center justify-between flex-shrink-0 z-20">
            <div class="flex items-center gap-2.5">
                <button type="button" onclick="toggleSidebar()" class="lg:hidden p-2 rounded-xl text-slate-600 hover:bg-slate-100">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
                <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-pink-50/80 border border-pink-200/80 text-brand-700 text-xs font-bold">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/></svg>
                    <span>Ubah Data Pasangan</span>
                </div>
            </div>
            <a href="#" class="w-9 h-9 rounded-full bg-gradient-to-tr from-brand-600 to-pink-500 text-white font-bold text-xs flex items-center justify-center shadow-xs">
                {{ strtoupper(substr($userName, 0, 1)) }}
            </a>
        </header>

        <main class="flex-1 overflow-y-auto no-scrollbar p-4 sm:p-6 lg:p-8 space-y-6 max-w-3xl w-full mx-auto">
            <!-- Breadcrumb & Title -->
            <div>
                <div class="flex items-center gap-2 text-xs font-semibold text-slate-400 mb-2">
                    <a href="{{ route('pasangan.index') }}" class="hover:text-brand-600 transition">Data Pasangan</a>
                    <span>/</span>
                    <span class="text-brand-600">Form Ubah</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-slate-900 tracking-tight">Ubah Data Pasangan</h1>
                <p class="text-sm text-slate-500 mt-1">Perbarui data pasangan agar informasi selalu sesuai dengan kondisi terbaru.</p>
            </div>

            <!-- Error Banner -->
            @if ($errors->any())
                <div class="rounded-2xl bg-rose-50 border border-rose-200 p-4">
                    <div class="flex items-start gap-3">
                        <svg class="w-5 h-5 text-rose-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        <div class="flex-1">
                            <h4 class="text-sm font-bold text-rose-800">Mohon periksa kembali isian formulir:</h4>
                            <ul class="mt-1 list-disc list-inside text-xs text-rose-700 space-y-1">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Form Card -->
            <div class="rounded-3xl bg-white border border-slate-200/80 shadow-sm p-6 sm:p-8">
                <form action="{{ route('pasangan.update', $pasangan->id) }}" method="POST" class="space-y-6">
                    @csrf
                    @method('PUT')

                    <!-- Nama Pasangan -->
                    <div>
                        <label for="nama" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            Nama Pasangan <span class="text-rose-500">*</span>
                        </label>
                        <input type="text" name="nama" id="nama" value="{{ old('nama', $pasangan->nama) }}" required
                            class="w-full px-4 py-3 rounded-xl border {{ $errors->has('nama') ? 'border-rose-400 bg-rose-50/30' : 'border-slate-200 focus:border-brand-500 focus:ring-brand-500' }} text-sm focus:outline-none focus:ring-2 focus:ring-offset-1 transition">
                        @error('nama')
                            <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Tanggal Lahir -->
                    <div>
                        <label for="tanggal_lahir" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            Tanggal Lahir <span class="text-rose-500">*</span>
                        </label>
                        <input type="date" name="tanggal_lahir" id="tanggal_lahir" value="{{ old('tanggal_lahir', $pasangan->tanggal_lahir ? $pasangan->tanggal_lahir->format('Y-m-d') : '') }}" required
                            class="w-full px-4 py-3 rounded-xl border {{ $errors->has('tanggal_lahir') ? 'border-rose-400 bg-rose-50/30' : 'border-slate-200 focus:border-brand-500 focus:ring-brand-500' }} text-sm focus:outline-none focus:ring-2 focus:ring-offset-1 transition">
                        @error('tanggal_lahir')
                            <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Golongan Darah -->
                    <div>
                        <label for="golongan_darah_trigger" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            Golongan Darah
                        </label>
                        <x-goldar-dropdown id="golongan_darah" name="golongan_darah" :value="old('golongan_darah', $pasangan->golongan_darah ?? '')" placeholder="-- Pilih Golongan Darah (Opsional) --" sizeClass="px-4 py-3" />
                        @error('golongan_darah')
                            <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Pekerjaan -->
                    <div>
                        <label for="pekerjaan" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            Pekerjaan
                        </label>
                        <input type="text" name="pekerjaan" id="pekerjaan" value="{{ old('pekerjaan', $pasangan->pekerjaan) }}"
                            class="w-full px-4 py-3 rounded-xl border {{ $errors->has('pekerjaan') ? 'border-rose-400 bg-rose-50/30' : 'border-slate-200 focus:border-brand-500 focus:ring-brand-500' }} text-sm focus:outline-none focus:ring-2 focus:ring-offset-1 transition">
                        @error('pekerjaan')
                            <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- No. Telepon -->
                    <div>
                        <label for="no_telepon" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            No. Telepon / WhatsApp
                        </label>
                        <input type="text" name="no_telepon" id="no_telepon" value="{{ old('no_telepon', $pasangan->no_telepon) }}"
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-brand-500 focus:ring-brand-500 text-sm focus:outline-none focus:ring-2 focus:ring-offset-1 transition">
                    </div>

                    <!-- NIK -->
                    <div>
                        <label for="nik" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            NIK
                        </label>
                        <input type="text" name="nik" id="nik" maxlength="20" value="{{ old('nik', $pasangan->nik) }}"
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-brand-500 focus:ring-brand-500 text-sm focus:outline-none focus:ring-2 focus:ring-offset-1 transition">
                    </div>

                    <!-- Alamat -->
                    <div>
                        <label for="alamat" class="block text-xs font-bold text-slate-700 uppercase tracking-wider mb-2">
                            Alamat Domisili
                        </label>
                        <textarea name="alamat" id="alamat" rows="2"
                            class="w-full px-4 py-3 rounded-xl border border-slate-200 focus:border-brand-500 focus:ring-brand-500 text-sm focus:outline-none focus:ring-2 focus:ring-offset-1 transition">{{ old('alamat', $pasangan->alamat) }}</textarea>
                    </div>

                    <!-- Actions -->
                    <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
                        <a href="{{ route('pasangan.index') }}"
                            class="px-5 py-2.5 rounded-xl border border-slate-200 text-xs font-bold text-slate-600 hover:bg-slate-50 transition">
                            Batal
                        </a>
                        <button type="submit"
                            class="px-6 py-2.5 rounded-xl bg-gradient-to-r from-brand-600 to-rose-600 hover:from-brand-700 hover:to-rose-700 text-white font-bold text-xs shadow-md shadow-pink-500/20 hover:shadow-lg transition">
                            Simpan Perubahan
                        </button>
                    </div>
                </form>
            </div>
        </main>
    </div>

    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('-translate-x-full');
            document.getElementById('sidebarBackdrop').classList.toggle('hidden');
        }
    </script>
</body>
</html>
