<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Riwayat Tumbuh Kembang {{ $anak->nama }} - NutriGrow | Portal Tenaga Kesehatan</title>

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
                    keyframes: {
                        'scale-up': { '0%': { transform: 'scale(0.95)', opacity: '0' }, '100%': { transform: 'scale(1)', opacity: '1' } },
                        'cute-trash': { '0%': { transform: 'rotate(0deg) scale(0.8)' }, '25%': { transform: 'rotate(-14deg) scale(1.1)' }, '50%': { transform: 'rotate(12deg) scale(1.05)' }, '100%': { transform: 'rotate(0deg) scale(1)' } }
                    },
                    animation: { 'scale-up': 'scale-up 0.25s ease-out', 'cute-trash': 'cute-trash 0.65s cubic-bezier(0.34, 1.56, 0.64, 1) both' }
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

    <!-- Mobile Top Navigation Bar -->
    <div class="lg:hidden bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between sticky top-0 z-40">
        <div class="flex items-center gap-2">
            <img src="{{ asset('images/nutrigrow-logo.png') }}" alt="NutriGrow" class="h-7 w-auto">
            <span class="text-[10px] font-black uppercase tracking-wider text-[#0284c7] bg-sky-50 px-2 py-0.5 rounded-md">PORTAL ADMIN</span>
        </div>
        <button type="button" onclick="toggleAdminSidebar()" class="p-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 transition cursor-pointer" aria-label="Buka Menu">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/></svg>
        </button>
    </div>

    <div id="adminSidebarBackdrop" onclick="toggleAdminSidebar()" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-40 hidden lg:hidden"></div>

    <div class="min-h-screen flex flex-col lg:flex-row">
        @include('components.admin-sidebar', ['active' => 'tumbuh-kembang'])

        <main class="flex-1 flex flex-col min-w-0 overflow-y-auto">
            <!-- Top Header Bar -->
            <header class="bg-white border-b border-slate-200/90 h-16 px-4 sm:px-6 lg:px-8 flex items-center justify-between sticky top-0 z-30 shadow-xs">
                <div class="flex items-center gap-2 text-xs text-slate-500 font-medium truncate">
                    <span class="hover:text-slate-800 transition hidden sm:inline">Portal Tenaga Kesehatan</span>
                    <span class="text-slate-300 hidden sm:inline">/</span>
                    <a href="{{ route('admin.pengukuran.index') }}" class="hover:text-[#0284c7] transition">Data Tumbuh Kembang Anak</a>
                    <span class="text-slate-300">/</span>
                    <span class="text-slate-900 font-bold truncate">Riwayat {{ $anak->nama }}</span>
                </div>

                <div class="flex items-center gap-3">
                    <div class="hidden sm:flex items-center gap-2 text-xs text-slate-500 bg-slate-50 px-3 py-1.5 rounded-full border border-slate-200">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span>{{ $tanggalHariIni }}</span>
                    </div>
                    <div class="flex items-center gap-2 pl-1">
                        <div class="w-8 h-8 rounded-full bg-[#0369a1] text-white flex items-center justify-center font-bold text-xs shadow-xs">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        </div>
                        <div class="hidden md:block text-left">
                            <div class="text-xs font-bold text-slate-800 leading-tight">{{ $adminName }}</div>
                            <div class="text-[10px] text-slate-500">{{ $adminRole }}</div>
                        </div>
                    </div>
                </div>
            </header>

            <div class="p-4 sm:p-6 lg:p-8 space-y-6 max-w-7xl w-full mx-auto">
                @php
                    $successMsg = session('success') ?? session('deleted') ?? session('success_message') ?? '';
                    $isHapus = session('action') === 'delete' || session('deleted') || ($successMsg && str_contains(strtolower($successMsg), 'hapus'));
                    $isMale = strtolower($anak->jenis_kelamin ?? '') === 'laki-laki' || ($anak->jenis_kelamin ?? '') === 'L';
                    $namaIbu = $ibu ? $ibu->name : 'Ibu / Wali';
                    $cleanName = preg_replace('/^(An\.\s*)/i', '', $anak->nama);
                    $words = explode(' ', trim($cleanName));
                    $initials = count($words) >= 2 ? strtoupper(substr($words[0], 0, 1) . substr($words[1], 0, 1)) : strtoupper(substr($cleanName, 0, 2));
                @endphp

                @if($successMsg)
                <div id="alertSuccessBanner" class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center justify-between shadow-xs animate-scale-up">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <div>
                            <p class="font-bold text-emerald-950 text-xs">{{ $isHapus ? 'Berhasil Dihapus!' : 'Berhasil Disimpan!' }}</p>
                            <p class="text-[11.5px] text-emerald-700 mt-0.5">{{ $successMsg }}</p>
                        </div>
                    </div>
                    <button type="button" onclick="dismissAlertBanner()" class="text-emerald-500 hover:text-emerald-700 p-1.5 rounded-lg hover:bg-emerald-100/50 transition cursor-pointer">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>
                @endif

                @if(!empty($errors) && $errors->any())
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold shadow-xs">
                    <p class="font-bold mb-1">Terdapat kesalahan:</p>
                    <ul class="list-disc list-inside space-y-0.5 text-rose-700">
                        @foreach($errors->all() as $err)
                            <li>{{ $err }}</li>
                        @endforeach
                    </ul>
                </div>
                @endif

                <!-- Bar Kembali & Tambah Pengukuran -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <a href="{{ route('admin.pengukuran.index') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-2xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-2xs hover:shadow transition group self-start">
                        <svg class="w-4 h-4 text-slate-400 group-hover:text-[#0284c7] transition-colors" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        <span class="group-hover:text-[#0284c7] transition-colors">Kembali ke Data Tumbuh Kembang Anak</span>
                    </a>

                    @if(!$isSuperAdmin)
                    <button type="button" onclick="openTambahModal()" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#0284c7] hover:bg-[#0369a1] text-white text-xs font-bold shadow-sm transition cursor-pointer self-start sm:self-auto">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v8m-4-4h8"/></svg>
                        <span>Tambah Pengukuran</span>
                    </button>
                    @endif
                </div>

                <!-- Card Identitas Anak -->
                <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-5 sm:p-6">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="flex items-start gap-4">
                            <div class="w-12 h-12 rounded-2xl {{ $isMale ? 'bg-sky-100 text-sky-700' : 'bg-pink-100 text-pink-700' }} font-black text-sm flex items-center justify-center shrink-0">
                                {{ $initials }}
                            </div>
                            <div class="space-y-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h1 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight">{{ $anak->nama }}</h1>
                                    @if($isMale)
                                        <span class="px-2 py-0.5 rounded bg-sky-50 text-sky-600 border border-sky-200 text-[10.5px] font-black">Laki-Laki</span>
                                    @else
                                        <span class="px-2 py-0.5 rounded bg-pink-50 text-pink-600 border border-pink-200 text-[10.5px] font-black">Perempuan</span>
                                    @endif
                                </div>
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                                    <span>NIK: <strong class="text-slate-700">{{ $anak->nik ?? '-' }}</strong></span>
                                    <span>•</span>
                                    <span>Ibu / Wali: <strong class="text-slate-700">{{ $namaIbu }}</strong></span>
                                    <span>•</span>
                                    <span>Tgl Lahir: <strong class="text-slate-700">{{ $anak->tanggal_lahir ? $anak->tanggal_lahir->translatedFormat('d M Y') : '-' }}</strong></span>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5 md:justify-end">
                            <div class="px-3.5 py-2 rounded-2xl bg-slate-50 border border-slate-200 text-xs">
                                <span class="text-[10px] font-bold uppercase text-slate-400 block">Total Pengukuran</span>
                                <span class="font-black text-slate-900">{{ $visits->count() }} Kali Ukur</span>
                            </div>
                            @if($posyanduList->count() > 0)
                            <div class="px-3.5 py-2 rounded-2xl bg-slate-50 border border-slate-200 text-xs max-w-xs">
                                <span class="text-[10px] font-bold uppercase text-slate-400 block">Riwayat Posyandu</span>
                                <span class="font-bold text-sky-700 truncate block">{{ $posyanduList->implode(', ') }}</span>
                            </div>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Tabel Riwayat Pengukuran Anak -->
                <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs overflow-hidden">
                    <div class="px-5 sm:px-6 py-4 border-b border-slate-100">
                        <h2 class="text-sm sm:text-base font-black text-slate-900">Riwayat Pengukuran Tumbuh Kembang</h2>
                        <p class="text-xs text-slate-500 mt-0.5">Menampilkan seluruh rekaman penimbangan dan pengukuran antropometri anak dari terbaru hingga terlama.</p>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="border-b border-slate-200/80 bg-slate-50/70 text-[10.5px] uppercase font-black text-slate-500 tracking-wider">
                                    <th class="py-3.5 px-5">TGL &amp; POSYANDU</th>
                                    <th class="py-3.5 px-3">USIA</th>
                                    <th class="py-3.5 px-3">BB</th>
                                    <th class="py-3.5 px-3">TB / PB</th>
                                    <th class="py-3.5 px-3">LK</th>
                                    <th class="py-3.5 px-3">LILA</th>
                                    <th class="py-3.5 px-3">STATUS GIZI</th>
                                    <th class="py-3.5 px-5 text-center">AKSI</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 font-medium text-slate-700">
                                @forelse($visitsPayload as $visit)
                                @php
                                    $vStatusType = $visit['status_type'] ?? 'normal';
                                    $vBadgeClass = $vStatusType === 'danger'
                                        ? 'bg-rose-50 text-rose-700 border-rose-200'
                                        : ($vStatusType === 'warning' ? 'bg-amber-50 text-amber-700 border-amber-200' : 'bg-emerald-50 text-emerald-700 border-emerald-200');
                                    $vCanModify = !empty($visit['can_modify']);
                                @endphp
                                <tr class="hover:bg-sky-50/40 transition">
                                    <td class="py-4 px-5 whitespace-nowrap">
                                        <div class="font-bold text-slate-900">{{ $visit['tanggal_pemeriksaan_formatted'] ?? $visit['tanggal_pemeriksaan'] }}</div>
                                        <div class="text-[11px] font-semibold text-sky-700 mt-0.5">{{ $visit['faskes_pemeriksa'] ?? '-' }}</div>
                                        <div class="text-[10.5px] text-slate-400">Pemeriksa: {{ $visit['nama_nakes'] ?? '-' }}</div>
                                    </td>
                                    <td class="py-4 px-3 whitespace-nowrap font-semibold text-slate-700">{{ $visit['usia_bulan'] ?? 0 }} bln</td>
                                    <td class="py-4 px-3 whitespace-nowrap font-bold text-slate-900">{{ number_format((float)($visit['berat_badan'] ?? 0), 1) }} kg</td>
                                    <td class="py-4 px-3 whitespace-nowrap font-bold text-slate-900">{{ number_format((float)($visit['tinggi_badan'] ?? 0), 1) }} cm</td>
                                    <td class="py-4 px-3 whitespace-nowrap font-semibold text-slate-700">{{ !empty($visit['lingkar_kepala']) ? number_format((float)$visit['lingkar_kepala'], 1) . ' cm' : '-' }}</td>
                                    <td class="py-4 px-3 whitespace-nowrap font-semibold text-slate-700">{{ !empty($visit['lingkar_lengan_atas']) ? number_format((float)$visit['lingkar_lengan_atas'], 1) . ' cm' : '-' }}</td>
                                    <td class="py-4 px-3 whitespace-nowrap">
                                        <span class="px-2.5 py-1 rounded-full text-[10.5px] font-bold border {{ $vBadgeClass }}">
                                            {{ $visit['status_pertumbuhan'] ?? '-' }}
                                        </span>
                                    </td>
                                    <td class="py-4 px-5 text-center whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button" onclick='bukaModalDetail(@json($visit))' class="w-8 h-8 rounded-xl bg-sky-50 text-[#0284c7] border border-sky-200 hover:bg-[#0284c7] hover:text-white transition flex items-center justify-center cursor-pointer" title="Lihat Detail Pengukuran">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            </button>
                                            @if(!$isSuperAdmin && $vCanModify)
                                                <button type="button" onclick='bukaModalEdit(@json($visit))' class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 border border-amber-200 hover:bg-amber-500 hover:text-white transition flex items-center justify-center cursor-pointer" title="Edit Data Pengukuran">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                </button>
                                                <button type="button" onclick="konfirmasiHapus('{{ $visit['delete_url'] }}', '{{ addslashes($visit['nama_anak'] ?? $anak->nama) }}')" class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 border border-rose-200 hover:bg-rose-600 hover:text-white transition flex items-center justify-center cursor-pointer" title="Hapus Data Pengukuran">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="py-12 px-6 text-center text-slate-400">
                                        <p class="font-bold text-slate-700 text-sm">Belum ada rekaman pengukuran untuk anak ini.</p>
                                        @if(!$isSuperAdmin)
                                        <button type="button" onclick="openTambahModal()" class="mt-3 inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#0284c7] hover:bg-[#0369a1] text-white text-xs font-bold transition cursor-pointer">
                                            <span>+ Tambah Pengukuran</span>
                                        </button>
                                        @endif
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

    <!-- MODAL TAMBAH PENGUKURAN (Pre-selected untuk anak ini) -->
    @if(!$isSuperAdmin)
    <div id="modalTambahPengukuran" class="fixed inset-0 z-50 overflow-y-auto hidden items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" onclick="closeTambahModal()"></div>
        <div class="relative bg-white rounded-3xl max-w-2xl w-full shadow-2xl border border-slate-100 p-6 sm:p-7 z-10 animate-scale-up max-h-[90vh] overflow-y-auto no-scrollbar">
            <div class="flex items-start justify-between pb-4 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-black text-slate-900">Tambah Pengukuran Tumbuh Kembang</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Catat pengukuran baru untuk <strong class="text-slate-700">{{ $anak->nama }}</strong></p>
                </div>
                <button type="button" onclick="closeTambahModal()" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form action="{{ route('admin.pengukuran.store') }}" method="POST" class="space-y-4 pt-4">
                @csrf
                <input type="hidden" name="anak_id" value="{{ $anak->id }}">

                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-between text-xs">
                    <div>
                        <p class="font-extrabold text-slate-900">{{ $anak->nama }}</p>
                        <p class="text-[11px] text-slate-500">Ibu: {{ $namaIbu }} • NIK: {{ $anak->nik ?? '-' }}</p>
                    </div>
                    <span class="text-xs font-bold text-[#0284c7]">{{ $anak->jenis_kelamin }}</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Pengukuran *</label>
                        <input type="date" name="tanggal_pemeriksaan" value="{{ date('Y-m-d') }}" max="{{ date('Y-m-d') }}" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Berat Badan (kg) *</label>
                        <input type="number" step="0.05" min="1.5" max="40.0" name="berat_badan" required placeholder="Contoh: 11.2" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tinggi/Panjang Badan (cm) *</label>
                        <input type="number" step="0.1" min="30.0" max="150.0" name="tinggi_badan" required placeholder="Contoh: 82.5" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Lingkar Kepala (cm)</label>
                        <input type="number" step="0.1" min="20.0" max="65.0" name="lingkar_kepala" placeholder="Contoh: 47.0" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-900">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Lingkar Lengan Atas (cm)</label>
                        <input type="number" step="0.1" min="7.0" max="30.0" name="lingkar_lengan_atas" placeholder="Contoh: 15.5" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-900">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Klinis &amp; Rekomendasi</label>
                        <textarea name="catatan_klinis" rows="2" placeholder="Kenaikan BB sesuai KBM..." class="w-full px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-xs font-medium text-slate-800"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Kontrol Berikutnya</label>
                        <input type="date" name="tgl_kontrol_berikutnya" min="{{ date('Y-m-d') }}" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jam Kontrol (WIB)</label>
                        <input type="time" name="waktu_kontrol_berikutnya" value="08:00" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Layanan Berikutnya</label>
                        <select name="jenis_layanan_berikutnya" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-800">
                            <option value="Penimbangan &amp; Imunisasi">Penimbangan &amp; Imunisasi</option>
                            <option value="Penimbangan Posyandu">Penimbangan Posyandu</option>
                            <option value="Imunisasi">Imunisasi</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Rencana Vaksin / Imunisasi</label>
                        <input type="text" name="rencana_imunisasi" placeholder="Contoh: Campak / MR" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-800">
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button" onclick="closeTambahModal()" class="px-4 py-2.5 rounded-xl border border-slate-300 text-slate-700 text-xs font-bold hover:bg-slate-50 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0284c7] hover:bg-[#0369a1] text-white text-xs font-bold shadow-sm cursor-pointer">Simpan Hasil Pengukuran</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    <!-- MODAL EDIT PENGUKURAN -->
    @if(!$isSuperAdmin)
    <div id="modalEditPengukuran" class="fixed inset-0 z-50 overflow-y-auto hidden items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" onclick="closeEditModal()"></div>
        <div class="relative bg-white rounded-3xl max-w-2xl w-full shadow-2xl border border-slate-100 p-6 sm:p-7 z-10 animate-scale-up max-h-[90vh] overflow-y-auto no-scrollbar">
            <div class="flex items-start justify-between pb-4 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-black text-slate-900">Edit Hasil Pengukuran Balita</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Ubah rekaman antropometri {{ $anak->nama }}.</p>
                </div>
                <button type="button" onclick="closeEditModal()" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <form id="formEditPengukuran" method="POST" class="space-y-5 pt-4">
                @csrf
                @method('PUT')
                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 flex items-center justify-between text-xs">
                    <div>
                        <p class="font-extrabold text-slate-900" id="editNamaAnak">-</p>
                        <p class="text-[11px] text-slate-500">Ibu: <span id="editNamaIbu">-</span> • NIK: <span id="editNik">-</span></p>
                    </div>
                    <div class="text-right">
                        <span class="text-[10px] uppercase font-bold text-slate-400 block">Usia Ukur</span>
                        <span class="text-xs font-black text-sky-700" id="editUsiaFormatted">-</span>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Pengukuran *</label>
                        <input type="date" name="tanggal_pemeriksaan" id="editTglPeriksa" required max="{{ date('Y-m-d') }}" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Berat Badan (kg) *</label>
                        <input type="number" step="0.05" min="1.5" max="40.0" name="berat_badan" id="editBb" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tinggi Badan (cm) *</label>
                        <input type="number" step="0.1" min="30.0" max="150.0" name="tinggi_badan" id="editTb" required class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-900">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Lingkar Kepala (cm)</label>
                        <input type="number" step="0.1" min="20.0" max="65.0" name="lingkar_kepala" id="editLk" class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-900">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block text-xs font-bold text-slate-700 mb-1">Catatan Klinis &amp; Rekomendasi</label>
                        <textarea name="catatan_klinis" id="editCatatan" rows="2" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-xs font-medium text-slate-800"></textarea>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Tanggal Kontrol Berikutnya</label>
                        <input type="date" name="tgl_kontrol_berikutnya" id="editTglKontrol" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jam Kontrol (WIB)</label>
                        <input type="time" name="waktu_kontrol_berikutnya" id="editWaktuKontrol" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-xs font-bold text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Jenis Layanan Berikutnya</label>
                        <select name="jenis_layanan_berikutnya" id="editJenisLayanan" class="w-full px-3 py-2 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-800">
                            <option value="Penimbangan &amp; Imunisasi">Penimbangan &amp; Imunisasi</option>
                            <option value="Penimbangan Posyandu">Penimbangan Posyandu</option>
                            <option value="Imunisasi">Imunisasi</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Rencana Vaksin / Imunisasi</label>
                        <input type="text" name="rencana_imunisasi" id="editRencanaImunisasi" class="w-full px-3.5 py-2 rounded-xl border border-slate-300 bg-white text-xs font-semibold text-slate-800">
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-2.5">
                    <button type="button" onclick="closeEditModal()" class="px-4 py-2.5 rounded-xl border border-slate-300 text-slate-700 text-xs font-bold hover:bg-slate-50 cursor-pointer">Batal</button>
                    <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#0284c7] hover:bg-[#0369a1] text-white text-xs font-bold shadow-sm cursor-pointer">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
    @endif

    <!-- MODAL DETAIL PENGUKURAN -->
    <div id="modalDetailPengukuran" class="fixed inset-0 z-50 overflow-y-auto hidden items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" onclick="closeDetailModal()"></div>
        <div class="relative bg-white rounded-3xl max-w-lg w-full shadow-2xl border border-slate-100 p-6 sm:p-7 z-10 animate-scale-up">
            <div class="flex items-start justify-between pb-4 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-2xl bg-sky-50 text-[#0284c7] flex items-center justify-center font-black text-sm" id="detailAvatarInitial">AN</div>
                    <div>
                        <h3 class="text-base font-black text-slate-900" id="detailNamaAnak">-</h3>
                        <p class="text-xs text-slate-500" id="detailSubInfo">-</p>
                    </div>
                </div>
                <button type="button" onclick="closeDetailModal()" class="text-slate-400 hover:text-slate-600 p-1.5 rounded-xl hover:bg-slate-100 transition cursor-pointer">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            <div class="py-4 space-y-3.5 text-xs">
                <div class="p-3.5 rounded-2xl bg-sky-50 border border-sky-200/80">
                    <span class="text-[10px] font-bold text-sky-800 uppercase tracking-wider block">Status Pertumbuhan (WHO/Kemenkes)</span>
                    <span class="text-sm font-black text-slate-900 mt-0.5 block" id="detailStatusGiziLabel">-</span>
                    <p class="text-[11px] text-slate-600 mt-1" id="detailZscoreText">-</p>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center">
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="text-[10px] font-bold text-slate-400 uppercase block">BB</span>
                        <span class="font-black text-slate-900 text-xs mt-0.5 block" id="detailValBb">-</span>
                    </div>
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="text-[10px] font-bold text-slate-400 uppercase block">TB/PB</span>
                        <span class="font-black text-slate-900 text-xs mt-0.5 block" id="detailValTb">-</span>
                    </div>
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="text-[10px] font-bold text-slate-400 uppercase block">LK</span>
                        <span class="font-black text-slate-900 text-xs mt-0.5 block" id="detailValLk">-</span>
                    </div>
                    <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-100">
                        <span class="text-[10px] font-bold text-slate-400 uppercase block">LiLA</span>
                        <span class="font-black text-slate-900 text-xs mt-0.5 block" id="detailValLila">-</span>
                    </div>
                </div>

                <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200">
                    <span class="text-[10px] font-bold text-slate-400 uppercase tracking-wider block">Catatan &amp; Rekomendasi Nakes</span>
                    <p class="text-slate-800 mt-1 leading-relaxed text-[11.5px]" id="detailCatatan">-</p>
                    <p class="text-[10.5px] text-slate-400 mt-2 font-semibold" id="detailNakesFaskes">-</p>
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                @if(!$isSuperAdmin)
                <button type="button" id="detailBtnEdit" class="px-4 py-2.5 rounded-xl bg-amber-50 text-amber-700 hover:bg-amber-100 border border-amber-200 text-xs font-bold transition cursor-pointer">Edit Data</button>
                @endif
                <button type="button" onclick="closeDetailModal()" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">Tutup</button>
            </div>
        </div>
    </div>

    <!-- MODAL HAPUS PENGUKURAN -->
    @if(!$isSuperAdmin)
    <div id="modalKonfirmasiHapus" class="fixed inset-0 z-[60] overflow-y-auto hidden items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" onclick="closeHapusModal()"></div>
        <div class="relative bg-white rounded-3xl max-w-sm w-full shadow-2xl border border-slate-100 p-6 z-10 text-center animate-scale-up">
            <div class="mx-auto w-16 h-16 rounded-full bg-rose-50 text-rose-500 flex items-center justify-center mb-4 animate-cute-trash">
                <svg class="w-8 h-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
            </div>
            <h3 class="text-lg font-black text-slate-900">Hapus Data Pengukuran?</h3>
            <p class="text-xs text-slate-500 mt-2">Rekaman hasil pengukuran untuk balita <strong class="text-slate-800" id="hapusNamaAnak">-</strong> akan dihapus permanen.</p>
            <form id="formHapusPengukuran" method="POST" class="mt-6 flex items-center gap-2.5">
                @csrf
                @method('DELETE')
                <button type="button" onclick="closeHapusModal()" class="w-1/2 py-2.5 px-4 rounded-xl border border-slate-200 text-slate-700 text-xs font-bold hover:bg-slate-50 cursor-pointer">Batal</button>
                <button type="submit" class="w-1/2 py-2.5 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-md cursor-pointer">Ya, Hapus Data</button>
            </form>
        </div>
    </div>
    @endif

    <script>
        function toggleAdminSidebar() {
            const sidebar = document.getElementById('adminSidebar');
            const backdrop = document.getElementById('adminSidebarBackdrop');
            if (sidebar) sidebar.classList.toggle('-translate-x-full');
            if (backdrop) backdrop.classList.toggle('hidden');
        }

        function dismissAlertBanner() {
            const banner = document.getElementById('alertSuccessBanner');
            if (banner) {
                banner.style.opacity = '0';
                setTimeout(() => banner.remove(), 400);
            }
        }
        document.addEventListener('DOMContentLoaded', () => {
            if (document.getElementById('alertSuccessBanner')) {
                setTimeout(dismissAlertBanner, 3500);
            }
        });

        function openTambahModal() {
            const m = document.getElementById('modalTambahPengukuran');
            if (m) { m.classList.remove('hidden'); m.classList.add('flex'); document.body.style.overflow = 'hidden'; }
        }
        function closeTambahModal() {
            const m = document.getElementById('modalTambahPengukuran');
            if (m) { m.classList.add('hidden'); m.classList.remove('flex'); document.body.style.overflow = 'auto'; }
        }

        function bukaModalEdit(data) {
            const form = document.getElementById('formEditPengukuran');
            if (!form) return;
            form.action = "{{ url('/admin/pengukuran-anak') }}/" + data.id;
            document.getElementById('editNamaAnak').innerText = data.nama_anak;
            document.getElementById('editNamaIbu').innerText = data.nama_ibu;
            document.getElementById('editNik').innerText = data.nik;
            document.getElementById('editUsiaFormatted').innerText = data.usia_formatted;

            document.getElementById('editTglPeriksa').value = data.tanggal_pemeriksaan;
            document.getElementById('editBb').value = data.berat_badan;
            document.getElementById('editTb').value = data.tinggi_badan;
            document.getElementById('editLk').value = data.lingkar_kepala || '';
            document.getElementById('editCatatan').value = data.catatan_klinis || '';
            if (document.getElementById('editTglKontrol')) document.getElementById('editTglKontrol').value = data.tgl_kontrol_berikutnya || '';
            if (document.getElementById('editWaktuKontrol')) document.getElementById('editWaktuKontrol').value = data.waktu_kontrol_berikutnya || '08:00';
            if (document.getElementById('editJenisLayanan')) document.getElementById('editJenisLayanan').value = data.jenis_layanan_berikutnya || 'Penimbangan & Imunisasi';
            if (document.getElementById('editRencanaImunisasi')) document.getElementById('editRencanaImunisasi').value = data.rencana_imunisasi || '';

            const m = document.getElementById('modalEditPengukuran');
            m.classList.remove('hidden');
            m.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }
        function closeEditModal() {
            const m = document.getElementById('modalEditPengukuran');
            if (m) { m.classList.add('hidden'); m.classList.remove('flex'); document.body.style.overflow = 'auto'; }
        }

        function bukaModalDetail(data) {
            document.getElementById('detailAvatarInitial').innerText = (data.nama_anak || 'AN').substr(0, 2).toUpperCase();
            document.getElementById('detailNamaAnak').innerText = data.nama_anak;
            document.getElementById('detailSubInfo').innerText = `NIK: ${data.nik} • Ibu: ${data.nama_ibu} • Usia: ${data.usia_formatted}`;
            document.getElementById('detailStatusGiziLabel').innerText = data.status_pertumbuhan;
            document.getElementById('detailZscoreText').innerText = `Z-Score BB/U: ${data.z_score_bb_u || '-'} | TB/U: ${data.z_score_tb_u || '-'}`;
            document.getElementById('detailValBb').innerText = `${data.berat_badan} kg`;
            document.getElementById('detailValTb').innerText = `${data.tinggi_badan} cm`;
            document.getElementById('detailValLk').innerText = data.lingkar_kepala ? `${data.lingkar_kepala} cm` : '-';
            document.getElementById('detailValLila').innerText = data.lingkar_lengan_atas ? `${data.lingkar_lengan_atas} cm` : '-';
            document.getElementById('detailCatatan').innerText = data.catatan_klinis || 'Tidak ada catatan klinis khusus.';
            document.getElementById('detailNakesFaskes').innerText = `Pemeriksa: ${data.nama_nakes} (${data.faskes_pemeriksa})`;

            const detailBtnEdit = document.getElementById('detailBtnEdit');
            if (detailBtnEdit) {
                if (data.can_modify === true) {
                    detailBtnEdit.classList.remove('hidden');
                    detailBtnEdit.onclick = function () { closeDetailModal(); bukaModalEdit(data); };
                } else {
                    detailBtnEdit.classList.add('hidden');
                    detailBtnEdit.onclick = null;
                }
            }

            const m = document.getElementById('modalDetailPengukuran');
            m.classList.remove('hidden');
            m.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }
        function closeDetailModal() {
            const m = document.getElementById('modalDetailPengukuran');
            m.classList.add('hidden');
            m.classList.remove('flex');
            document.body.style.overflow = 'auto';
        }

        function konfirmasiHapus(actionUrl, namaAnak) {
            document.getElementById('hapusNamaAnak').innerText = namaAnak;
            document.getElementById('formHapusPengukuran').action = actionUrl;
            const m = document.getElementById('modalKonfirmasiHapus');
            m.classList.remove('hidden');
            m.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }
        function closeHapusModal() {
            const m = document.getElementById('modalKonfirmasiHapus');
            if (m) { m.classList.add('hidden'); m.classList.remove('flex'); document.body.style.overflow = 'auto'; }
        }
    </script>
</body>
</html>
