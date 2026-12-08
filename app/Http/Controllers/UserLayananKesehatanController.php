<?php

namespace App\Http\Controllers;

use App\Models\FasilitasKesehatan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserLayananKesehatanController extends Controller
{
    /**
     * Menampilkan daftar fasilitas kesehatan terdekat dengan dukungan geolocation
     * serta fallback lokasi alternatif (alamat profil pengguna atau pilihan wilayah manual).
     *
     * Acceptance Criteria (PBI-052 & PBI-054):
     * 1. Sistem meminta izin lokasi (geolocation) sebelum mencari layanan.
     * 2. Hasil diurutkan menurut jarak dari lokasi pengguna.
     * 3. Jika izin lokasi ditolak, sistem memakai alamat profil atau pilihan wilayah manual.
     * 4. Jika tidak ada layanan dalam jangkauan, sistem menampilkan pesan data kosong.
     */
    public function index(Request $request)
    {
        if ($request->filled('anak_id') && $request->filled('kategori')) {
            return app(LayananKesehatanController::class)->index($request);
        }

        $searchQuery = trim($request->query('q', ''));
        $filterJenis = trim($request->query('jenis', ''));
        $filterWilayah = trim($request->query('wilayah', ''));
        $userLat = $request->query('lat');
        $userLng = $request->query('lng');
        $useProfile = $request->boolean('use_profile');
        $geoDenied = $request->boolean('geo_denied');

        // Ambil informasi alamat dari profil pengguna yang sedang login
        $user = Auth::user();
        $profileKeywords = [];
        $profileAddressLabel = '';

        if ($user) {
            $rawParts = array_filter([
                trim((string) ($user->kelurahan ?? '')),
                trim((string) ($user->kecamatan ?? '')),
                trim((string) ($user->kota ?? '')),
            ]);

            $fullAddressParts = array_filter([
                trim((string) ($user->alamat ?? '')),
                trim((string) ($user->kelurahan ?? '')),
                trim((string) ($user->kecamatan ?? '')),
                trim((string) ($user->kota ?? '')),
            ]);

            $profileAddressLabel = implode(', ', array_unique($fullAddressParts));

            if (!empty($rawParts)) {
                $profileKeywords = array_values(array_unique($rawParts));
            } elseif (!empty($user->alamat)) {
                // Pecah alamat profil menjadi kata kunci yang bermakna (> 3 karakter)
                $words = preg_split('/[\s,.\-]+/', trim((string) $user->alamat));
                $ignored = ['jalan', 'jln', 'gang', 'blok', 'nomor', 'komplek', 'perumahan', 'rt', 'rw'];
                foreach ($words as $word) {
                    $clean = trim($word);
                    if (mb_strlen($clean) > 3 && !in_array(strtolower($clean), $ignored, true)) {
                        $profileKeywords[] = $clean;
                    }
                }
            }
        }

        $hasProfileAddress = !empty($profileKeywords);

        // Tentukan mode lokasi aktif saat ini
        $locationMode = 'none';
        $hasLocation = false;

        if (is_numeric($userLat) && is_numeric($userLng)) {
            $locationMode = 'geolocation';
            $hasLocation = true;
        } elseif (!empty($filterWilayah)) {
            $locationMode = 'manual';
        } elseif (($useProfile || $geoDenied) && $hasProfileAddress) {
            $locationMode = 'profile';
        }

        // Query dasar fasilitas kesehatan aktif
        $query = FasilitasKesehatan::where('status', 'aktif');

        // Filter nama fasilitas atau layanan
        if (!empty($searchQuery)) {
            $query->where(function ($q) use ($searchQuery) {
                $q->where('nama_fasilitas', 'like', "%{$searchQuery}%")
                  ->orWhere('alamat', 'like', "%{$searchQuery}%")
                  ->orWhere('wilayah', 'like', "%{$searchQuery}%")
                  ->orWhere('layanan_tambahan', 'like', "%{$searchQuery}%");
            });
        }

        // Filter jenis fasilitas (puskesmas, posyandu, klinik, rumah_sakit)
        if (!empty($filterJenis)) {
            $query->where('jenis', $filterJenis);
        }

        // Filter berdasarkan wilayah alternatif manual atau alamat profil pengguna
        if ($locationMode === 'manual') {
            $query->where(function ($q) use ($filterWilayah) {
                $q->where('wilayah', 'like', "%{$filterWilayah}%")
                  ->orWhere('alamat', 'like', "%{$filterWilayah}%");
            });
        } elseif ($locationMode === 'profile' && $hasProfileAddress) {
            $query->where(function ($q) use ($profileKeywords) {
                foreach ($profileKeywords as $keyword) {
                    $q->orWhere('wilayah', 'like', "%{$keyword}%")
                      ->orWhere('alamat', 'like', "%{$keyword}%");
                }
            });
        }

        $fasilitas = $query->get();

        // Jika koordinat GPS tersedia, hitung jarak Haversine dan urutkan dari jarak terdekat
        if ($hasLocation) {
            $uLat = (float) $userLat;
            $uLng = (float) $userLng;

            $fasilitas = $fasilitas->map(function ($item) use ($uLat, $uLng) {
                if (is_numeric($item->latitude) && is_numeric($item->longitude)) {
                    $distance = $this->calculateDistance($uLat, $uLng, (float) $item->latitude, (float) $item->longitude);
                    $item->distance = $distance;
                    $item->distance_formatted = number_format($distance, 1, ',', '.') . ' km dari lokasi Anda';
                } else {
                    $item->distance = 999999;
                    $item->distance_formatted = '-';
                }
                return $item;
            });

            $fasilitas = $fasilitas->sortBy('distance')->values();
        }

        // Daftar pilihan wilayah dari data fasilitas aktif di database (tanpa dummy)
        $wilayahOptions = FasilitasKesehatan::where('status', 'aktif')
            ->whereNotNull('wilayah')
            ->where('wilayah', '!=', '')
            ->distinct()
            ->orderBy('wilayah')
            ->pluck('wilayah');

        // Hitung statistik ringkasan 4 kartu
        $totalMitra = FasilitasKesehatan::where('status', 'aktif')->count();
        $puskesmasPosyandu = FasilitasKesehatan::where('status', 'aktif')
            ->whereIn('jenis', ['puskesmas', 'posyandu'])
            ->count();
        $rsKlinik = FasilitasKesehatan::where('status', 'aktif')
            ->whereIn('jenis', ['rumah_sakit', 'klinik'])
            ->count();
        $gawatDarurat = FasilitasKesehatan::where('status', 'aktif')
            ->where(function ($q) {
                $q->where('jam_layanan', 'like', '%24 Jam%')
                  ->orWhere('jam_layanan', 'like', '%24 jam%')
                  ->orWhere('layanan_tambahan', 'like', '%UGD%')
                  ->orWhere('layanan_tambahan', 'like', '%ugd%');
            })
            ->count();

        $isFiltered = !empty($searchQuery) || !empty($filterJenis) || $locationMode === 'manual' || $locationMode === 'profile';

        return view('DashboardPengguna.layanan-kesehatan.index', compact(
            'fasilitas',
            'hasLocation',
            'locationMode',
            'geoDenied',
            'hasProfileAddress',
            'profileAddressLabel',
            'wilayahOptions',
            'userLat',
            'userLng',
            'searchQuery',
            'filterJenis',
            'filterWilayah',
            'isFiltered',
            'totalMitra',
            'puskesmasPosyandu',
            'rsKlinik',
            'gawatDarurat'
        ));
    }

    /**
     * Menampilkan detail fasilitas kesehatan berdasarkan ID.
     * Acceptance Criteria (PBI-053):
     * 1. Detail memuat alamat, jam layanan, kontak, dan tautan peta.
     * 2. Data yang tampil berasal dari data layanan kesehatan yang dikelola admin.
     */
    public function show(Request $request, $id)
    {
        $fasilitas = FasilitasKesehatan::where('status', 'aktif')->find($id);

        if (!$fasilitas) {
            return redirect()->route('layanan-kesehatan.index')
                ->with('error', 'Data fasilitas kesehatan tidak ditemukan atau sedang tidak aktif.');
        }

        $userLat = $request->query('lat');
        $userLng = $request->query('lng');
        $distanceFormatted = null;

        if (is_numeric($userLat) && is_numeric($userLng) && is_numeric($fasilitas->latitude) && is_numeric($fasilitas->longitude)) {
            $distance = $this->calculateDistance(
                (float) $userLat,
                (float) $userLng,
                (float) $fasilitas->latitude,
                (float) $fasilitas->longitude
            );
            $distanceFormatted = number_format($distance, 1, ',', '.') . ' km dari lokasi Anda';
        }

        $mapsSearchUrl = "https://www.google.com/maps/search/?api=1&query={$fasilitas->latitude},{$fasilitas->longitude}";
        $mapsDirectionsUrl = "https://www.google.com/maps/dir/?api=1&destination={$fasilitas->latitude},{$fasilitas->longitude}";

        return view('DashboardPengguna.layanan-kesehatan.show', compact(
            'fasilitas',
            'distanceFormatted',
            'mapsSearchUrl',
            'mapsDirectionsUrl'
        ));
    }

    /**
     * Menghitung jarak antara dua koordinat geografis menggunakan rumus Haversine (dalam kilometer).
     */
    private function calculateDistance(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371; // Radius bumi dalam kilometer

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) * sin($dLat / 2) +
             cos(deg2rad($lat1)) * cos(deg2rad($lat2)) *
             sin($dLon / 2) * sin($dLon / 2);

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return round($earthRadius * $c, 2);
    }
}
