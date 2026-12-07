<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\CampusDomain;
use App\Mail\OtpVerificationMail;
use App\Mail\PasswordResetOtpMail;
use App\Services\PendingAccountCleanupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Facades\Socialite;

class AuthController extends Controller
{
    /**
     * Tampilkan formulir masuk (Login).
     */
    public function showLogin()
    {
        if (Auth::check()) {
            return $this->redirectAfterAuth(Auth::user());
        }

        $initialMode = old('mode', 'login');
        $campusDomains = CampusDomain::where('is_active', true)->get();

        return view('auth.auth', compact('initialMode', 'campusDomains'));
    }

    /**
     * Tampilkan formulir pendaftaran (Register).
     */
    public function showRegister()
    {
        if (Auth::check()) {
            return $this->redirectAfterAuth(Auth::user());
        }

        $initialMode = old('mode', 'register');
        $campusDomains = CampusDomain::where('is_active', true)->get();

        return view('auth.auth', compact('initialMode', 'campusDomains'));
    }

    /**
     * Proses autentikasi masuk (Login) dengan anti-spam & verifikasi status akun.
     */
    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email:filter'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
        ]);

        $email = strtolower(trim($credentials['email']));
        $credentials['email'] = $email;

        $throttleKey = 'login:' . Str::transliterate($email . '|' . $request->ip());
        $ipThrottleKey = 'login-ip:' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5) || RateLimiter::tooManyAttempts($ipThrottleKey, 15)) {
            $seconds = max(
                RateLimiter::availableIn($throttleKey),
                RateLimiter::availableIn($ipThrottleKey),
                1
            );
            $limitMsg = "Terlalu banyak percobaan masuk. Demi keamanan akun, tunggu {$seconds} detik sebelum mencoba kembali.";

            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'too_many_attempts',
                    'message' => $limitMsg,
                    'retry_after' => $seconds,
                ], 429);
            }

            return redirect()->route('login')
                ->withInput(['mode' => 'login', 'email' => $email])
                ->withErrors(['email' => $limitMsg]);
        }

        // Cek apakah akun masih pending > 24 jam sebelum mencoba login
        $existingUser = User::where('email', $email)->first();

        if ($existingUser && PendingAccountCleanupService::isExpiredPending($existingUser)) {
            PendingAccountCleanupService::purgeExpiredUser($existingUser);
            $expiredMsg = "Masa verifikasi KTM akun {$email} telah melewati 1x24 jam dan akun dihapus otomatis. Perintah daftar ulang telah dikirim ke email Anda.";

            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'pending_expired',
                    'message' => $expiredMsg,
                    'redirect' => route('register'),
                ], 403);
            }

            return redirect()->route('register')
                ->withInput(['mode' => 'register', 'email' => $email])
                ->with('error', $expiredMsg);
        }

        $remember = $request->boolean('remember');

        if (!Auth::attempt($credentials, $remember)) {
            RateLimiter::hit($throttleKey, 60);
            RateLimiter::hit($ipThrottleKey, 60);

            if (! $existingUser) {
                $failField = 'email';
                $failMsg = 'Alamat email tersebut belum terdaftar di Lungsur.in. Silakan periksa kembali atau buat akun baru.';
            } else {
                $remaining = max(0, 5 - RateLimiter::attempts($throttleKey));
                $failField = 'password';
                $failMsg = $remaining > 0
                    ? "Kata sandi yang Anda masukkan salah. Sisa percobaan sebelum pembatasan: {$remaining} kali."
                    : 'Kata sandi salah dan batas percobaan tercapai. Silakan tunggu 60 detik sebelum mencoba lagi.';
            }

            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $failMsg,
                    'errors' => [$failField => [$failMsg]],
                ], 401);
            }

            return redirect()->route('login')
                ->withInput(['mode' => 'login', 'email' => $email])
                ->withErrors([$failField => $failMsg]);
        }

        RateLimiter::clear($throttleKey);
        RateLimiter::clear($ipThrottleKey);

        $user = Auth::user();

        // 1. Cek apakah akun diblokir/ditangguhkan
        $user->refreshBanStatus();

        if (in_array($user->status, ['suspended', 'banned'], true)) {
            if ($user->status === 'banned') {
                $errorMsg = 'Akun Anda diblokir secara permanen karena pelanggaran ketentuan platform.';
            } else {
                $expiresAt = $user->ban_expires_at?->timezone('Asia/Jakarta');

                $errorMsg = 'Akun Anda sedang diblokir sementara karena pelanggaran ketentuan platform.';

                if ($expiresAt) {
                    $errorMsg .= ' Masa pemblokiran berakhir pada '
                        . $expiresAt->translatedFormat('d F Y, H:i')
                        . ' WIB.';
                }
            }

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'account_banned',
                    'message' => $errorMsg,
                ], 403);
            }

            return redirect()->route('login')
                ->withInput(['mode' => 'login', 'email' => $email])
                ->with('error', $errorMsg);
        }

        // 2. Cek apakah pendaftar email umum masih menunggu verifikasi KTM oleh admin
        if ($user->verification_status === 'pending') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $pendingMsg = 'Akun Anda sedang dalam proses verifikasi berkas KTM oleh administrator. Mohon tunggu maksimal 1x24 jam.';

            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'pending_verification',
                    'message' => $pendingMsg,
                ], 403);
            }

            return redirect()->route('login')
                ->withInput(['mode' => 'login', 'email' => $email])
                ->with('warning', $pendingMsg);
        }

        // 3. Cek apakah verifikasi KTM ditolak oleh admin
        if ($user->verification_status === 'rejected') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $reason = $user->rejection_reason ?? 'Foto KTM buram atau tidak sesuai identitas.';
            $rejectedMsg = 'Verifikasi KTM Anda ditolak admin: ' . $reason;

            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'rejected',
                    'message' => $rejectedMsg,
                    'rejection_reason' => $reason,
                ], 403);
            }

            return redirect()->route('login')
                ->withInput(['mode' => 'login', 'email' => $email])
                ->with('error', $rejectedMsg);
        }

        // Akun aktif
        $request->session()->regenerate();

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Login berhasil.',
                'user' => $user,
                'redirect' => $user->role === 'admin'
                    ? route('admin.dashboard')
                    : ($request->session()->pull('url.intended') ?? route('dashboard')),
            ]);
        }

        return $this->redirectAfterAuth($user)
            ->with('success', 'Selamat datang kembali, ' . $user->name . '!');
    }

    /**
     * Proses pendaftaran akun baru (Register) dengan alur ganda kampus vs KTM.
     */
    public function register(Request $request)
    {
        $normalizedEmail = strtolower(trim((string) $request->input('email', '')));
        if ($normalizedEmail !== '') {
            $request->merge(['email' => $normalizedEmail]);

            $existingAccount = User::withTrashed()
                ->whereRaw('LOWER(email) = ?', [$normalizedEmail])
                ->first();

            if ($existingAccount) {
                if (PendingAccountCleanupService::isExpiredPending($existingAccount)) {
                    PendingAccountCleanupService::purgeExpiredUser($existingAccount);
                } elseif ($existingAccount->verification_status === 'rejected' || $existingAccount->trashed()) {
                    if (! empty($existingAccount->ktm_image_path)) {
                        if (Storage::disk('local')->exists($existingAccount->ktm_image_path)) {
                            Storage::disk('local')->delete($existingAccount->ktm_image_path);
                        }
                        if (Storage::disk('public')->exists($existingAccount->ktm_image_path)) {
                            Storage::disk('public')->delete($existingAccount->ktm_image_path);
                        }
                    }
                    $existingAccount->forceDelete();
                }
            }
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'string', 'email:filter', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'campus' => ['required', 'string', 'max:150'],
            'custom_campus' => ['nullable', 'required_if:campus,Lainnya', 'string', 'max:150'],
            'ktm_file' => ['nullable', 'image', 'mimes:jpeg,jpg,png', 'max:2048'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar sebelumnya.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'campus.required' => 'Asal kampus wajib dipilih/diisi.',
            'custom_campus.required_if' => 'Nama kampus wajib diisi jika memilih Kampus Lainnya.',
            'ktm_file.image' => 'Berkas KTM harus berupa gambar (JPG/PNG).',
            'ktm_file.max' => 'Ukuran berkas KTM maksimal 2 MB.',
        ]);

        if ($validated['campus'] === 'Lainnya') {
            $validated['campus'] = trim((string) $validated['custom_campus']);
        }

        // Cek domain email
        $emailParts = explode('@', $validated['email']);
        $domain = strtolower($emailParts[1] ?? '');

        // Verifikasi apakah domain cocok dengan whitelist kampus Malang
        $matchedCampus = CampusDomain::where('is_active', true)
            ->where(function ($query) use ($domain) {
                $query->where('domain_name', $domain)
                      ->orWhereRaw('? LIKE CONCAT(\'%.\', domain_name)', [$domain]);
            })
            ->first();

        // 1. Jika domain email kampus milik Kampus A, tapi user memilih Kampus B -> TOLAK!
        if ($matchedCampus && strcasecmp($matchedCampus->campus_name, $validated['campus']) !== 0) {
            $mismatchMsg = "Domain email @{$domain} adalah milik {$matchedCampus->campus_name}, tidak sesuai dengan kampus {$validated['campus']} yang Anda pilih.";

            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $mismatchMsg,
                ], 422);
            }

            throw ValidationException::withMessages([
                'campus' => $mismatchMsg,
                'email' => $mismatchMsg,
            ]);
        }

        // 2. Jika user memilih kampus yang memiliki domain resmi, tapi email kampus (.ac.id) milik institusi lain -> TOLAK!
        $selectedCampusDomain = CampusDomain::where('is_active', true)
            ->where('campus_name', $validated['campus'])
            ->first();

        if ($selectedCampusDomain && str_ends_with($domain, '.ac.id')) {
            $isDomainOfSelectedCampus = ($domain === $selectedCampusDomain->domain_name) || str_ends_with($domain, '.' . $selectedCampusDomain->domain_name);
            if (!$isDomainOfSelectedCampus) {
                $mismatchMsg = "Kampus {$validated['campus']} menggunakan domain resmi @{$selectedCampusDomain->domain_name}. Domain @{$domain} tidak sesuai.";

                if ($request->wantsJson()) {
                    return response()->json([
                        'status' => 'error',
                        'message' => $mismatchMsg,
                    ], 422);
                }

                throw ValidationException::withMessages([
                    'campus' => $mismatchMsg,
                    'email' => $mismatchMsg,
                ]);
            }
        }

        $isCampusDomain = (bool) $matchedCampus;

        // Fallback pola domain resmi kampus Indonesia (harus berakhiran .ac.id dan memilih kampus Lainnya)
        if (!$isCampusDomain && str_ends_with($domain, '.ac.id')) {
            $isCampusDomain = true;
        }

        $emailType = $isCampusDomain ? 'campus' : 'public';
        $verificationStatus = $isCampusDomain ? 'active' : 'pending';

        // A. JIKA EMAIL UMUM (GMAIL, YAHOO, DLL.):
        // Wajib unggah foto KTM terlebih dahulu!
        $ktmPath = null;
        if (!$isCampusDomain) {
            if (!$request->hasFile('ktm_file')) {
                if ($request->wantsJson()) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Pengguna dengan email umum wajib melampirkan foto Kartu Tanda Mahasiswa (KTM) aktif.',
                    ], 422);
                }

                throw ValidationException::withMessages([
                    'ktm_file' => 'Pengguna dengan email umum wajib melampirkan foto Kartu Tanda Mahasiswa (KTM) aktif.',
                ]);
            }

            // Simpan foto KTM ke private storage (disk: local)
            $ktmPath = $request->file('ktm_file')->store('ktm', 'local');
        }

        // B. KIRIM KODE OTP 6-DIGIT KE SEMUA PENDAFTAR (BAIK EMAIL KAMPUS MAUPUN EMAIL UMUM)
        // Pengguna email umum: setelah verifikasi OTP, akun berstatus pending menunggu review KTM oleh admin.
        // Pengguna email kampus: setelah verifikasi OTP, akun berstatus active dan langsung masuk ke dashboard.
        $otp = (string) random_int(100000, 999999);
        $cacheKey = 'reg_otp_' . md5(strtolower($validated['email']));

        Cache::put($cacheKey, [
            'name' => $validated['name'],
            'email' => strtolower($validated['email']),
            'email_type' => $emailType,
            'ktm_image_path' => $ktmPath,
            'verification_status' => $verificationStatus,
            'password' => Hash::make($validated['password']),
            'role' => 'buyer',
            'campus' => $validated['campus'],
            'status' => 'active',
            'otp' => $otp,
            'attempts' => 0,
            'resend_available_at' => now()->addSeconds(60)->timestamp,
        ], now()->addMinutes(10));

        $mailSent = false;
        try {
            Mail::to($validated['email'])->send(new OtpVerificationMail($validated['name'], $otp));
            $mailSent = true;
        } catch (\Throwable $e) {
            report($e);
            \Log::error('Gagal mengirim email OTP pendaftaran: ' . $e->getMessage());
        }

        \Log::info("Kode OTP Pendaftaran untuk {$validated['email']}: {$otp}");

        $responsePayload = [
            'status' => 'otp_required',
            'message' => 'Kode OTP verifikasi telah dikirimkan ke email Anda (' . $validated['email'] . ').',
            'email' => strtolower($validated['email']),
            'email_type' => $emailType,
            'resend_cooldown' => 60,
        ];

        if ($request->wantsJson()) {
            return response()->json($responsePayload, 200);
        }

        return redirect()->route('register')->with([
            'otp_required' => true,
            'otp_email' => strtolower($validated['email']),
            'info' => 'Kode OTP verifikasi telah dikirimkan ke email ' . $validated['email'] . '. Silakan periksa kotak masuk atau spam email Anda.',
        ]);
    }

    /**
     * Verifikasi kode 6-digit OTP dan selesaikan pembuatan akun pengguna.
     */
    public function verifyOtp(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email:filter'],
            'otp' => ['required', 'string', 'digits:6'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'otp.required' => 'Kode OTP 6 digit wajib dimasukkan.',
            'otp.digits' => 'Kode OTP harus berupa 6 digit angka.',
        ]);

        $cacheKey = 'reg_otp_' . md5(strtolower($validated['email']));
        $cached = Cache::get($cacheKey);

        if (!$cached) {
            // Cek apakah akun ini sudah terdaftar dan terverifikasi (mencegah false error jika ada duplikasi request/race condition)
            $alreadyRegisteredUser = User::where('email', strtolower($validated['email']))->first();
            if ($alreadyRegisteredUser && $alreadyRegisteredUser->email_verified_at) {

                // Periksa status pemblokiran sebelum login otomatis melalui OTP.
                $alreadyRegisteredUser->refreshBanStatus();

                if (in_array($alreadyRegisteredUser->status, ['suspended', 'banned'], true)) {
                    $errorMsg = $alreadyRegisteredUser->status === 'banned'
                        ? 'Akun Anda diblokir secara permanen karena pelanggaran ketentuan platform.'
                        : 'Akun Anda sedang diblokir sementara karena pelanggaran ketentuan platform.';

                    if ($request->wantsJson()) {
                        return response()->json([
                            'status' => 'account_banned',
                            'message' => $errorMsg,
                        ], 403);
                    }

                    return redirect()->route('login')->with('error', $errorMsg);
                }

                if ($alreadyRegisteredUser->email_type === 'campus') {
                    Auth::login($alreadyRegisteredUser);
                    if ($request->wantsJson()) {
                        return response()->json([
                            'status' => 'success',
                            'message' => 'Verifikasi email berhasil! Selamat datang di Lungsur.in, ' . $alreadyRegisteredUser->name . '.',
                            'redirect' => route('dashboard'),
                            'user' => $alreadyRegisteredUser,
                        ], 200);
                    }
                    return redirect()->intended(route('dashboard'))
                        ->with('success', 'Verifikasi email berhasil! Akun kampus Anda telah aktif.');
                } else {
                    if ($request->wantsJson()) {
                        return response()->json([
                            'status' => 'pending_verification',
                            'message' => 'Verifikasi email berhasil! Berkas KTM Anda sedang dalam antrean verifikasi administrator.',
                            'redirect' => route('login'),
                            'user' => $alreadyRegisteredUser,
                        ], 200);
                    }
                    return redirect()->route('login')->with('info', 'Verifikasi email berhasil! Akun Anda sedang dalam antrean verifikasi berkas KTM oleh admin (maksimal 1x24 jam).');
                }
            }

            $errorMsg = 'Sesi verifikasi OTP telah kedaluwarsa atau tidak ditemukan. Silakan kirim ulang OTP atau lakukan pendaftaran kembali.';
            if ($request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $errorMsg], 422);
            }
            return back()->with('error', $errorMsg);
        }

        // Cek jika batas percobaan terlampaui (maksimal 5 kali)
        if (($cached['attempts'] ?? 0) >= 5) {
            Cache::forget($cacheKey);
            $errorMsg = 'Anda telah melebihi batas 5 kali percobaan OTP. Sesi pendaftaran dibatalkan demi keamanan, silakan daftar ulang.';
            if ($request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $errorMsg], 422);
            }
            return back()->with('error', $errorMsg);
        }

        // Cek kecocokan kode OTP
        if ($cached['otp'] !== $validated['otp']) {
            $cached['attempts'] = ($cached['attempts'] ?? 0) + 1;
            Cache::put($cacheKey, $cached, now()->addMinutes(10));
            $remaining = 5 - $cached['attempts'];
            $errorMsg = "Kode OTP yang Anda masukkan salah. Sisa kesempatan mencoba: {$remaining} kali.";

            if ($request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $errorMsg, 'remaining_attempts' => $remaining], 422);
            }
            return back()->with('error', $errorMsg);
        }

        // OTP Valid! Simpan user resmi ke tabel database users
        $user = User::create([
            'name' => $cached['name'],
            'email' => $cached['email'],
            'email_type' => $cached['email_type'],
            'ktm_image_path' => $cached['ktm_image_path'],
            'verification_status' => $cached['verification_status'],
            'password' => $cached['password'],
            'role' => $cached['role'],
            'campus' => $cached['campus'],
            'status' => $cached['status'],
            'email_verified_at' => now(),
        ]);

        // Hapus cache OTP setelah berhasil
        Cache::forget($cacheKey);

        if ($cached['email_type'] === 'campus') {
            // Email kampus langsung login otomatis
            Auth::login($user);

            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Verifikasi email berhasil! Selamat datang di Lungsur.in, ' . $user->name . '.',
                    'redirect' => route('dashboard'),
                    'user' => $user,
                ], 200);
            }

            return redirect()->intended(route('dashboard'))
                ->with('success', 'Verifikasi email berhasil! Akun kampus Anda telah aktif.');
        } else {
            // Email umum menunggu verifikasi berkas KTM oleh admin
            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'pending_verification',
                    'message' => 'Verifikasi email berhasil! Berkas KTM Anda sedang dalam antrean verifikasi administrator.',
                    'redirect' => route('login'),
                    'user' => $user,
                ], 200);
            }

            return redirect()->route('login')->with('info', 'Verifikasi email berhasil! Akun Anda sedang dalam antrean verifikasi berkas KTM oleh administrator (maksimal 1x24 jam).');
        }
    }

    /**
     * Kirim ulang kode OTP verifikasi (dengan batas cooldown 60 detik).
     */
    public function resendOtp(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email:filter'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $cacheKey = 'reg_otp_' . md5(strtolower($validated['email']));
        $cached = Cache::get($cacheKey);

        if (!$cached) {
            $errorMsg = 'Sesi pendaftaran tidak ditemukan atau telah kedaluwarsa. Silakan lakukan pendaftaran ulang.';
            if ($request->wantsJson()) {
                return response()->json(['status' => 'error', 'message' => $errorMsg], 422);
            }
            return back()->with('error', $errorMsg);
        }

        // Cek batasan cooldown 60 detik
        if (now()->timestamp < ($cached['resend_available_at'] ?? 0)) {
            $secondsLeft = $cached['resend_available_at'] - now()->timestamp;
            $errorMsg = "Mohon tunggu {$secondsLeft} detik sebelum meminta kode OTP baru.";

            if ($request->wantsJson()) {
                return response()->json([
                    'status' => 'error',
                    'message' => $errorMsg,
                    'seconds_left' => $secondsLeft,
                ], 429);
            }
            return back()->with('warning', $errorMsg);
        }

        // Generate kode OTP baru
        $newOtp = (string) random_int(100000, 999999);
        $cached['otp'] = $newOtp;
        $cached['attempts'] = 0;
        $cached['resend_available_at'] = now()->addSeconds(60)->timestamp;

        Cache::put($cacheKey, $cached, now()->addMinutes(10));

        try {
            Mail::to($cached['email'])->send(new OtpVerificationMail($cached['name'], $newOtp));
        } catch (\Throwable $e) {
            report($e);
        }

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Kode OTP baru telah berhasil dikirimkan ke email Anda (' . $cached['email'] . ').',
                'resend_cooldown' => 60,
            ], 200);
        }

        return back()->with('success', 'Kode OTP baru telah berhasil dikirimkan ke email Anda.');
    }

    /**
     * Proses keluar sistem (Logout).
     */
    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->wantsJson()) {
            return response()->json([
                'status' => 'success',
                'message' => 'Berhasil keluar dari sistem.',
            ]);
        }

        return redirect('/')->with('info', 'Anda telah keluar dari akun.');
    }

    /**
     * Redirect pengguna ke halaman autentikasi Google OAuth.
     */
    public function redirectToGoogle()
    {
        if (empty(config('services.google.client_id')) || empty(config('services.google.client_secret'))) {
            return redirect()->route('login')->with('warning', 'Integrasi Google OAuth belum dikonfigurasi di file .env (GOOGLE_CLIENT_ID & GOOGLE_CLIENT_SECRET).');
        }

        try {
            return Socialite::driver('google')->stateless()->redirect();
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('login')->with('error', 'Gagal menghubungkan ke layanan Google: ' . $e->getMessage());
        }
    }

    /**
     * Menangani callback autentikasi dari Google OAuth.
     */
    public function handleGoogleCallback()
    {
        if (empty(config('services.google.client_id')) || empty(config('services.google.client_secret'))) {
            return redirect()->route('login')->with('warning', 'Integrasi Google OAuth belum dikonfigurasi di file .env.');
        }

        try {
            $googleUser = Socialite::driver('google')->stateless()->user();
        } catch (\Throwable $e) {
            report($e);
            return redirect()->route('login')->with('error', 'Gagal mengautentikasi akun Google: ' . $e->getMessage());
        }

        $email = strtolower(trim($googleUser->getEmail()));
        if (empty($email)) {
            return redirect()->route('login')->with('error', 'Akun Google Anda tidak memiliki alamat email yang valid.');
        }

        // Tentukan apakah domain email adalah email kampus terdaftar / berakhiran .ac.id
        $domain = explode('@', $email)[1] ?? '';
        $campusDomain = CampusDomain::where('is_active', true)->get()->first(function ($cd) use ($domain) {
            return $domain === $cd->domain_name || str_ends_with($domain, '.' . $cd->domain_name);
        });

        $isCampusDomain = (bool) $campusDomain || str_ends_with($domain, '.ac.id');
        $campusName = $campusDomain ? $campusDomain->campus_name : ($isCampusDomain ? 'Kampus Mahasiswa' : null);
        $emailType = $isCampusDomain ? 'campus' : 'public';

        $user = User::where('google_id', $googleUser->getId())
            ->orWhere('email', $email)
            ->first();

        if ($user) {
            $dirty = false;
            if (!$user->google_id) {
                $user->google_id = $googleUser->getId();
                $dirty = true;
            }
            if (!$user->avatar && $googleUser->getAvatar()) {
                $user->avatar = $googleUser->getAvatar();
                $dirty = true;
            }
            if (empty($user->email_type)) {
                $user->email_type = $emailType;
                $dirty = true;
            }
            if (empty($user->email_verified_at)) {
                $user->email_verified_at = now();
                $dirty = true;
            }
            if ($dirty) {
                $user->save();
            }
        } else {
            $verificationStatus = $isCampusDomain ? 'active' : 'pending';

            $user = User::create([
                'name' => $googleUser->getName() ?? explode('@', $email)[0],
                'email' => $email,
                'email_type' => $emailType,
                'verification_status' => $verificationStatus,
                'campus' => $campusName,
                'google_id' => $googleUser->getId(),
                'avatar' => $googleUser->getAvatar(),
                'password' => Hash::make(Str::random(32)),
                'role' => 'buyer',
                'status' => 'active',
                'email_verified_at' => now(),
            ]);
        }

        // Periksa masa berlaku ban sebelum melanjutkan login Google.
        $user->refreshBanStatus();

        if (in_array($user->status, ['suspended', 'banned'], true)) {
            $errorMsg = $user->status === 'banned'
                ? 'Akun Anda diblokir secara permanen karena pelanggaran ketentuan platform.'
                : 'Akun Anda sedang diblokir sementara karena pelanggaran ketentuan platform.';

            return redirect()->route('login')->with('error', $errorMsg);
        }

        // JIKA BUKAN EMAIL KAMPUS:
        // Wajib melengkapi verifikasi berkas KTM!
        if (!$isCampusDomain) {
            // 1. Jika belum upload berkas KTM, arahkan ke formulir unggah KTM
            if (empty($user->ktm_image_path)) {
                if ($user->verification_status !== 'pending') {
                    $user->verification_status = 'pending';
                    $user->email_type = 'public';
                    $user->save();
                }

                session(['google_ktm_user_id' => $user->id]);
                return redirect()->route('auth.google.ktm');
            }

            // 2. Jika sudah upload KTM tapi masih menunggu persetujuan admin
            if ($user->verification_status === 'pending') {
                return redirect()->route('login')->with('warning', 'Akun Google Anda (' . $user->email . ') telah terdaftar dan berkas KTM sedang dalam antrean verifikasi administrator.');
            }

            // 3. Jika ditolak admin
            if ($user->verification_status === 'rejected') {
                return redirect()->route('login')->with('error', 'Verifikasi KTM Anda ditolak admin: ' . ($user->rejection_reason ?? 'Data berkas tidak sesuai'));
            }
        }

        // JIKA EMAIL KAMPUS (.ac.id / whitelist):
        // Otomatis aktif tanpa perlu upload KTM!
        if ($isCampusDomain && $user->verification_status !== 'active') {
            $user->verification_status = 'active';
            $user->email_type = 'campus';
            $user->save();
        }

        Auth::login($user, true);
        request()->session()->regenerate();

        return $this->redirectAfterAuth($user)->with('success', 'Berhasil masuk dengan akun Google! Selamat datang, ' . $user->name . '.');
    }

    /**
     * Tampilkan formulir unggah berkas KTM untuk pendaftar Google dengan email umum.
     */
    public function showGoogleKtmForm(Request $request)
    {
        $userId = session('google_ktm_user_id');
        if (!$userId) {
            return redirect()->route('login')->with('warning', 'Sesi verifikasi tidak ditemukan. Silakan login dengan Google terlebih dahulu.');
        }

        $user = User::find($userId);
        if (!$user) {
            return redirect()->route('login');
        }

        // Periksa status pemblokiran sebelum melanjutkan proses Google KTM.
        $user->refreshBanStatus();

        if (in_array($user->status, ['suspended', 'banned'], true)) {
            session()->forget('google_ktm_user_id');

            $errorMsg = $user->status === 'banned'
                ? 'Akun Anda diblokir secara permanen karena pelanggaran ketentuan platform.'
                : 'Akun Anda sedang diblokir sementara karena pelanggaran ketentuan platform.';

            return redirect()->route('login')->with('error', $errorMsg);
        }

        // Cek domain email user
        $emailParts = explode('@', $user->email);
        $domain = strtolower($emailParts[1] ?? '');
        $campusDomain = CampusDomain::where('is_active', true)->get()->first(function ($cd) use ($domain) {
            return $domain === $cd->domain_name || str_ends_with($domain, '.' . $cd->domain_name);
        });
        $isCampusDomain = (bool) $campusDomain || str_ends_with($domain, '.ac.id');

        // Jika akun email kampus, langsung login tanpa perlu unggah KTM
        if ($isCampusDomain) {
            session()->forget('google_ktm_user_id');
            if ($user->verification_status !== 'active') {
                $user->verification_status = 'active';
                $user->email_type = 'campus';
                $user->save();
            }
            Auth::login($user, true);
            return redirect()->route('dashboard')->with('success', 'Selamat datang! Akun email kampus Anda telah otomatis aktif.');
        }

        // Jika sudah upload KTM dan masih pending
        if (!empty($user->ktm_image_path) && $user->verification_status === 'pending') {
            session()->forget('google_ktm_user_id');
            return redirect()->route('login')->with('warning', 'Berkas KTM Anda telah diterima dan sedang dalam antrean verifikasi administrator.');
        }

        $campusList = CampusDomain::where('is_active', true)->orderBy('campus_name')->get();

        return view('auth.google_ktm', compact('user', 'campusList'));
    }

    /**
     * Simpan berkas KTM dan data profil untuk pendaftar Google email umum.
     */
    public function submitGoogleKtm(Request $request)
    {
        $userId = session('google_ktm_user_id');
        if (!$userId) {
            return redirect()->route('login')->with('error', 'Sesi verifikasi telah kedaluwarsa. Silakan login kembali dengan Google.');
        }

        $user = User::findOrFail($userId);

        // Periksa status pemblokiran sebelum menerima berkas KTM.
        $user->refreshBanStatus();

        if (in_array($user->status, ['suspended', 'banned'], true)) {
            session()->forget('google_ktm_user_id');

            $errorMsg = $user->status === 'banned'
                ? 'Akun Anda diblokir secara permanen karena pelanggaran ketentuan platform.'
                : 'Akun Anda sedang diblokir sementara karena pelanggaran ketentuan platform.';

            return redirect()->route('login')->with('error', $errorMsg);
        }

        $validated = $request->validate([
            'campus' => ['required', 'string', 'max:150'],
            'custom_campus' => ['nullable', 'required_if:campus,Lainnya', 'string', 'max:150'],
            'nim' => ['required', 'string', 'max:30'],
            'ktm_file' => ['required', 'image', 'mimes:jpeg,jpg,png', 'max:2048'],
        ], [
            'campus.required' => 'Asal perguruan tinggi / kampus wajib dipilih.',
            'custom_campus.required_if' => 'Nama kampus wajib diisi jika memilih Kampus Lainnya.',
            'nim.required' => 'Nomor Induk Mahasiswa (NIM) wajib diisi.',
            'ktm_file.required' => 'Foto Kartu Tanda Mahasiswa (KTM) wajib dilampirkan.',
            'ktm_file.image' => 'Berkas KTM harus berupa gambar (JPG atau PNG).',
            'ktm_file.max' => 'Ukuran berkas KTM maksimal 2 MB.',
        ]);

        if ($validated['campus'] === 'Lainnya') {
            $validated['campus'] = trim((string) $validated['custom_campus']);
        }

        $ktmPath = $request->file('ktm_file')->store('ktm', 'local');

        $user->update([
            'campus' => $validated['campus'],
            'nim' => $validated['nim'],
            'ktm_image_path' => $ktmPath,
            'verification_status' => 'pending',
        ]);

        session()->forget('google_ktm_user_id');

        return redirect()->route('login')->with('success', 'Terima kasih, ' . $user->name . '! Berkas KTM Anda berhasil diunggah. Akun Anda sedang dalam antrean verifikasi oleh administrator.');
    }

    /**
     * Tampilkan formulir permintaan lupa password.
     */
    public function showForgotPassword()
    {
        if (Auth::check()) {
            return $this->redirectAfterAuth(Auth::user());
        }

        $initialMode = 'forgot_password';
        $campusDomains = CampusDomain::where('is_active', true)->get();

        return view('auth.auth', compact('initialMode', 'campusDomains'));
    }

    /**
     * Kirimkan kode OTP reset password ke email terdaftar.
     */
    public function sendResetOtp(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email:filter'],
        ], [
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        if (!$user) {
            return back()->with('error', 'Alamat email tidak terdaftar di sistem Lungsur.in.')
                ->withInput(['mode' => 'forgot_password', 'email' => $email]);
        }

        $cacheKey = 'pwd_reset_otp_' . md5($email);
        $cached = Cache::get($cacheKey);

        if ($cached && isset($cached['cooldown']) && now()->timestamp < $cached['cooldown']) {
            $remaining = $cached['cooldown'] - now()->timestamp;
            return redirect()->route('password.reset', ['email' => $email])
                ->with('warning', "Mohon tunggu {$remaining} detik sebelum meminta kode OTP reset password baru.")
                ->with('reset_email', $email);
        }

        $otp = (string) random_int(100000, 999999);

        Cache::put($cacheKey, [
            'email' => $email,
            'otp' => $otp,
            'attempts' => 0,
            'cooldown' => now()->addSeconds(60)->timestamp,
        ], now()->addMinutes(15));

        try {
            Mail::to($email)->send(new PasswordResetOtpMail($user->name, $otp));
        } catch (\Throwable $e) {
            report($e);
        }

        return redirect()->route('password.reset', ['email' => $email])
            ->with('success', "Kode OTP 6-digit telah dikirimkan ke {$email}. Silakan periksa kotak masuk atau spam email Anda.")
            ->with('reset_email', $email);
    }

    /**
     * Tampilkan formulir verifikasi OTP dan ganti kata sandi.
     */
    public function showResetPassword(Request $request)
    {
        if (Auth::check()) {
            return $this->redirectAfterAuth(Auth::user());
        }

        $initialMode = 'reset_password';
        $campusDomains = CampusDomain::where('is_active', true)->get();
        $presetEmail = session('reset_email', $request->query('email', old('email', '')));

        return view('auth.auth', compact('initialMode', 'campusDomains', 'presetEmail'));
    }

    /**
     * Verifikasi kode OTP dan simpan kata sandi baru.
     */
    public function resetPassword(Request $request)
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email:filter'],
            'otp' => ['required', 'string', 'size:6'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'otp.required' => 'Kode OTP 6-digit wajib diisi.',
            'otp.size' => 'Kode OTP harus tepat 6 digit.',
            'password.required' => 'Kata sandi baru wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::where('email', $email)->first();

        if (!$user) {
            return back()->with('error', 'Akun dengan email ini tidak ditemukan.')
                ->withInput(['mode' => 'reset_password', 'email' => $email]);
        }

        $cacheKey = 'pwd_reset_otp_' . md5($email);
        $cached = Cache::get($cacheKey);

        if (!$cached) {
            return redirect()->route('password.request')
                ->with('error', 'Sesi kode OTP telah kedaluwarsa. Silakan ajukan permohonan reset kata sandi baru.');
        }

        if (($cached['attempts'] ?? 0) >= 5) {
            Cache::forget($cacheKey);
            return redirect()->route('password.request')
                ->with('error', 'Terlalu banyak percobaan kode OTP yang salah. Demi keamanan, silakan minta kode OTP baru.');
        }

        if ($cached['otp'] !== trim($validated['otp'])) {
            $cached['attempts'] = ($cached['attempts'] ?? 0) + 1;
            Cache::put($cacheKey, $cached, now()->addMinutes(15));
            $sisa = 5 - $cached['attempts'];
            return back()->with('error', "Kode OTP yang Anda masukkan salah. Sisa kesempatan mencoba: {$sisa} kali.")
                ->with('reset_email', $email)
                ->withInput(['mode' => 'reset_password', 'email' => $email]);
        }

        // OTP Valid! Perbarui password dan remember token
        $user->password = Hash::make($validated['password']);
        $user->setRememberToken(Str::random(60));
        $user->save();

        Cache::forget($cacheKey);

        return redirect()->route('login')
            ->with('success', 'Kata sandi akun Anda berhasil diperbarui! Silakan masuk dengan kata sandi baru.');
    }

    /**
     * Arahkan user ke halaman yang sesuai dengan role-nya setelah login.
     */
    protected function redirectAfterAuth(User $user)
    {
        // Admin selalu ke panel admin (tanpa intended, supaya tidak terseret ke URL user)
        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        return redirect()->intended(route('dashboard'));
    }
}