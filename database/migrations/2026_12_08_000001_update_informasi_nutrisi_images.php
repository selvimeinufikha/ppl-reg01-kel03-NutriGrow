<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Sinkronisasi foto katalog informasi nutrisi ke aset gambar lokal yang sesuai.
     */
    public function up(): void
    {
        if (!Schema::hasTable('informasi_nutrisis')) {
            return;
        }

        $mapping = [
            'Hati Ayam & Bayam Merah' => '/images/nutrisi/hati-ayam-bayam-merah.jpg',
            'Jus Alpukat, Madu Murni & Biji Labu' => '/images/nutrisi/jus-alpukat-biji-labu.jpg',
            'Ikan Salmon Panggang & Brokoli Rebus' => '/images/nutrisi/salmon-panggang-brokoli.jpg',
            'Telur Rebus & Sari Kacang Hijau' => '/images/nutrisi/telur-rebus-kacang-hijau.jpg',
            'Susu Fortifikasi Prakonsepsi & Buah Beri' => '/images/nutrisi/susu-fortifikasi-buah-beri.jpg',
            'Ikan Kembung & Telur Ayam' => '/images/nutrisi/ikan-kembung-telur-ayam.jpg',
            'Alpukat & Susu Segar' => '/images/nutrisi/alpukat-susu-segar.jpg',
            "Porsi 'Isi Piringku'" => '/images/nutrisi/porsi-isi-piringku.jpg',
            'Sup Daging Sapi & Tomat' => '/images/nutrisi/sup-daging-tomat.jpg',
            'Yoghurt Yunani, Stroberi & Biji Chia' => '/images/nutrisi/yoghurt-stroberi-chia.jpg',
            'Pepes Ikan Mas & Tahu Kuning' => '/images/nutrisi/pepes-ikan-mas-tahu.jpg',
            'Sayur Daun Katuk & Ikan Gabus' => '/images/nutrisi/sayur-katuk-ikan-gabus.jpg',
            'Sup Ayam Kampung & Jahe Hangat' => '/images/nutrisi/sup-ayam-kampung-jahe.jpg',
            'Kacang Almond Panggang & Susu Kedelai' => '/images/nutrisi/almond-susu-kedelai.jpg',
            'Sayur Bening Daun Kelor & Jagung Manis' => '/images/nutrisi/sayur-kelor-jagung.jpg',
            'Oatmeal Hangat, Biji Wijen & Pisang Raja' => '/images/nutrisi/oatmeal-wijen-pisang.jpg',
            'Bubur Tim Hati Ayam, Telur Puyuh & Labu Kuning' => '/images/nutrisi/bubur-tim-hati-labu.jpg',
            'Nasi Tim Ikan Salmon & Brokoli Cincang' => '/images/nutrisi/nasi-tim-salmon-brokoli.jpg',
            'Sup Bola Daging Cincang & Wortel' => '/images/nutrisi/sup-bola-daging-wortel.jpg',
            'Telur Orak-Arik Tahu Sutra & Tomat Segar' => '/images/nutrisi/telur-orak-arik-tahu-tomat.jpg',
            'Perkedel Daging Sapi & Kentang' => '/images/nutrisi/perkedel-daging-kentang.jpg',
            'Puding Buah Naga & Susu UHT' => '/images/nutrisi/puding-buah-naga-susu.jpg',
        ];

        foreach ($mapping as $prefix => $localFoto) {
            DB::table('informasi_nutrisis')
                ->where('nama_bahan_menu', 'like', $prefix . '%')
                ->update(['foto' => $localFoto]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        //
    }
};
