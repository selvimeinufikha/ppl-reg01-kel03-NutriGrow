<?php

namespace App\Http\Controllers;

use App\Models\Kehamilan;
use App\Models\Pasangan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class PasanganController extends Controller
{
    /**
     * Tampilkan daftar data pasangan milik pengguna.
     */
    public function index()
    {
        $user = Auth::user();
        $pasangans = Pasangan::where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        $kehamilanAktif = Kehamilan::where('user_id', $user->id)
            ->latest()
            ->first();

        return view('DataPasangan.index', compact('pasangans', 'kehamilanAktif', 'user'));
    }

    /**
     * Tampilkan form tambah data pasangan.
     */
    public function create()
    {
        if (Pasangan::where('user_id', Auth::id())->exists()) {
            return redirect()->route('pasangan.index')
                ->with('info', 'Data pasangan sudah dilengkapi. Anda hanya dapat mengisi satu data pasangan.');
        }

        return view('DataPasangan.create');
    }

    /**
     * Simpan data pasangan baru.
     * Acceptance Criteria:
     * - Pengguna mengisi nama, tanggal lahir, pekerjaan, golongan darah, dan status pasangan.
     * - Isian wajib yang kosong atau tidak valid ditolak dengan pesan kesalahan.
     */
    public function store(Request $request)
    {
        if (Pasangan::where('user_id', Auth::id())->exists()) {
            return redirect()->route('pasangan.index')
                ->with('info', 'Data pasangan sudah terisi. Satu akun hanya dapat memiliki satu data pasangan.');
        }

        $validated = $request->validate([
            'nama'             => 'required|string|max:255',
            'tanggal_lahir'    => 'required|date|before:today',
            'pekerjaan'        => 'nullable|string|max:255',
            'golongan_darah'   => 'nullable|in:A,B,AB,O',
            'no_telepon'       => 'nullable|string|max:20',
            'nik'              => 'nullable|string|max:20',
            'alamat'           => 'nullable|string|max:500',
            'status_pasangan'  => 'nullable|in:suami,istri,calon_suami,calon_istri',
        ], [
            'nama.required'            => 'Nama pasangan wajib diisi.',
            'nama.max'                 => 'Nama pasangan maksimal 255 karakter.',
            'tanggal_lahir.required'   => 'Tanggal lahir wajib diisi.',
            'tanggal_lahir.date'       => 'Format tanggal lahir tidak valid.',
            'tanggal_lahir.before'     => 'Tanggal lahir harus sebelum hari ini.',
            'pekerjaan.max'            => 'Pekerjaan maksimal 255 karakter.',
            'golongan_darah.in'        => 'Golongan darah harus A, B, AB, atau O.',
            'no_telepon.max'           => 'No. telepon maksimal 20 karakter.',
            'nik.max'                  => 'NIK maksimal 20 karakter.',
            'alamat.max'               => 'Alamat maksimal 500 karakter.',
            'status_pasangan.in'       => 'Status pasangan tidak valid.',
        ]);

        $hubunganMap = [
            'suami'       => 'Ayah / Calon Ayah',
            'istri'       => 'Istri',
            'calon_suami' => 'Calon Suami',
            'calon_istri' => 'Calon Istri',
        ];

        $validated['user_id'] = Auth::id();
        $validated['nama'] = trim($validated['nama']);
        $validated['status_pasangan'] = !empty($validated['status_pasangan']) ? $validated['status_pasangan'] : 'suami';
        $validated['nama_lengkap'] = $validated['nama'];
        $validated['pekerjaan'] = isset($validated['pekerjaan']) ? (trim($validated['pekerjaan']) ?: null) : null;
        $validated['no_telepon'] = isset($validated['no_telepon']) ? (trim($validated['no_telepon']) ?: null) : null;
        $validated['nik'] = isset($validated['nik']) ? (trim($validated['nik']) ?: null) : null;
        $validated['alamat'] = isset($validated['alamat']) ? (trim($validated['alamat']) ?: null) : null;
        $validated['hubungan'] = $hubunganMap[$validated['status_pasangan']] ?? 'Ayah / Calon Ayah';

        Pasangan::create($validated);

        return redirect()->route('pasangan.index')
            ->with('success', 'Data pasangan berhasil ditambahkan!');
    }

    /**
     * Lengkapi atau perbarui data profil Ibu pada halaman Data Pasangan.
     * Menyinkronkan langsung data ibu ke tabel users (Profil Pengguna).
     */
    public function updateIbu(Request $request)
    {
        $user = Auth::user();

        $validated = $request->validate([
            'name'           => 'required|string|max:255',
            'tanggal_lahir'  => 'nullable|date|before:today',
            'golongan_darah' => 'nullable|in:A,B,AB,O',
            'pekerjaan'      => 'nullable|string|max:120',
            'nik'            => 'nullable|string|max:20|unique:users,nik,' . $user->id,
            'no_kia'         => 'nullable|string|max:30',
            'no_telepon'     => 'nullable|string|max:20',
            'alamat'         => 'nullable|string|max:500',
        ], [
            'name.required'          => 'Nama lengkap ibu wajib diisi.',
            'tanggal_lahir.date'     => 'Format tanggal lahir ibu tidak valid.',
            'tanggal_lahir.before'   => 'Tanggal lahir ibu harus sebelum hari ini.',
            'golongan_darah.in'      => 'Golongan darah harus A, B, AB, atau O.',
            'nik.unique'             => 'NIK tersebut sudah terdaftar pada akun lain.',
        ]);

        $user->update([
            'name'           => trim($validated['name']),
            'tanggal_lahir'  => $validated['tanggal_lahir'] ?: null,
            'golongan_darah' => $validated['golongan_darah'] ?: null,
            'pekerjaan'      => isset($validated['pekerjaan']) ? (trim($validated['pekerjaan']) ?: null) : null,
            'nik'            => isset($validated['nik']) ? (trim($validated['nik']) ?: null) : null,
            'no_kia'         => isset($validated['no_kia']) ? (trim($validated['no_kia']) ?: null) : null,
            'no_telepon'     => isset($validated['no_telepon']) ? (trim($validated['no_telepon']) ?: null) : null,
            'alamat'         => isset($validated['alamat']) ? (trim($validated['alamat']) ?: null) : null,
        ]);

        return redirect()->route('pasangan.index')
            ->with('success', 'Data ibu berhasil dilengkapi dan tersinkron ke profil!');
    }

    /**
     * Tampilkan detail data pasangan.
     * Acceptance Criteria: Hanya dapat melihat data pasangan milik akun sendiri.
     */
    public function show(int $id)
    {
        $pasangan = Pasangan::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        return view('DataPasangan.show', compact('pasangan'));
    }

    /**
     * Tampilkan formulir ubah data pasangan.
     * Acceptance Criteria: Hanya dapat mengubah data pasangan milik akun sendiri.
     */
    public function edit(int $id)
    {
        $pasangan = Pasangan::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        return view('DataPasangan.edit', compact('pasangan'));
    }

    /**
     * Simpan pembaruan data pasangan.
     * Acceptance Criteria:
     * - Hanya data milik akun sendiri yang dapat diperbarui.
     * - Perubahan yang disimpan langsung tampil pada daftar.
     */
    public function update(Request $request, int $id)
    {
        $pasangan = Pasangan::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $validated = $request->validate([
            'nama'             => 'required|string|max:255',
            'tanggal_lahir'    => 'required|date|before:today',
            'pekerjaan'        => 'nullable|string|max:255',
            'golongan_darah'   => 'nullable|in:A,B,AB,O',
            'no_telepon'       => 'nullable|string|max:20',
            'nik'              => 'nullable|string|max:20',
            'alamat'           => 'nullable|string|max:500',
            'status_pasangan'  => 'nullable|in:suami,istri,calon_suami,calon_istri',
        ], [
            'nama.required'            => 'Nama pasangan wajib diisi.',
            'nama.max'                 => 'Nama pasangan maksimal 255 karakter.',
            'tanggal_lahir.required'   => 'Tanggal lahir wajib diisi.',
            'tanggal_lahir.date'       => 'Format tanggal lahir tidak valid.',
            'tanggal_lahir.before'     => 'Tanggal lahir harus sebelum hari ini.',
            'pekerjaan.max'            => 'Pekerjaan maksimal 255 karakter.',
            'golongan_darah.in'        => 'Golongan darah harus A, B, AB, atau O.',
            'no_telepon.max'           => 'No. telepon maksimal 20 karakter.',
            'nik.max'                  => 'NIK maksimal 20 karakter.',
            'alamat.max'               => 'Alamat maksimal 500 karakter.',
            'status_pasangan.in'       => 'Status pasangan tidak valid.',
        ]);

        $hubunganMap = [
            'suami'       => 'Ayah / Calon Ayah',
            'istri'       => 'Istri',
            'calon_suami' => 'Calon Suami',
            'calon_istri' => 'Calon Istri',
        ];

        $validated['nama'] = trim($validated['nama']);
        $validated['status_pasangan'] = !empty($validated['status_pasangan']) ? $validated['status_pasangan'] : ($pasangan->status_pasangan ?: 'suami');
        $validated['nama_lengkap'] = $validated['nama'];
        $validated['pekerjaan'] = isset($validated['pekerjaan']) ? (trim($validated['pekerjaan']) ?: null) : null;
        $validated['no_telepon'] = isset($validated['no_telepon']) ? (trim($validated['no_telepon']) ?: null) : null;
        $validated['nik'] = isset($validated['nik']) ? (trim($validated['nik']) ?: null) : null;
        $validated['alamat'] = isset($validated['alamat']) ? (trim($validated['alamat']) ?: null) : null;
        $validated['hubungan'] = $hubunganMap[$validated['status_pasangan']] ?? 'Ayah / Calon Ayah';

        $pasangan->update($validated);

        return redirect()->route('pasangan.index')
            ->with('success', 'Data pasangan berhasil diperbarui!');
    }

    /**
     * Hapus data pasangan.
     * Acceptance Criteria:
     * - Hanya data milik akun sendiri yang dapat dihapus.
     */
    public function destroy(int $id)
    {
        $pasangan = Pasangan::where('id', $id)
            ->where('user_id', Auth::id())
            ->firstOrFail();

        $nama = $pasangan->nama;
        $pasangan->delete();

        return redirect()->route('pasangan.index')
            ->with('success', "Data pasangan '{$nama}' berhasil dihapus!");
    }
}
