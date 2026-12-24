<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\NotifikasiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

class AuthController extends Controller
{
    /**
     * Tampilkan halaman pendaftaran akun baru (Register).
     */
    public function showRegister()
    {
        if (view()->exists('HalamanLogin.auth')) {
            return view('HalamanLogin.auth', ['initialMode' => 'register']);
        }

        return view('HalamanLogin.register', ['initialMode' => 'register']);
    }

    /**
     * Proses pendaftaran akun baru & simpan ke database.
     * Jika pasien sudah pernah dicatat oleh Tenaga Kesehatan sebelum mendaftar (cocok Email atau NIK),
     * klaim akun pra-daftar tersebut agar seluruh riwayat pemeriksaan otomatis terhubung.
     */
    public function register(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'min:3'],
            'email' => ['required', 'string', 'email', 'max:255'],
            'nik' => ['nullable', 'string', 'max:20'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'terms' => ['accepted'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama lengkap minimal 3 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi harus minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'terms.accepted' => 'Anda harus menyetujui Syarat & Ketentuan serta Kebijakan Privasi NutriGrow.',
        ]);

        $email = strtolower(trim($validated['email']));
        $nik = trim((string) ($validated['nik'] ?? ''));

        $existingByEmail = User::where('email', $email)->first();
        if ($existingByEmail && ($existingByEmail->is_registered ?? true)) {
            return back()->withErrors([
                'email' => 'Email ini sudah terdaftar di sistem. Gunakan email lain atau masuk ke akun Anda.',
            ])->withInput($request->except('password', 'password_confirmation'));
        }

        $existingByNik = $nik !== '' ? User::where('nik', $nik)->first() : null;
        if ($existingByNik && ($existingByNik->is_registered ?? true)) {
            return back()->withErrors([
                'nik' => 'NIK ini sudah terdaftar pada akun aktif lain.',
            ])->withInput($request->except('password', 'password_confirmation'));
        }

        if ($existingByEmail && $existingByNik && $existingByEmail->id !== $existingByNik->id) {
            return back()->withErrors([
                'nik' => 'Email dan NIK merujuk ke data pasien yang berbeda. Silakan periksa kembali atau hubungi Posyandu/Faskes.',
            ])->withInput($request->except('password', 'password_confirmation'));
        }

        $unclaimedPatient = $existingByEmail ?: $existingByNik;
        $claimedFromFaskes = false;

        if ($unclaimedPatient && !($unclaimedPatient->is_registered ?? true) && in_array($unclaimedPatient->role, ['user', null], true)) {
            $unclaimedPatient->update([
                'name' => trim($validated['name']) ?: $unclaimedPatient->name,
                'email' => $email,
                'password' => Hash::make($validated['password']),
                'nik' => $nik !== '' ? $nik : $unclaimedPatient->nik,
                'role' => 'user',
                'status' => 'active',
                'is_registered' => true,
                'registered_at' => now(),
            ]);

            $user = $unclaimedPatient->fresh();
            $claimedFromFaskes = true;

            try {
                if (Schema::hasTable('notifikasis')) {
                    NotifikasiService::sinkronkanNotifikasiJadwalKontrolUntukUser((int) $user->id);
                    NotifikasiService::sinkronkanNotifikasiRisikoStuntingUntukUser((int) $user->id);
                }
            } catch (\Throwable $e) {
                // Abaikan jika sinkronisasi notifikasi belum tersedia
            }
        } else {
            $user = User::create([
                'name' => trim($validated['name']),
                'email' => $email,
                'nik' => $nik !== '' ? $nik : null,
                'password' => Hash::make($validated['password']),
                'role' => 'user',
                'status' => 'active',
                'is_registered' => true,
                'registered_at' => now(),
            ]);
        }

        // Login otomatis setelah berhasil mendaftar
        Auth::login($user);

