<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Conversation;
use App\Models\Listing;
use App\Models\Message;
use App\Models\WantedAd;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

class WantedAdController extends Controller
{
    //Menampilkan papan informasi barang yang sedang dicari mahasiswa (Wanted Ads).
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));
        $categoryParam = trim((string) $request->query('category', $request->query('kategori', '')));

        $query = WantedAd::active()
            ->whereHas('user', function ($userQuery) {
                $userQuery->where('status', 'active')
                    ->orWhere(function ($expiredQuery) {
                        $expiredQuery->where('status', 'suspended')
                            ->whereNotNull('ban_expires_at')
                            ->where('ban_expires_at', '<=', now());
                    });
            })
            ->with(['user', 'category'])
            ->latest();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'ilike', "%{$search}%")
                  ->orWhere('description', 'ilike', "%{$search}%")
                  ->orWhere('addresses', 'ilike', "%{$search}%");
            });
        }

        if ($categoryParam !== '') {
            $query->whereHas('category', function ($catQuery) use ($categoryParam) {
                $catQuery->where('slug', 'ilike', $categoryParam)
                         ->orWhere('name', 'ilike', "%{$categoryParam}%");
            });
        }

        $wantedAds = $query->paginate(12)->withQueryString();
        $categories = Category::orderBy('name')->get();

        // Ambil daftar barang dagangan aktif milik user (jika sedang login sebagai penjual)
        $myActiveListings = Auth::check()
            ? Auth::user()->listings()->where('status', 'available')->with(['category', 'images'])->latest()->get()
            : collect();

        return view('wanted_ads.index', compact(
            'wantedAds',
            'categories',
            'search',
            'categoryParam',
            'myActiveListings'
        ));
    }

    /**
     * Mempublikasikan permintaan barang kebutuhan kos baru.
     * Khusus untuk Mahasiswa dalam Mode Pembeli (Buyer).
     */
    public function store(Request $request): RedirectResponse
    {
        // ── 1. VALIDASI PERAN: Penjual dilarang memasang iklan kebutuhan ──
        if (Auth::user()->isSeller()) {
            return back()->withInput()->with(
                'warning',
                'Papan Wanted Ads khusus diperuntukkan bagi pembeli yang mencari barang. Akun dalam Mode Penjual tidak dapat memasang kebutuhan. Silakan beralih ke Mode Pembeli di menu profil atas jika Anda membutuhkan barang kos.'
            );
        }

        $validated = $this->validateWantedAd($request);

        WantedAd::create([
            'user_id' => Auth::id(),
            'category_id' => $validated['category_id'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'budget_max' => $validated['budget_max'],
            'addresses' => $validated['addresses'],
            'status' => 'active',
        ]);

        return redirect()->route('wanted-ads.index')
            ->with('success', 'Permintaan kebutuhan "' . $validated['title'] . '" berhasil dipublikasikan ke papan Wanted Ads!');
    }

    /**
     * Memperbarui postingan kebutuhan barang milik sendiri.
     */
    public function update(Request $request, WantedAd $wantedAd): RedirectResponse
    {
        if (Auth::id() !== (int) $wantedAd->user_id && Auth::user()->role !== 'admin') {
            abort(403, 'Anda tidak memiliki hak untuk memperbarui postingan ini.');
        }

        $validated = $this->validateWantedAd($request);

        $wantedAd->update([
            'category_id' => $validated['category_id'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'budget_max' => $validated['budget_max'],
            'addresses' => $validated['addresses'],
        ]);

        return back()
            ->with('success', 'Permintaan kebutuhan "' . $validated['title'] . '" berhasil diperbarui.');
    }

    /**
     * Validasi input pembuatan dan pembaruan Wanted Ad.
     */
    private function validateWantedAd(Request $request): array
    {
        if ($request->has('budget_max')) {
            $clean = preg_replace('/[^\d]/', '', (string) $request->input('budget_max'));
            $request->merge(['budget_max' => $clean !== '' ? $clean : null]);
        }

        return $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'budget_max' => [
                'required',
                'numeric',
                'min:1000',
                function (string $attribute, mixed $value, \Closure $fail): void {
                    if ((int) $value % 1000 !== 0) {
                        $fail('Batas anggaran harus dalam kelipatan bulat Rp1.000 (contoh: Rp50.000, Rp100.000).');
                    }
                },
            ],
            'addresses' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'min:10'],
        ], [
            'title.required' => 'Nama barang yang dicari wajib diisi.',
            'title.max' => 'Nama barang maksimal 200 karakter.',
            'category_id.required' => 'Kategori barang wajib dipilih.',
            'category_id.exists' => 'Kategori yang dipilih tidak valid.',
            'budget_max.required' => 'Budget maksimal wajib diisi.',
            'budget_max.numeric' => 'Budget harus berupa angka.',
            'budget_max.min' => 'Budget minimal adalah Rp1.000.',
            'addresses.required' => 'Area / lokasi kos wajib diisi.',
            'description.required' => 'Deskripsi kriteria atau spesifikasi barang wajib diisi.',
            'description.min' => 'Deskripsi minimal 10 karakter agar penjual mudah memahami.',
        ]);
    }

    /**
     * Menghapus postingan kebutuhan barang milik sendiri.
     */
    public function destroy(WantedAd $wantedAd): RedirectResponse
    {
        if (Auth::id() !== (int) $wantedAd->user_id && Auth::user()->role !== 'admin') {
            abort(403, 'Anda tidak memiliki hak untuk menghapus postingan ini.');
        }

        $wantedAd->delete();

        return redirect()->route('wanted-ads.index')
            ->with('success', 'Postingan kebutuhan berhasil dihapus.');
    }

    /**
     * Mengajukan penawaran barang dagangan penjual ke pembeli Wanted Ad.
     * Otomatis mendeteksi postingan barang penjual dan menyambungkannya ke ruang chat internal (Conversation).
     */
    public function offerItem(Request $request, WantedAd $wantedAd): RedirectResponse
    {
        $user = Auth::user();

        if (!$user->isSeller()) {
            return back()->with('error', 'Hanya akun dalam Mode Penjual yang dapat menawarkan barang dagangan.');
        }

        if ($wantedAd->status !== 'active') {
            return back()->with('error', 'Permintaan kebutuhan ini sudah tidak aktif.');
        }

        if ((int) $wantedAd->user_id === (int) $user->id) {
            return back()->with('error', 'Anda tidak dapat menawarkan barang pada postingan kebutuhan Anda sendiri.');
        }

        $rateKey = 'wanted-offer:' . $user->id;
        if (RateLimiter::tooManyAttempts($rateKey, 5)) {
            $seconds = RateLimiter::availableIn($rateKey);
            return back()->with('error', "Terlalu banyak pengiriman penawaran dalam waktu singkat. Coba lagi dalam {$seconds} detik.");
        }

        $validated = $request->validate([
            'listing_id' => ['required', 'integer', 'exists:listings,id'],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [
            'listing_id.required' => 'Silakan pilih salah satu barang dagangan Anda yang ingin ditawarkan.',
            'listing_id.exists' => 'Barang dagangan yang dipilih tidak valid atau tidak ditemukan.',
            'note.max' => 'Catatan penawaran maksimal 1000 karakter.',
        ]);

        // Pastikan listing berstatus available dan dimiliki oleh penjual yang sedang login
        $listing = $user->listings()
            ->where('status', 'available')
            ->findOrFail($validated['listing_id']);

        $dedupeKey = "wanted_offer_sent_{$wantedAd->id}_{$user->id}_{$listing->id}";
        if (Cache::has($dedupeKey)) {
            return back()->with('error', "Anda sudah menawarkan barang '{$listing->title}' untuk kebutuhan ini. Silakan lanjutkan komunikasi lewat Ruang Obrolan.");
        }

        // Sambungkan ke percakapan chat internal (Conversation) antara pembeli wanted ad dan penjual
        $conversation = Conversation::firstOrCreate([
            'listing_id' => $listing->id,
            'buyer_id'   => $wantedAd->user_id,
            'seller_id'  => $user->id,
        ], [
            'last_message_at' => now(),
        ]);

        $alreadyOfferedInChat = $conversation->messages()
            ->where('sender_id', $user->id)
            ->where('message_text', 'like', '%di papan Wanted Ads%')
            ->where(function ($query) use ($wantedAd) {
                $query->where('message_text', 'like', "%[ID#{$wantedAd->id}]%")
                    ->orWhere('message_text', 'like', "%{$wantedAd->title}%");
            })
            ->exists();

        if ($alreadyOfferedInChat) {
            Cache::put($dedupeKey, true, now()->addDays(30));
            return back()->with('error', "Anda sudah menawarkan barang '{$listing->title}' untuk kebutuhan ini. Lanjutkan diskusi melalui Ruang Obrolan.");
        }

        RateLimiter::hit($rateKey, 60);

        // Susun pesan pembuka penawaran barang otomatis
        $buyerName = $wantedAd->user->name ?? 'Kak';
        $messageText = "Halo kak {$buyerName}! Saya melihat kebutuhan Anda di papan Wanted Ads [ID#{$wantedAd->id}] untuk '{$wantedAd->title}'.\n"
                     . "Saya menawarkan produk dagangan saya yang cocok:\n"
                     . "Produk: {$listing->title}\n"
                     . "Harga: Rp " . number_format($listing->price, 0, ',', '.') . "\n"
                     . "Tautan Produk: " . route('listings.show', $listing->id);

        if (!empty($validated['note'])) {
            $messageText .= "\n\nCatatan Tambahan: " . trim($validated['note']);
        }

        Message::create([
            'conversation_id' => $conversation->id,
            'sender_id'       => $user->id,
            'message_text'    => $messageText,
            'is_read'         => false,
        ]);

        $conversation->update(['last_message_at' => now()]);
        Cache::put($dedupeKey, true, now()->addDays(30));

        try {
            $wantedAd->user?->notify(new \App\Notifications\LungsurinNotification(
                title: 'Penawaran Barang dari ' . $user->name,
                message: "Menawarkan \"{$listing->title}\" (Rp " . number_format($listing->price, 0, ',', '.') . ") untuk kebutuhan \"{$wantedAd->title}\".",
                type: 'wanted_offer',
                role: 'all',
                url: route('chat.index', ['conversation_id' => $conversation->id])
            ));
        } catch (\Throwable $e) {
            report($e);
        }

        return back()->with(
            'success',
            "Tawaran produk '{$listing->title}' berhasil dikirim ke ruang obrolan {$buyerName}."
        );
    }
}
