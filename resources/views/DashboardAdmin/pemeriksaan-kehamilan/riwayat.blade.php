<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Riwayat Pemeriksaan {{ $ibu ? $ibu->name : 'Ibu Hamil' }} - Portal Tenaga Kesehatan | NutriGrow</title>

    <link rel="icon" type="image/png" href="{{ asset('images/nutrigrow-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['"Plus Jakarta Sans"', 'sans-serif'],
                    }
                }
            }
        }
    </script>
    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #f8fafc; }
        .custom-scrollbar::-webkit-scrollbar { width: 6px; height: 6px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: #f1f5f9; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 9999px; }
        @keyframes scaleUp {
            from { opacity: 0; transform: scale(0.95); }
            to { opacity: 1; transform: scale(1); }
        }
        .animate-scale-up { animation: scaleUp 0.22s cubic-bezier(0.16, 1, 0.3, 1) forwards; }
        @keyframes cuteTrashBounce {
            0% { opacity: 0; transform: scale(0.3) rotate(-18deg); }
            35% { opacity: 1; transform: scale(1.22) rotate(14deg); }
            55% { transform: scale(0.92) rotate(-10deg); }
            75% { transform: scale(1.08) rotate(5deg); }
            100% { opacity: 1; transform: scale(1) rotate(0deg); }
        }
        .animate-cute-trash { animation: cuteTrashBounce 0.75s cubic-bezier(0.34, 1.56, 0.64, 1) forwards; }
    </style>
</head>
<body class="text-slate-800 antialiased min-h-screen bg-[#f8fafc]">

    <!-- Mobile Header Bar -->
    <div class="lg:hidden bg-white border-b border-slate-200 px-4 py-3 flex items-center justify-between sticky top-0 z-40 shadow-xs">
        <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2">
            <img src="{{ asset('images/nutrigrow-logo.png') }}" alt="NutriGrow" class="h-7 w-auto object-contain">
            <span class="text-[10px] font-black uppercase tracking-wider text-[#e11d48]">PORTAL NAKES</span>
        </a>
        <button onclick="toggleAdminSidebar()" type="button" class="p-2 rounded-lg text-slate-600 hover:bg-slate-100" aria-label="Toggle menu">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
        </button>
    </div>

    <div id="adminSidebarBackdrop" onclick="toggleAdminSidebar()" class="fixed inset-0 bg-slate-900/50 backdrop-blur-xs z-40 hidden lg:hidden"></div>

    <div class="min-h-screen flex flex-col lg:flex-row">
        @include('components.admin-sidebar', ['active' => 'pemeriksaan-kehamilan'])

        <main class="flex-1 flex flex-col min-w-0 overflow-y-auto">
            <!-- Top Header Bar -->
            <header class="bg-white border-b border-slate-200/90 h-16 px-4 sm:px-6 lg:px-8 flex items-center justify-between sticky top-0 z-30 shadow-xs">
                <div class="flex items-center gap-2 text-xs text-slate-500 font-medium truncate">
                    <span class="hover:text-slate-800 transition hidden sm:inline">Portal Tenaga Kesehatan</span>
                    <span class="text-slate-300 hidden sm:inline">/</span>
                    <a href="{{ route('admin.pemeriksaan.index') }}" class="hover:text-[#0284c7] transition">Data Pemeriksaan Kehamilan</a>
                    <span class="text-slate-300">/</span>
                    <span class="text-slate-900 font-bold truncate">Riwayat {{ $ibu ? $ibu->name : 'Ibu Hamil' }}</span>
                </div>

                <div class="flex items-center gap-3">
                    <div class="hidden sm:flex items-center gap-2 text-xs text-slate-500 bg-slate-50 px-3 py-1.5 rounded-full border border-slate-200">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span>{{ $tanggalHariIni }}</span>
                    </div>
                    <div class="flex items-center gap-2 pl-1">
                        <div class="w-8 h-8 rounded-full bg-[#0284c7] text-white flex items-center justify-center font-bold text-xs shadow-xs">
                            <svg class="w-4 h-4 text-white" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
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
                    $successMsg = session('success') ?? session('deleted') ?? '';
                    $isHapus = session('action') === 'delete' || session('deleted') || ($successMsg && str_contains(strtolower($successMsg), 'hapus'));
                    $isEdit = session('action') === 'update' || ($successMsg && (str_contains(strtolower($successMsg), 'perubahan') || str_contains(strtolower($successMsg), 'diperbarui')));
                    $namaIbu = $ibu ? $ibu->name : 'Ibu Hamil';
                    $inisial = $ibu ? $ibu->inisial : 'IH';
                    $gravida = $kehamilan->gravida ?: 'G1P0A0';
                    $hplFormatted = $kehamilan->hpl ? \Carbon\Carbon::parse($kehamilan->hpl)->translatedFormat('d M Y') : '-';
                    $gravidaHplLabel = "{$gravida} • HPL {$hplFormatted}";
                    $latestVisit = $visits->first();
                @endphp

                @if($successMsg)
                <div id="alertSuccessBanner" class="p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-xs font-semibold flex items-center justify-between shadow-xs animate-scale-up">
                    <div class="flex items-center gap-3">
                        <div class="w-8 h-8 rounded-xl bg-emerald-500 text-white flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                        </div>
                        <div>
                            <p class="font-bold text-emerald-950 text-xs">{{ $isHapus ? 'Berhasil Dihapus!' : ($isEdit ? 'Perubahan Berhasil Disimpan!' : 'Pemeriksaan Berhasil Disimpan!') }}</p>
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

                <!-- Bar Kembali & Tambah Pemeriksaan -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                    <a href="{{ route('admin.pemeriksaan.index') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-2xl bg-white hover:bg-slate-50 text-slate-700 font-bold text-xs border border-slate-200 shadow-2xs hover:shadow transition group self-start">
                        <svg class="w-4 h-4 text-slate-400 group-hover:text-[#0284c7] transition-colors" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                        </svg>
                        <span class="group-hover:text-[#0284c7] transition-colors">Kembali ke Data Pemeriksaan Kehamilan</span>
                    </a>

                    @if(!$isSuperAdmin)
                    <button type="button" onclick="openTambahModal()" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-[#0284c7] hover:bg-[#0369a1] text-white text-xs font-bold shadow-sm transition cursor-pointer self-start sm:self-auto">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
                        <span>Tambah Pemeriksaan</span>
                    </button>
                    @endif
                </div>

                <!-- Card Identitas Ibu Hamil -->
                <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs p-5 sm:p-6">
                    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                        <div class="flex items-start gap-4">
                            <div class="w-12 h-12 rounded-2xl bg-sky-100 text-[#0284c7] font-black text-sm flex items-center justify-center shrink-0 uppercase">
                                {{ $inisial }}
                            </div>
                            <div class="space-y-1">
                                <div class="flex items-center gap-2 flex-wrap">
                                    <h1 class="text-lg sm:text-xl font-black text-slate-900 tracking-tight">{{ $namaIbu }}</h1>
                                    <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-bold text-[11px] border border-slate-200">{{ $gravida }}</span>
                                </div>
                                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-slate-500">
                                    <span>NIK: <strong class="text-slate-700">{{ $ibu && $ibu->nik ? $ibu->nik : '-' }}</strong></span>
                                    <span>•</span>
                                    <span>No. KIA: <strong class="text-slate-700">{{ $ibu && $ibu->no_kia ? $ibu->no_kia : '-' }}</strong></span>
                                    <span>•</span>
                                    <span>Usia: <strong class="text-slate-700">{{ $ibu && $ibu->usia_tahun ? $ibu->usia_tahun . ' thn' : '-' }}</strong></span>
                                    <span>•</span>
                                    <span>HPL: <strong class="text-slate-700">{{ $hplFormatted }}</strong></span>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5 md:justify-end">
                            <div class="px-3.5 py-2 rounded-2xl bg-slate-50 border border-slate-200 text-xs">
                                <span class="text-[10px] font-bold uppercase text-slate-400 block">Total Kunjungan</span>
                                <span class="font-black text-slate-900">{{ $visits->count() }} Pemeriksaan</span>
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

                <!-- Tabel Riwayat Kunjungan Pemeriksaan -->
                <div class="bg-white rounded-3xl border border-slate-200/90 shadow-xs overflow-hidden">
                    <div class="px-5 sm:px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-3">
                        <div>
                            <h2 class="text-sm sm:text-base font-black text-slate-900">Riwayat Pemeriksaan Kehamilan (ANC)</h2>
                            <p class="text-xs text-slate-500 mt-0.5">Urutan dari pemeriksaan terbaru hingga paling awal untuk memantau perkembangan ibu &amp; janin.</p>
                        </div>
                    </div>

                    <div class="overflow-x-auto custom-scrollbar">
                        <table class="w-full text-left border-collapse text-xs">
                            <thead>
                                <tr class="bg-slate-50/80 border-b border-slate-200/80 text-[10.5px] font-black uppercase tracking-wider text-slate-500">
                                    <th class="py-3.5 px-5">TGL &amp; POSYANDU</th>
                                    <th class="py-3.5 px-3">GESTASI</th>
                                    <th class="py-3.5 px-3">BB</th>
                                    <th class="py-3.5 px-3">TD</th>
                                    <th class="py-3.5 px-3">LILA</th>
                                    <th class="py-3.5 px-3">HB</th>
                                    <th class="py-3.5 px-3">TFU / DJJ</th>
                                    <th class="py-3.5 px-3">STATUS</th>
                                    <th class="py-3.5 px-5 text-center">AKSI</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($visits as $visit)
                                @php
                                    $vCanModify = (bool) $visit->can_modify;
                                    $vLilaRisk = $visit->lila_risk;
                                    $vHbRisk = $visit->hb_risk;
                                    $vIsRisky = $vLilaRisk['is_kek'] || $vHbRisk['is_anemia'] || $visit->status_tekanan_darah === 'hipertensi';
                                @endphp
                                <tr class="hover:bg-sky-50/40 transition">
                                    <td class="py-4 px-5 whitespace-nowrap">
                                        <div class="font-bold text-slate-900">{{ \Carbon\Carbon::parse($visit->tgl_periksa)->translatedFormat('d M Y') }}</div>
                                        <div class="text-[11px] font-semibold text-sky-700 mt-0.5">{{ $visit->faskes_label }}</div>
                                        @if($visit->nakes)
                                            <div class="text-[10.5px] text-slate-400">Pemeriksa: {{ $visit->nakes->name }}</div>
                                        @endif
                                    </td>
                                    <td class="py-4 px-3 whitespace-nowrap font-semibold text-slate-700">
                                        {{ $visit->usia_gestasi_minggu }} mgg <span class="text-slate-400">(T{{ $visit->trimester }})</span>
                                    </td>
                                    <td class="py-4 px-3 whitespace-nowrap">
                                        <span class="font-bold text-slate-900">{{ number_format((float)$visit->berat_badan, 1) }} kg</span>
                                        @if(!is_null($visit->perubahan_bb))
                                            <span class="block text-[10px] {{ $visit->perubahan_bb >= 0 ? 'text-emerald-600' : 'text-rose-600' }} font-semibold">
                                                {{ $visit->perubahan_bb > 0 ? '+' : '' }}{{ number_format((float)$visit->perubahan_bb, 1) }} kg
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-3 whitespace-nowrap font-semibold text-slate-800">{{ $visit->tekanan_darah }}</td>
                                    <td class="py-4 px-3 whitespace-nowrap {{ $vLilaRisk['is_kek'] ? 'text-rose-700 font-bold' : 'font-semibold text-slate-700' }}">
                                        {{ number_format((float)$visit->lila, 1) }} cm
                                    </td>
                                    <td class="py-4 px-3 whitespace-nowrap {{ $vHbRisk['is_anemia'] ? 'text-red-700 font-bold' : 'font-semibold text-slate-700' }}">
                                        {{ $visit->hb ? number_format((float)$visit->hb, 1) . ' g/dL' : '-' }}
                                    </td>
                                    <td class="py-4 px-3 whitespace-nowrap text-slate-600">
                                        <span>{{ $visit->tfu ? number_format((float)$visit->tfu, 1) . ' cm' : '-' }}</span>
                                        <span class="text-slate-300 mx-1">/</span>
                                        <span>{{ $visit->djj ? $visit->djj . ' dpm' : '-' }}</span>
                                    </td>
                                    <td class="py-4 px-3 whitespace-nowrap">
                                        @if($vIsRisky)
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10.5px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                                ⚠️ {{ $visit->kesimpulan_risiko ?: 'Risiko' }}
                                            </span>
                                        @else
                                            <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10.5px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                                ✓ Normal
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-5 text-center whitespace-nowrap">
                                        <div class="inline-flex items-center gap-1.5">
                                            <button type="button" onclick='lihatDetail(@json($visit))' class="w-8 h-8 rounded-xl bg-sky-50 text-[#0284c7] border border-sky-200 hover:bg-[#0284c7] hover:text-white transition flex items-center justify-center cursor-pointer" title="Lihat Detail Pemeriksaan">
                                                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg>
                                            </button>
                                            @if(!$isSuperAdmin && $vCanModify)
                                                <button type="button" onclick='bukaModalEdit(@json($visit))' class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 border border-amber-200 hover:bg-amber-500 hover:text-white transition flex items-center justify-center cursor-pointer" title="Edit Rekam Pemeriksaan">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                </button>
                                                <button type="button" onclick="konfirmasiHapus('{{ $visit->delete_url }}', '{{ addslashes($namaIbu) }}')" class="w-8 h-8 rounded-xl bg-rose-50 text-rose-600 border border-rose-200 hover:bg-rose-600 hover:text-white transition flex items-center justify-center cursor-pointer" title="Hapus Rekam Pemeriksaan">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="9" class="py-12 px-4 text-center text-slate-400">
                                        <p class="font-bold text-slate-700 text-sm">Belum ada riwayat pemeriksaan untuk pasien ini.</p>
                                        @if(!$isSuperAdmin)
                                        <button type="button" onclick="openTambahModal()" class="mt-3 inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-[#0284c7] hover:bg-[#0369a1] text-white text-xs font-bold transition cursor-pointer">
                                            <span>+ Tambah Pemeriksaan</span>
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

    <!-- MODAL TAMBAH PEMERIKSAAN (Pre-selected untuk pasien ini) -->
    @if(!$isSuperAdmin)
    <div id="modalTambahPemeriksaan" class="fixed inset-0 z-50 overflow-y-auto hidden">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" onclick="closeTambahModal()"></div>
        <div class="min-h-screen px-4 py-6 sm:py-10 flex items-center justify-center">
            <div class="relative bg-white rounded-3xl max-w-2xl w-full shadow-2xl border border-slate-100 p-6 sm:p-8 z-10 space-y-6 animate-scale-up">
                <div class="flex items-start justify-between pb-4 border-b border-slate-100">
                    <div class="flex items-center gap-3">
                        <div class="w-10 h-10 rounded-2xl bg-sky-100/80 text-sky-700 flex items-center justify-center font-bold text-lg shrink-0">🤰</div>
                        <div>
                            <h3 class="text-lg font-black text-slate-900 tracking-tight">Tambah Pemeriksaan Kehamilan</h3>
                            <p class="text-xs text-slate-500 mt-0.5">Catat pemeriksaan baru untuk <strong class="text-slate-700">{{ $namaIbu }}</strong></p>
                        </div>
                    </div>
                    <button type="button" onclick="closeTambahModal()" class="p-1.5 rounded-full text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form method="POST" action="{{ route('admin.pemeriksaan.store') }}" class="space-y-5">
                    @csrf
                    <input type="hidden" name="kehamilan_id" value="{{ $kehamilan->id }}">

                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                        <div>
                            <span class="text-[10px] text-slate-400 font-semibold block uppercase">Ibu Hamil</span>
                            <span class="font-bold text-slate-900">{{ $namaIbu }}</span>
                            <span class="text-[11px] text-slate-500 block">NIK: {{ $ibu && $ibu->nik ? $ibu->nik : '-' }}</span>
                        </div>
                        <div>
                            <span class="text-[10px] text-slate-400 font-semibold block uppercase">Status Gravida &amp; HPL</span>
                            <span class="font-bold text-slate-900">{{ $gravidaHplLabel }}</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">Tanggal Pemeriksaan <span class="text-rose-500">*</span></label>
                            <input type="date" id="inputTglPeriksa" name="tgl_periksa" value="{{ date('Y-m-d') }}" required class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-xs font-semibold text-slate-800">
                        </div>
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">Usia Gestasi (Minggu) <span class="text-rose-500">*</span></label>
                            <input type="number" id="inputGestasi" name="usia_gestasi_minggu" min="1" max="45" value="{{ $kehamilan->estimasi_gestasi_minggu ?? '' }}" required oninput="liveClinicalAssessment()" placeholder="Contoh: 24" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-xs font-semibold text-slate-800">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">Berat Badan (kg) <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.1" id="inputBb" name="berat_badan" min="35" max="180" required oninput="liveClinicalAssessment()" placeholder="65.0" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-xs font-semibold text-slate-800">
                        </div>
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">Tekanan Darah <span class="text-rose-500">*</span></label>
                            <input type="text" id="inputTd" name="tekanan_darah" required pattern="^\d{2,3}\/\d{2,3}$" oninput="liveClinicalAssessment()" placeholder="120/80" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-xs font-semibold text-slate-800">
                        </div>
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">LiLA (cm) <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.1" id="inputLila" name="lila" min="15" max="50" required oninput="liveClinicalAssessment()" placeholder="25.0" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-xs font-semibold text-slate-800">
                        </div>
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">Hb (g/dL) <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.1" id="inputHb" name="hb" min="4" max="20" required oninput="liveClinicalAssessment()" placeholder="12.0" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-xs font-semibold text-slate-800">
                        </div>
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">TFU (cm) <span class="text-rose-500">*</span></label>
                            <input type="number" step="0.1" id="inputTfu" name="tfu" min="5" max="50" required oninput="liveClinicalAssessment()" placeholder="28" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-xs font-semibold text-slate-800">
                        </div>
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">DJJ (dpm) <span class="text-rose-500">*</span></label>
                            <input type="number" id="inputDjj" name="djj" min="60" max="220" required oninput="liveClinicalAssessment()" placeholder="140" class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-xs font-semibold text-slate-800">
                        </div>
                    </div>

                    <div id="riskPreviewBox" class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200 flex items-start gap-3">
                        <div id="riskIconContainer" class="w-6 h-6 rounded-full bg-slate-200 text-slate-500 flex items-center justify-center shrink-0 mt-0.5 text-xs font-bold">ℹ</div>
                        <div class="text-xs">
                            <p id="riskTitle" class="font-bold text-slate-700">Menunggu Input Data Antropometri</p>
                            <p id="riskDescription" class="text-slate-500 mt-0.5">Masukkan nilai pemeriksaan untuk melihat penapisan klinis otomatis.</p>
                        </div>
                    </div>

                    <div class="space-y-1">
                        <label class="block text-xs font-bold text-slate-700">Catatan &amp; Rekomendasi Klinis <span class="text-rose-500">*</span></label>
                        <textarea name="catatan_klinis" rows="2" required minlength="3" placeholder="Lanjutkan konsumsi TTD 1x1 tablet malam hari..." class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-xs text-slate-800 resize-none"></textarea>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5 items-end">
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">Tanggal Kontrol Berikutnya <span class="text-rose-500">*</span></label>
                            <input type="date" id="inputTglKontrol" name="tgl_kontrol_berikutnya" required class="w-full px-3.5 py-2.5 rounded-xl bg-white border border-slate-300 text-xs font-semibold text-slate-800">
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="tambahMingguKontrol(2)" class="flex-1 py-2.5 px-3 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200/70 text-xs font-bold transition cursor-pointer">+2 Minggu</button>
                            <button type="button" onclick="tambahMingguKontrol(4)" class="flex-1 py-2.5 px-3 rounded-xl bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200/70 text-xs font-bold transition cursor-pointer">+4 Minggu</button>
                        </div>
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                        <button type="button" onclick="closeTambahModal()" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">Batal</button>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#0284c7] hover:bg-[#0369a1] text-white text-xs font-bold shadow-md transition cursor-pointer">Simpan Pemeriksaan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endif

    <!-- MODAL DETAIL PEMERIKSAAN -->
    <div id="modalDetailPemeriksaan" class="fixed inset-0 z-50 overflow-y-auto hidden">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" onclick="closeDetailModal()"></div>
        <div class="min-h-screen px-4 py-8 flex items-center justify-center">
            <div class="relative bg-white rounded-3xl max-w-2xl w-full shadow-2xl p-6 sm:p-7 border border-slate-100 z-10 space-y-4 animate-scale-up max-h-[92vh] overflow-y-auto custom-scrollbar">
                <div class="flex items-start justify-between pb-3.5 border-b border-slate-100">
                    <div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <h3 class="text-base sm:text-lg font-black text-slate-900" id="detailNamaIbu">Detail Hasil Pemeriksaan</h3>
                            <span id="detailGravidaBadge" class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 font-bold text-[10px] border border-slate-200">G1P0A0</span>
                        </div>
                        <p class="text-[11.5px] text-slate-500 mt-1" id="detailMetaPasien">-</p>
                    </div>
                    <button onclick="closeDetailModal()" class="w-8 h-8 rounded-full bg-slate-100 hover:bg-slate-200 text-slate-500 hover:text-slate-800 flex items-center justify-center text-lg font-bold transition shrink-0 cursor-pointer">&times;</button>
                </div>

                <div id="detailRiskBanner" class="p-3.5 sm:p-4 rounded-2xl flex items-start gap-3 transition">
                    <div id="detailRiskBannerIcon" class="w-7 h-7 rounded-full flex items-center justify-center shrink-0 mt-0.5 font-bold text-xs shadow-xs">!</div>
                    <div class="flex-1">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <h4 id="detailRiskBannerTitle" class="font-extrabold text-xs sm:text-sm">-</h4>
                            <span id="detailRiskLevelBadge" class="px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase tracking-wider">-</span>
                        </div>
                        <p id="detailRiskBannerDesc" class="text-[11.5px] mt-1 leading-relaxed"></p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <div id="detailCardLila" class="p-4 rounded-2xl border transition space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-700">Penapisan KEK (LiLA)</span>
                            <span id="detailBadgeLila" class="px-2 py-0.5 rounded-full text-[9.5px] font-bold">-</span>
                        </div>
                        <div class="flex items-baseline justify-between">
                            <div><span class="text-2xl font-black text-slate-900" id="detailValLila">-</span><span class="text-xs font-bold text-slate-500 ml-0.5">cm</span></div>
                            <span class="text-[10.5px] text-slate-500 font-medium">Batas: &ge; 23.5 cm</span>
                        </div>
                        <div id="detailSelisihLilaBox" class="text-[11px] font-semibold px-2.5 py-1.5 rounded-xl border flex items-center gap-1.5">
                            <span id="detailIconLila">✓</span>
                            <span id="detailSelisihLila">-</span>
                        </div>
                        <div class="text-[11px] text-slate-600 bg-slate-50 p-2.5 rounded-xl border border-slate-100 leading-relaxed">
                            <span id="detailRekomendasiLila">-</span>
                        </div>
                    </div>

                    <div id="detailCardHb" class="p-4 rounded-2xl border transition space-y-2.5">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-slate-700">Penapisan Anemia (Hb)</span>
                            <span id="detailBadgeHb" class="px-2 py-0.5 rounded-full text-[9.5px] font-bold">-</span>
                        </div>
                        <div class="flex items-baseline justify-between">
                            <div><span class="text-2xl font-black text-slate-900" id="detailValHb">-</span><span class="text-xs font-bold text-slate-500 ml-0.5">g/dL</span></div>
                            <span class="text-[10.5px] text-slate-500 font-medium" id="detailThresholdHb">Batas: &ge; 11.0 g/dL</span>
                        </div>
                        <div id="detailSelisihHbBox" class="text-[11px] font-semibold px-2.5 py-1.5 rounded-xl border flex items-center gap-1.5">
                            <span id="detailIconHb">✓</span>
                            <span id="detailSelisihHb">-</span>
                        </div>
                        <div class="text-[11px] text-slate-600 bg-slate-50 p-2.5 rounded-xl border border-slate-100 leading-relaxed">
                            <span id="detailRekomendasiHb">-</span>
                        </div>
                    </div>
                </div>

                <div class="bg-slate-50/80 p-3.5 rounded-2xl border border-slate-200/80">
                    <p class="text-[10.5px] font-bold text-slate-700 mb-2 uppercase tracking-wider">Tanda Vital &amp; Parameter Obstetri:</p>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-center">
                        <div class="bg-white p-2.5 rounded-xl border border-slate-100">
                            <span class="text-[10px] text-slate-400 font-semibold block">Tekanan Darah</span>
                            <span class="text-xs font-black text-slate-800 block mt-0.5" id="detailValTd">-</span>
                            <span class="text-[9.5px] font-bold block mt-0.5" id="detailBadgeTd">-</span>
                        </div>
                        <div class="bg-white p-2.5 rounded-xl border border-slate-100">
                            <span class="text-[10px] text-slate-400 font-semibold block">Berat Badan</span>
                            <span class="text-xs font-black text-slate-800 block mt-0.5" id="detailValBb">-</span>
                            <span class="text-[9.5px] font-semibold block mt-0.5" id="detailBadgeDeltaBb">-</span>
                        </div>
                        <div class="bg-white p-2.5 rounded-xl border border-slate-100">
                            <span class="text-[10px] text-slate-400 font-semibold block">Tinggi Fundus</span>
                            <span class="text-xs font-black text-slate-800 block mt-0.5" id="detailValTfu">-</span>
                        </div>
                        <div class="bg-white p-2.5 rounded-xl border border-slate-100">
                            <span class="text-[10px] text-slate-400 font-semibold block">Denyut Janin</span>
                            <span class="text-xs font-black text-slate-800 block mt-0.5" id="detailValDjj">-</span>
                        </div>
                    </div>
                </div>

                <div class="space-y-2.5 text-xs">
                    <div class="p-3.5 rounded-2xl bg-slate-50 border border-slate-200/80 space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <p class="font-bold text-slate-800 text-[11px]">Catatan &amp; Tindakan Nakes:</p>
                            <span class="text-[10px] text-slate-400 font-medium" id="detailNakesPemeriksa">Pemeriksa: -</span>
                        </div>
                        <p id="detailCatatan" class="text-slate-600 leading-relaxed text-[11.5px] pt-0.5"></p>
                    </div>
                    <div class="flex items-center justify-between p-3.5 rounded-2xl bg-sky-50 border border-sky-100 text-sky-900">
                        <span class="font-bold text-xs">Jadwal Kontrol Berikutnya:</span>
                        <span id="detailJadwalKontrol" class="font-extrabold text-[#0284c7] text-xs sm:text-sm">-</span>
                    </div>
                </div>

                <div class="pt-3 border-t border-slate-100 flex items-center justify-end gap-2">
                    @if(!$isSuperAdmin)
                    <button type="button" id="detailBtnEdit" class="px-4 py-2.5 rounded-xl bg-amber-50 text-amber-700 hover:bg-amber-100 border border-amber-200 text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                        <span>Edit Data</span>
                    </button>
                    @endif
                    <button type="button" onclick="closeDetailModal()" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition cursor-pointer">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <!-- MODAL EDIT PEMERIKSAAN -->
    @if(!$isSuperAdmin)
    <div id="modalEditPemeriksaan" class="fixed inset-0 z-50 overflow-y-auto hidden">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" onclick="closeEditModal()"></div>
        <div class="min-h-screen px-4 py-6 sm:py-10 flex items-center justify-center">
            <div class="relative bg-white rounded-3xl max-w-2xl w-full shadow-2xl border border-slate-100 p-6 sm:p-8 z-10 space-y-5 max-h-[92vh] overflow-y-auto custom-scrollbar">
                <div class="flex items-start justify-between pb-4 border-b border-slate-100">
                    <div>
                        <h3 class="text-lg font-black text-slate-900">Edit Rekam Pemeriksaan Kehamilan</h3>
                        <p class="text-xs text-slate-500 mt-0.5">Perbarui hasil pemeriksaan &amp; catatan klinis</p>
                    </div>
                    <button type="button" onclick="closeEditModal()" class="p-1.5 rounded-full text-slate-400 hover:text-slate-700 hover:bg-slate-100 transition cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form id="formEditPemeriksaan" method="POST" action="" class="space-y-5" onsubmit="event.preventDefault(); konfirmasiSimpanPerubahan();">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">Tanggal Pemeriksaan *</label>
                            <input type="date" id="editTglPeriksa" name="tgl_periksa" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800">
                        </div>
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">Usia Gestasi (Minggu) *</label>
                            <input type="number" id="editGestasi" name="usia_gestasi_minggu" min="1" max="45" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800">
                        </div>
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">Berat Badan (kg) *</label>
                            <input type="number" step="0.1" id="editBb" name="berat_badan" min="35" max="180" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800">
                        </div>
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">Tekanan Darah *</label>
                            <input type="text" id="editTd" name="tekanan_darah" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800">
                        </div>
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">LiLA (cm) *</label>
                            <input type="number" step="0.1" id="editLila" name="lila" min="15" max="50" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800">
                        </div>
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">Hb (g/dL) *</label>
                            <input type="number" step="0.1" id="editHb" name="hb" min="4" max="20" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800">
                        </div>
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">TFU (cm) *</label>
                            <input type="number" step="0.1" id="editTfu" name="tfu" min="5" max="50" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800">
                        </div>
                        <div class="space-y-1">
                            <label class="block text-xs font-bold text-slate-700">DJJ (dpm) *</label>
                            <input type="number" id="editDjj" name="djj" min="60" max="220" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800">
                        </div>
                    </div>
                    <div class="space-y-1">
                        <label class="block text-xs font-bold text-slate-700">Catatan &amp; Rekomendasi Klinis *</label>
                        <textarea id="editCatatan" name="catatan_klinis" rows="2" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800 resize-none"></textarea>
                    </div>
                    <div class="space-y-1">
                        <label class="block text-xs font-bold text-slate-700">Tanggal Kontrol Berikutnya *</label>
                        <input type="date" id="editTglKontrol" name="tgl_kontrol_berikutnya" required class="w-full px-3.5 py-2.5 rounded-xl bg-slate-50 border border-slate-200 text-xs font-semibold text-slate-800">
                    </div>

                    <div class="pt-4 border-t border-slate-100 flex items-center justify-end gap-3">
                        <button type="button" onclick="closeEditModal()" class="px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition cursor-pointer">Batal</button>
                        <button type="submit" class="px-6 py-2.5 rounded-xl bg-[#0284c7] hover:bg-[#0369a1] text-white text-xs font-bold shadow-md transition cursor-pointer">Simpan Perubahan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- MODAL KONFIRMASI EDIT -->
    <div id="modalKonfirmasiEdit" class="fixed inset-0 z-[60] overflow-y-auto hidden items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" onclick="closeKonfirmasiEditModal()"></div>
        <div class="relative bg-white rounded-3xl max-w-sm w-full shadow-2xl border border-slate-100 p-6 z-10 text-center animate-scale-up">
            <h3 class="text-lg font-bold text-slate-900">Simpan Perubahan Pemeriksaan?</h3>
            <p class="text-xs text-slate-600 mt-2">Apakah Anda yakin ingin memperbarui rekam medis untuk <strong>{{ $namaIbu }}</strong>?</p>
            <div class="mt-5 grid grid-cols-2 gap-3">
                <button type="button" onclick="closeKonfirmasiEditModal()" class="py-2.5 px-4 rounded-xl border border-slate-200 bg-white text-slate-700 text-xs font-bold cursor-pointer">Periksa Kembali</button>
                <button type="button" onclick="document.getElementById('formEditPemeriksaan').submit()" class="py-2.5 px-4 rounded-xl bg-[#0284c7] hover:bg-[#0369a1] text-white text-xs font-bold cursor-pointer">Ya, Simpan</button>
            </div>
        </div>
    </div>

    <!-- MODAL KONFIRMASI HAPUS -->
    <div id="modalKonfirmasiHapus" class="fixed inset-0 z-[60] overflow-y-auto hidden items-center justify-center p-4">
        <div class="fixed inset-0 bg-slate-900/60 backdrop-blur-xs" onclick="closeHapusModal()"></div>
        <div class="relative bg-white rounded-[28px] max-w-sm sm:max-w-md w-full shadow-2xl border border-slate-100 p-6 sm:p-8 z-10 text-center animate-scale-up">
            <div id="hapusIconBounce" class="mx-auto w-16 h-16 rounded-full bg-[#fce7f3] text-[#e11d48] flex items-center justify-center mb-4 animate-cute-trash">
                <svg class="w-8 h-8" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M3 6h18M8 6V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/>
                </svg>
            </div>
            <h3 class="text-xl font-bold text-slate-900">Hapus Rekam Pemeriksaan?</h3>
            <p class="text-xs sm:text-sm text-slate-600 mt-2">Apakah Anda yakin ingin menghapus data rekam medis untuk <strong id="hapusNamaPasien" class="text-slate-900">{{ $namaIbu }}</strong>?</p>
            <div class="mt-6 grid grid-cols-2 gap-3.5">
                <button type="button" onclick="closeHapusModal()" class="w-full py-3 px-5 rounded-2xl border border-slate-200 bg-white hover:bg-slate-50 text-slate-700 text-xs font-bold cursor-pointer">Batal</button>
                <form id="formHapusPemeriksaan" method="POST" action="" class="w-full">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="w-full py-3 px-5 rounded-2xl bg-[#e11d48] hover:bg-[#be123c] text-white text-xs font-bold shadow-md cursor-pointer">Ya, Hapus</button>
                </form>
            </div>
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
            const m = document.getElementById('modalTambahPemeriksaan');
            if (m) { m.classList.remove('hidden'); document.body.style.overflow = 'hidden'; }
        }
        function closeTambahModal() {
            const m = document.getElementById('modalTambahPemeriksaan');
            if (m) { m.classList.add('hidden'); document.body.style.overflow = 'auto'; }
        }

        function tambahMingguKontrol(minggu) {
            const inputTgl = document.getElementById('inputTglPeriksa');
            const base = inputTgl && inputTgl.value ? new Date(inputTgl.value) : new Date();
            base.setDate(base.getDate() + (minggu * 7));
            const yyyy = base.getFullYear();
            const mm = String(base.getMonth() + 1).padStart(2, '0');
            const dd = String(base.getDate()).padStart(2, '0');
            document.getElementById('inputTglKontrol').value = `${yyyy}-${mm}-${dd}`;
        }

        function liveClinicalAssessment() {
            const lilaVal = parseFloat(document.getElementById('inputLila')?.value) || 0;
            const hbVal = parseFloat(document.getElementById('inputHb')?.value) || 0;
            const tdVal = (document.getElementById('inputTd')?.value || '').trim();
            const gestasiVal = parseInt(document.getElementById('inputGestasi')?.value) || 20;
            const box = document.getElementById('riskPreviewBox');
            const titleEl = document.getElementById('riskTitle');
            const descEl = document.getElementById('riskDescription');
            if (!box || !titleEl || !descEl) return;

            let sistol = 120, diastol = 80;
            if (tdVal.includes('/')) {
                const p = tdVal.split('/');
                sistol = parseInt(p[0]) || 120;
                diastol = parseInt(p[1]) || 80;
            }
            const isKek = lilaVal > 0 && lilaVal < 23.5;
            const anemiaThreshold = (gestasiVal >= 14 && gestasiVal <= 27) ? 10.5 : 11.0;
            const isAnemia = hbVal > 0 && hbVal < anemiaThreshold;
            const isHipertensi = sistol >= 140 || diastol >= 90;

            if (isKek || isAnemia || isHipertensi) {
                box.className = 'p-3.5 rounded-2xl bg-rose-50 border border-rose-200 flex items-start gap-3';
                titleEl.className = 'font-bold text-rose-900';
                titleEl.innerText = 'Terdeteksi Indikator Risiko Klinis';
                descEl.innerText = 'Perlu tindak lanjut intervensi gizi atau konsultasi dokter.';
            } else if (lilaVal > 0 || hbVal > 0) {
                box.className = 'p-3.5 rounded-2xl bg-sky-50 border border-sky-200 flex items-start gap-3';
                titleEl.className = 'font-bold text-sky-950';
                titleEl.innerText = 'Kondisi Parameter Terpantau Normal';
                descEl.innerText = 'LiLA dan Hb berada pada rentang optimal.';
            }
        }

        function lihatDetail(data) {
            const ibu = data.ibu || {};
            const kehamilan = data.kehamilan || {};
            const nakes = data.nakes || {};
            const lilaRisk = data.lila_risk || {};
            const hbRisk = data.hb_risk || {};

            document.getElementById('detailNamaIbu').innerText = ibu.name || 'Ibu Hamil';
            document.getElementById('detailGravidaBadge').innerText = kehamilan.gravida || 'G1P0A0';
            document.getElementById('detailMetaPasien').innerText =
                `NIK: ${ibu.nik || '-'} • No. KIA: ${ibu.no_kia || '-'} • Usia: ${ibu.usia_tahun ? ibu.usia_tahun + ' thn' : '-'} • Gestasi: ${data.usia_gestasi_minggu || '-'} mgg (T${data.trimester || '-'})`;

            const banner = document.getElementById('detailRiskBanner');
            const bannerIcon = document.getElementById('detailRiskBannerIcon');
            const bannerTitle = document.getElementById('detailRiskBannerTitle');
            const bannerLevel = document.getElementById('detailRiskLevelBadge');
            const bannerDesc = document.getElementById('detailRiskBannerDesc');

            const isKek = Boolean(lilaRisk.is_kek);
            const isAnemia = Boolean(hbRisk.is_anemia);
            const isHipertensi = data.status_tekanan_darah === 'hipertensi';
            const isPraHipertensi = data.status_tekanan_darah === 'pra_hipertensi';

            if (isKek || isAnemia || isHipertensi) {
                banner.className = 'p-3.5 sm:p-4 rounded-2xl bg-rose-50 border border-rose-200 flex items-start gap-3';
                bannerIcon.className = 'w-7 h-7 rounded-full bg-rose-600 text-white flex items-center justify-center shrink-0 mt-0.5 font-bold text-xs';
                bannerIcon.innerText = '!';
                bannerLevel.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-rose-100 text-rose-800 border border-rose-300';
                bannerLevel.innerText = '⚠️ Perlu Pantauan';
                bannerTitle.className = 'font-extrabold text-xs sm:text-sm text-rose-950';
                bannerTitle.innerText = data.kesimpulan_risiko || 'Terdeteksi Risiko Klinis';
                bannerDesc.className = 'text-[11.5px] mt-1 text-rose-800';
                bannerDesc.innerText = 'Pasien memerlukan pengawasan klinis dan intervensi gizi sesuai standar Kemenkes RI.';
            } else if (isPraHipertensi) {
                banner.className = 'p-3.5 sm:p-4 rounded-2xl bg-amber-50 border border-amber-200 flex items-start gap-3';
                bannerIcon.className = 'w-7 h-7 rounded-full bg-amber-500 text-white flex items-center justify-center shrink-0 mt-0.5 font-bold text-xs';
                bannerIcon.innerText = '!';
                bannerLevel.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-amber-100 text-amber-800 border border-amber-300';
                bannerLevel.innerText = 'Waspada Tensi';
                bannerTitle.className = 'font-extrabold text-xs sm:text-sm text-amber-950';
                bannerTitle.innerText = `Waspada Tekanan Darah (${data.tekanan_darah})`;
                bannerDesc.className = 'text-[11.5px] mt-1 text-amber-800';
                bannerDesc.innerText = 'Pantau kenaikan tekanan darah secara berkala.';
            } else {
                banner.className = 'p-3.5 sm:p-4 rounded-2xl bg-emerald-50 border border-emerald-200 flex items-start gap-3';
                bannerIcon.className = 'w-7 h-7 rounded-full bg-emerald-600 text-white flex items-center justify-center shrink-0 mt-0.5 font-bold text-xs';
                bannerIcon.innerText = '✓';
                bannerLevel.className = 'px-2.5 py-0.5 rounded-full text-[10px] font-black uppercase bg-emerald-100 text-emerald-800 border border-emerald-300';
                bannerLevel.innerText = '✓ Status Baik';
                bannerTitle.className = 'font-extrabold text-xs sm:text-sm text-emerald-950';
                bannerTitle.innerText = 'Hasil Pemeriksaan Dalam Batas Normal';
                bannerDesc.className = 'text-[11.5px] mt-1 text-emerald-800';
                bannerDesc.innerText = 'Status gizi LiLA adekuat (≥ 23.5 cm) dan kadar hemoglobin optimal.';
            }

            document.getElementById('detailValLila').innerText = parseFloat(data.lila || 0).toFixed(1);
            document.getElementById('detailBadgeLila').innerText = lilaRisk.kategori || (isKek ? 'Risiko KEK' : 'Normal');
            document.getElementById('detailCardLila').className = isKek ? 'p-4 rounded-2xl border border-rose-200 bg-rose-50/40 space-y-2.5' : 'p-4 rounded-2xl border border-emerald-100 bg-white space-y-2.5';
            document.getElementById('detailBadgeLila').className = isKek ? 'px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-rose-50 text-rose-700 border border-rose-200' : 'px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
            document.getElementById('detailSelisihLilaBox').className = isKek ? 'text-[11px] font-semibold text-rose-700 bg-rose-50 px-2.5 py-1.5 rounded-xl border border-rose-200 flex items-center gap-1.5' : 'text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-1.5 rounded-xl border border-emerald-200 flex items-center gap-1.5';
            document.getElementById('detailIconLila').innerText = isKek ? '⚠️' : '✓';
            document.getElementById('detailSelisihLila').innerText = isKek ? `Di bawah batas standar Kemenkes (23.5 cm)` : 'Status Nutrisi Baik (LiLA ≥ 23.5 cm)';
            document.getElementById('detailRekomendasiLila').innerText = lilaRisk.rekomendasi || (isKek ? 'Intervensi PMT pemulihan kaya protein hewani.' : 'Pertahankan pola makan bergizi seimbang.');

            const hbThreshold = hbRisk.threshold || (data.trimester === 2 ? 10.5 : 11.0);
            document.getElementById('detailValHb').innerText = data.hb ? parseFloat(data.hb).toFixed(1) : '-';
            document.getElementById('detailThresholdHb').innerText = `Batas: ≥ ${hbThreshold.toFixed(1)} g/dL`;
            document.getElementById('detailBadgeHb').innerText = hbRisk.kategori || (isAnemia ? 'Anemia' : 'Normal');
            document.getElementById('detailCardHb').className = isAnemia ? 'p-4 rounded-2xl border border-rose-200 bg-rose-50/40 space-y-2.5' : 'p-4 rounded-2xl border border-emerald-100 bg-white space-y-2.5';
            document.getElementById('detailBadgeHb').className = isAnemia ? 'px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-red-50 text-red-700 border border-red-200' : 'px-2 py-0.5 rounded-full text-[9.5px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200';
            document.getElementById('detailSelisihHbBox').className = isAnemia ? 'text-[11px] font-semibold text-rose-700 bg-rose-50 px-2.5 py-1.5 rounded-xl border border-rose-200 flex items-center gap-1.5' : 'text-[11px] font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-1.5 rounded-xl border border-emerald-200 flex items-center gap-1.5';
            document.getElementById('detailIconHb').innerText = isAnemia ? '⚠️' : '✓';
            document.getElementById('detailSelisihHb').innerText = isAnemia ? `Di bawah ambang batas (${hbThreshold.toFixed(1)} g/dL)` : `Kadar Hb Baik (≥ ${hbThreshold.toFixed(1)} g/dL)`;
            document.getElementById('detailRekomendasiHb').innerText = hbRisk.rekomendasi || (isAnemia ? 'Tingkatkan kepatuhan konsumsi TTD.' : 'Lanjutkan suplementasi TTD rutin.');

            document.getElementById('detailValTd').innerText = data.tekanan_darah || '-';
            const badgeTd = document.getElementById('detailBadgeTd');
            badgeTd.innerText = isHipertensi ? 'Hipertensi' : (isPraHipertensi ? 'Pra-Hipertensi' : 'Optimal');
            badgeTd.className = isHipertensi ? 'text-[9.5px] font-extrabold text-red-600 block mt-0.5' : (isPraHipertensi ? 'text-[9.5px] font-bold text-amber-600 block mt-0.5' : 'text-[9.5px] font-bold text-emerald-600 block mt-0.5');

            document.getElementById('detailValBb').innerText = `${parseFloat(data.berat_badan || 0).toFixed(1)} kg`;
            document.getElementById('detailBadgeDeltaBb').innerText = data.perubahan_bb !== null && data.perubahan_bb !== undefined ? `${data.perubahan_bb > 0 ? '+' : ''}${data.perubahan_bb} kg` : 'Basis awal';
            document.getElementById('detailValTfu').innerText = data.tfu ? `${parseFloat(data.tfu).toFixed(1)} cm` : '-';
            document.getElementById('detailValDjj').innerText = data.djj ? `${data.djj} dpm` : '-';

            const faskesPemeriksa = data.faskes_label || data.faskes_pemeriksa || nakes.faskes_name || '';
            const faskesSuffix = (faskesPemeriksa && faskesPemeriksa !== '-') ? ` (${faskesPemeriksa})` : '';
            document.getElementById('detailNakesPemeriksa').innerText = `Pemeriksa: ${nakes.name || 'Tenaga Kesehatan'}${faskesSuffix}`;
            document.getElementById('detailCatatan').innerText = data.catatan_klinis || 'Tidak ada catatan klinis khusus.';
            document.getElementById('detailJadwalKontrol').innerText = data.tgl_kontrol_berikutnya ? String(data.tgl_kontrol_berikutnya).substring(0, 10) : 'Sesuai instruksi nakes';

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

            document.getElementById('modalDetailPemeriksaan').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeDetailModal() {
            document.getElementById('modalDetailPemeriksaan').classList.add('hidden');
            document.body.style.overflow = 'auto';
        }

        function bukaModalEdit(data) {
            const form = document.getElementById('formEditPemeriksaan');
            if (!form) return;
            form.action = "{{ url('/admin/pemeriksaan-kehamilan') }}/" + data.id;
            document.getElementById('editTglPeriksa').value = data.tgl_periksa ? String(data.tgl_periksa).substring(0, 10) : '';
            document.getElementById('editGestasi').value = data.usia_gestasi_minggu || '';
            document.getElementById('editBb').value = data.berat_badan || '';
            document.getElementById('editTd').value = data.tekanan_darah || '';
            document.getElementById('editLila').value = data.lila || '';
            document.getElementById('editHb').value = data.hb || '';
            document.getElementById('editTfu').value = data.tfu || '';
            document.getElementById('editDjj').value = data.djj || '';
            document.getElementById('editCatatan').value = data.catatan_klinis || '';
            document.getElementById('editTglKontrol').value = data.tgl_kontrol_berikutnya ? String(data.tgl_kontrol_berikutnya).substring(0, 10) : '';
            document.getElementById('modalEditPemeriksaan').classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }

        function closeEditModal() {
            const m = document.getElementById('modalEditPemeriksaan');
            if (m) { m.classList.add('hidden'); document.body.style.overflow = 'auto'; }
        }

        function konfirmasiSimpanPerubahan() {
            const m = document.getElementById('modalKonfirmasiEdit');
            if (m) { m.classList.remove('hidden'); m.classList.add('flex'); }
        }

        function closeKonfirmasiEditModal() {
            const m = document.getElementById('modalKonfirmasiEdit');
            if (m) { m.classList.add('hidden'); m.classList.remove('flex'); }
        }

        function konfirmasiHapus(actionUrl, namaPasien) {
            document.getElementById('hapusNamaPasien').innerText = namaPasien || 'Pasien';
            document.getElementById('formHapusPemeriksaan').action = actionUrl;
            const modal = document.getElementById('modalKonfirmasiHapus');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }

        function closeHapusModal() {
            const modal = document.getElementById('modalKonfirmasiHapus');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = 'auto';
        }
    </script>
</body>
</html>