        $flashMessage = $claimedFromFaskes
            ? 'Selamat datang di NutriGrow, ' . $user->name . '! Akun Anda berhasil didaftarkan dan riwayat pemeriksaan dari Faskes sudah otomatis terhubung.'
            : 'Selamat datang di NutriGrow, ' . $user->name . '! Akun Anda berhasil dibuat dan tersimpan aman di database.';

        session()->flash('success_register', $flashMessage);

        if (view()->exists('DashboardPengguna.index')) {
            return redirect()->route('dashboard.pengguna');
        }

        return redirect()->route('register')->with('success_modal', [
            'name' => $user->name,
            'email' => $user->email,
            'created_at' => $user->created_at->format('d M Y, H:i') . ' WIB',
        ]);
    }

    /**
     * API endpoint untuk validasi keunikan email secara real-time via AJAX.
     */
    public function checkEmail(Request $request)
    {
        $email = strtolower(trim($request->input('email', $request->query('email', ''))));

        if (empty($email)) {
            return response()->json([
                'status' => 'empty',
                'exists' => false,
                'available' => false,
                'message' => 'Email belum diisi.',
            ]);
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return response()->json([
                'status' => 'invalid',
                'exists' => false,
                'available' => false,
                'message' => 'Format email belum lengkap.',
            ]);
        }

        $matched = User::where('email', $email)->first();
        $existsRegistered = $matched && ($matched->is_registered ?? true);
        $isPreRegistered = $matched && !($matched->is_registered ?? true);

        return response()->json([
            'status' => 'ok',
            'email' => $email,
            'exists' => $existsRegistered,
            'available' => !$existsRegistered,
            'message' => $existsRegistered
                ? 'Email ini sudah terdaftar. Silakan gunakan email lain atau masuk ke akun Anda.'
                : ($isPreRegistered
                    ? 'Email tercatat pada data pasien faskes dan siap dihubungkan ke akun baru Anda.'
                    : 'Email tersedia dan dapat digunakan.'),
        ]);
    }

    /**
     * Tampilkan halaman login.
     */
    public function showLogin()
    {
        if (view()->exists('HalamanLogin.auth')) {
            return view('HalamanLogin.auth', ['initialMode' => 'login']);
        }

        return view('HalamanLogin.login', ['initialMode' => 'login']);
    }

    /**
     * Proses autentikasi login pengguna.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $remember = $request->boolean('remember');

        $preRegCheck = User::where('email', strtolower(trim($credentials['email'])))->first();
        if ($preRegCheck && !($preRegCheck->is_registered ?? true)) {
            return back()->withErrors([
                'login_error' => 'Data Anda telah dicatat oleh Posyandu/Faskes namun belum memiliki akun aktif. Silakan daftar terlebih dahulu melalui menu Daftar Akun.',
            ])->withInput($request->only('email'));
        }

        if (Auth::attempt($credentials, $remember)) {
            $request->session()->regenerate();

            /** @var \App\Models\User $authUser */
            $authUser = Auth::user();

            // Validasi status akun (PBI-029)
            if (($authUser->status ?? 'active') === 'inactive') {
                Auth::logout();
                $request->session()->invalidate();
                $request->session()->regenerateToken();

                return back()->withErrors([
                    'login_error' => 'Akun Anda dinonaktifkan oleh administrator. Silakan hubungi pusat layanan.',
                ])->withInput($request->only('email'));
            }

            session()->flash('success_login', 'Selamat datang kembali, ' . $authUser->name . '!');

            // Redirect sesuai peran akun: Super Admin, Pegawai/Nakes, atau Pengguna
            if (method_exists($authUser, 'isSuperAdmin') && $authUser->isSuperAdmin()) {
                return redirect()->route('superadmin.dashboard');
            }

            if ($authUser->isStaffOrAdmin()) {
                return redirect()->route('admin.dashboard');
            }

            if (view()->exists('DashboardPengguna.index')) {
                return redirect()->route('dashboard.pengguna');
            }

            return redirect()->route('home');
        }

        return back()->withErrors([
            'login_error' => 'Email atau kata sandi yang Anda masukkan salah. Silakan periksa kembali.',
        ])->withInput($request->only('email', 'remember'));
    }

    /**
     * Tampilkan halaman permohonan Lupa Password.
     */
    public function showForgotPassword()
    {
        if (view()->exists('HalamanLogin.forgot-password')) {
            return view('HalamanLogin.forgot-password');
        }

        return view('HalamanLogin.forgot-password');
    }

    /**
     * Proses pengajuan link reset kata sandi & simpan token ke database.
     */
    public function sendResetLink(Request $request)
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $email = strtolower(trim($request->email));
        $user = User::where('email', $email)->first();

        if (!$user) {
            return back()->withErrors([
                'email' => 'Alamat email ini tidak terdaftar di sistem NutriGrow. Silakan periksa kembali.',
            ])->withInput();
        }

        // Generate token aman 64 karakter
        $token = Str::random(64);

        // Simpan / perbarui token di tabel password_reset_tokens
        DB::table('password_reset_tokens')->updateOrInsert(
            ['email' => $email],
            [
                'token' => Hash::make($token),
                'created_at' => now(),
            ]
        );

        $resetUrl = route('password.reset', ['token' => $token, 'email' => $email]);

        // Simpan modal sukses berisi data & link aktivasi prototipe
        return back()->with('reset_modal', [
            'name' => $user->name,
            'email' => $email,
            'token' => $token,
            'reset_url' => $resetUrl,
            'created_at' => now()->format('d M Y, H:i') . ' WIB',
        ]);
    }

    /**
     * Tampilkan halaman pengaturan ulang kata sandi (Reset Password).
     */
    public function showResetPassword(Request $request, $token)
    {
        $email = $request->query('email', '');
        $isInvalid = false;

        if ($token === 'demo' || $token === 'simulator') {
            $email = $email ?: 'ibu.anita@nutrigrow.id';
        } else {
            // Verifikasi keberadaan token di database
            $record = DB::table('password_reset_tokens')->where('email', $email)->first();

            if (!$record || !Hash::check($token, $record->token)) {
                $isInvalid = true;
            }
        }

        return view('HalamanLogin.reset-password', [
            'token' => $token,
            'email' => $email,
            'isInvalid' => $isInvalid,
        ]);
    }

    /**
     * Simpan kata sandi baru ke database & hapus token yang telah digunakan.
     */
    public function resetPassword(Request $request)
    {
        $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $email = strtolower(trim($request->email));

        // Dukungan mode simulasi / demo
        if ($request->token === 'simulator' || $request->token === 'demo') {
            $user = User::firstOrCreate(
                ['email' => $email],
                ['name' => 'Pengguna NutriGrow', 'password' => $request->password]
            );
            $user->password = $request->password;
            $user->save();

            return redirect()->route('login')->with('success_reset', 'Kata sandi Anda berhasil diperbarui! Silakan masuk dengan kata sandi baru Anda.');
        }

        $record = DB::table('password_reset_tokens')->where('email', $email)->first();

        if (!$record || !Hash::check($request->token, $record->token)) {
            return back()->withErrors([
                'email' => 'Token reset kata sandi tidak valid atau telah kedaluwarsa.',
            ]);
        }

        // Update password pengguna di tabel users
        $user = User::where('email', $email)->first();
        if ($user) {
            $user->password = $request->password; // Otomatis di-hash oleh casts User
            $user->save();
        }

        // Hapus token yang sudah dipakai dari password_reset_tokens
        DB::table('password_reset_tokens')->where('email', $email)->delete();

        return redirect()->route('login')->with('success_reset', 'Kata sandi Anda berhasil diperbarui! Silakan masuk dengan kata sandi baru Anda.');
    }

    /**
     * Logout pengguna.
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')->with('success', 'Anda telah berhasil keluar.');
    }
}
