<?php

namespace App\Http\Controllers;

use App\Models\FasilitasKesehatan;
use Illuminate\Http\Request;

class UserLayananKesehatanController extends Controller
{
    /**
     * Menampilkan daftar fasilitas kesehatan terdekat dengan integrasi geolocation.
     * Acceptance Criteria:
     * 1. Sistem meminta izin lokasi (geolocation) sebelum mencari layanan.
     * 2. Hasil diurutkan menurut jarak dari lokasi pengguna.
     * 3. Menampilkan kosong jika data belum ada (NO DUMMY DATA).
     */
    public function index(Request $request)
    {
        $searchQuery = trim($request->query('q', ''));
        $filterJenis = trim($request->query('jenis', ''));
        $userLat = $request->query('lat');
        $userLng = $request->query('lng');

        // Query fasilitas kesehatan aktif
        $query = FasilitasKesehatan::where('status', 'aktif');

        // Filter nama fasilitas atau wilayah/alamat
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

        $fasilitas = $query->get();

        $hasLocation = false;

        // Jika koordinat pengguna valid (diberikan izin lokasi), hitung jarak menggunakan formula Haversine
        if (is_numeric($userLat) && is_numeric($userLng)) {
            $hasLocation = true;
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

            // Urutkan menurut jarak terdekat
            $fasilitas = $fasilitas->sortBy('distance')->values();
        }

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

        $isFiltered = !empty($searchQuery) || !empty($filterJenis);

        return view('DashboardPengguna.layanan-kesehatan.index', compact(
            'fasilitas',
            'hasLocation',
            'userLat',
            'userLng',
            'searchQuery',
            'filterJenis',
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
