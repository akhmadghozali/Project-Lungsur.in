<?php

namespace App\Http\Middleware;

use App\Services\PendingAccountCleanupService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountIsVerified
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user();

        if (!$user) {
            return redirect()->route('login');
        }

        // Cegah administrator mengakses rute khusus mahasiswa (dashboard, pasang iklan, dll)
        if ($user->role === 'admin') {
            if ($request->wantsJson() || $request->is('api/*')) {
                return response()->json([
                    'status' => 'forbidden',
                    'message' => 'Akun administrator tidak diizinkan mengakses fitur transaksi mahasiswa.',
                ], 403);
            }

            return redirect()->route('admin.dashboard')
                ->with('warning', 'Akun administrator hanya memiliki akses ke portal operasional admin.');
        }

        // Cek jika akun disuspend / dibanned
        if ($user->status === 'suspended' || $user->status === 'banned') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('error', 'Akun Anda ditangguhkan karena pelanggaran ketentuan platform.');
        }

        // Blokir jika akun berstatus pending verifikasi berkas KTM
        if ($user->verification_status === 'pending') {
            $isExpired = PendingAccountCleanupService::isExpiredPending($user);
            $email = $user->email;

            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($isExpired) {
                PendingAccountCleanupService::purgeExpiredUser($user);

                return redirect()->route('register')
                    ->withInput(['mode' => 'register', 'email' => $email])
                    ->with('error', 'Pengajuan akun Anda melewati batas waktu verifikasi 1x24 jam dan telah dihapus otomatis. Perintah daftar ulang telah dikirimkan ke email Anda.');
            }

            return redirect()->route('login')
                ->withInput(['mode' => 'login', 'email' => $email])
                ->with('warning', 'Akun Anda sedang dalam proses verifikasi berkas KTM oleh administrator. Mohon tunggu maksimal 1x24 jam.');
        }

        // Blokir jika verifikasi KTM ditolak
        if ($user->verification_status === 'rejected') {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            $reason = $user->rejection_reason ?? 'Foto KTM buram atau tidak sesuai identitas.';
            return redirect()->route('login')->with('error', 'Verifikasi KTM Anda ditolak admin: ' . $reason);
        }

        return $next($request);
    }
}
