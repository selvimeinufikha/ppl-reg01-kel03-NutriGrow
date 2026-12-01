<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RiwayatTumbuhKembang extends Model
{
    use HasFactory;

    protected $table = 'riwayat_tumbuh_kembang';

    protected $fillable = [
        'anak_id',
        'nakes_id',
        'tanggal_pemeriksaan',
        'usia_bulan',
        'berat_badan',
        'tinggi_badan',
        'lingkar_kepala',
        'lingkar_lengan_atas',
        'z_score_bb_u',
        'z_score_tb_u',
        'z_score_bb_tb',
        'status_pertumbuhan',
        'status_type',
        'catatan_klinis',
        'nama_nakes',
        'faskes_pemeriksa',
        'kpsp_status',
        'imunisasi',
        'vitamin_a',
        'obat_cacing',
        'tgl_kontrol_berikutnya',
        'waktu_kontrol_berikutnya',
        'jenis_layanan_berikutnya',
        'rencana_imunisasi',
    ];

    protected $casts = [
        'tanggal_pemeriksaan' => 'date',
        'tgl_kontrol_berikutnya' => 'date',
        'berat_badan' => 'float',
        'tinggi_badan' => 'float',
        'lingkar_kepala' => 'float',
        'lingkar_lengan_atas' => 'float',
    ];

    public function anak()
    {
        return $this->belongsTo(Anak::class, 'anak_id');
    }

    public function nakes()
    {
        return $this->belongsTo(User::class, 'nakes_id');
    }

    /**
     * Nama posyandu/faskes pencatat pengukuran anak ini.
     */
    public function getFaskesLabelAttribute(): string
    {
        return trim((string) ($this->faskes_pemeriksa ?: ($this->nakes?->faskes_name ?? ''))) ?: '-';
    }

    /**
     * Cek apakah pengguna (nakes) berwenang mengubah/menghapus data pengukuran ini.
     * Hanya nakes dari unit posyandu/faskes yang sama yang dapat edit/hapus.
     */
    public function canBeModifiedBy(?User $user): bool
    {
        if (!$user) {
            return false;
        }
        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            return false;
        }

        $recordFaskes = strtolower(trim((string) ($this->faskes_pemeriksa ?: ($this->nakes?->faskes_name ?? ''))));
        $userFaskes = strtolower(trim((string) ($user->faskes_name ?? '')));

        if ($recordFaskes !== '' && $userFaskes !== '') {
            return $recordFaskes === $userFaskes;
        }

        if (!empty($this->nakes_id)) {
            return (int) $this->nakes_id === (int) $user->id;
        }

        $recordNakesName = strtolower(trim((string) ($this->nama_nakes ?? '')));
        $userName = strtolower(trim((string) ($user->name ?? '')));
        return $recordNakesName !== '' && $recordNakesName === $userName;
    }
}
