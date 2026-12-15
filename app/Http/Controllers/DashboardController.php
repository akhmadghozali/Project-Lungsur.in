<?php

namespace App\Http\Controllers;

use App\Models\AuctionBid;
use App\Models\Category;
use App\Models\Listing;
use App\Models\Message;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Tampilkan dasbor profil & ringkasan aktivitas pengguna.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $mode = $user->getActiveMode();

        // 1. Data Statistik Riil dari Database (hanya barang aktif / belum diarsipkan)
        $myListingsCount = $user->listings()->where('status', '!=', 'archived')->count();
        $activeListingsCount = $user->listings()->where('status', 'available')->count();
        $soldListingsCount = $user->listings()->where('status', 'sold')->count();

        $myBidsCount = AuctionBid::where('user_id', $user->id)
            ->distinct('auction_id')
            ->count('auction_id');

        $unreadMessagesCount = Message::where('sender_id', '!=', $user->id)
            ->where('is_read', false)
            ->whereHas('conversation', function ($q) use ($user) {
                $q->where('buyer_id', $user->id)
                  ->orWhere('seller_id', $user->id);
            })
            ->count();

        // 2. Data Khusus MODE PENJUAL (pisahkan iklan aktif vs arsip)
        $myListings = $user->listings()
            ->where('status', '!=', 'archived')
            ->with(['category', 'images', 'buyer', 'latestBoostPayment', 'auction.latestPayment'])
            ->latest()
            ->paginate(8)
            ->withQueryString();

        $archivedListings = $user->listings()
            ->where('status', 'archived')
            ->with(['category', 'images', 'auction.highestBid.user'])
            ->latest('updated_at')
            ->get();
        $archivedListingsCount = $archivedListings->count();

        $myAuctions = $user->listings()
            ->where('status', '!=', 'archived')
            ->whereHas('auction', function ($q) {
                $q->whereIn('status', ['active', 'pending_approval', 'pending_payment']);
            })
            ->with(['auction.highestBid.user', 'auction.bids', 'images', 'category'])
            ->latest()
            ->get();
        $myAuctionsCount = $myAuctions->count();

        $archivedAuctions = $user->listings()
            ->whereHas('auction', function ($q) {
                $q->where('status', 'closed');
            })
            ->with(['auction.highestBid.user', 'auction.winner', 'auction.bids', 'images', 'category'])
            ->latest('updated_at')
            ->get();
        $archivedAuctionsCount = $archivedAuctions->count();

        $categories = Category::orderBy('name')->get();

        $wantedOpportunities = \App\Models\WantedAd::active()
            ->where('user_id', '!=', $user->id)
            ->with(['user', 'category'])
            ->latest()
            ->take(12)
            ->get();

        $myActiveListings = $user->listings()
            ->where('status', 'available')
            ->orderBy('title')
            ->get();

        $buyers = User::whereHas('buyerConversations', function ($query) use ($user) {
            $query->where('seller_id', $user->id);
        })
            ->where('id', '!=', $user->id)
            ->orderBy('name')
            ->get();

        // 3. Data Khusus MODE PEMBELI
        $myBids = AuctionBid::with(['auction.listing.images', 'auction.highestBid'])
            ->where('user_id', $user->id)
            ->latest()
            ->take(12)
            ->get();

        $myWantedAds = $user->wantedAds()
            ->with('category')
            ->latest()
            ->get();
        $myWantedAdsCount = $myWantedAds->count();

        $purchasedListings = $user->purchasedListings()
            ->with(['user', 'category', 'images'])
            ->latest()
            ->take(6)
            ->get();

        $wonAuctions = $user->wonAuctions()
            ->with(['listing.category', 'listing.images', 'highestBid'])
            ->latest()
            ->take(6)
            ->get();

        $activeTab = $request->query('tab', $mode === 'seller' ? 'dagangan' : 'lelang');

        return view('dashboard', compact(
            'user',
            'mode',
            'activeTab',
            'myListingsCount',
            'activeListingsCount',
            'soldListingsCount',
            'myAuctionsCount',
            'myAuctions',
            'wantedOpportunities',
            'myBidsCount',
            'unreadMessagesCount',
            'myListings',
            'archivedListings',
            'archivedListingsCount',
            'archivedAuctions',
            'archivedAuctionsCount',
            'categories',
            'myBids',
            'buyers',
            'myActiveListings',
            'myWantedAds',
            'myWantedAdsCount',
            'purchasedListings',
            'wonAuctions'
        ));
    }

    /**
     * Tampilkan riwayat transaksi pengguna.
     */
    public function history(): View
    {
        $user = Auth::user();

        // Riwayat barang yang dibeli
        $purchasedListings = $user->purchasedListings()
            ->with(['user', 'category', 'images'])
            ->latest()
            ->get();

        // Riwayat lelang yang dimenangkan
        $wonAuctions = $user->wonAuctions()
            ->with(['listing.category', 'listing.images', 'highestBid'])
            ->latest()
            ->get();

        // Riwayat penjualan (barang milik penjual yang sudah terjual)
        $soldListings = $user->listings()
            ->where('status', 'sold')
            ->with(['buyer', 'category', 'images'])
            ->latest('updated_at')
            ->get();

        return view('dashboard.history', compact(
            'user',
            'purchasedListings',
            'wonAuctions',
            'soldListings'
        ));
    }

    /**
     * Alihkan mode antarmuka pengguna (Mode Penjual ⇄ Mode Pembeli).
     */
    public function switchMode(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $targetMode = $request->input('mode');

        if (!in_array($targetMode, ['buyer', 'seller'])) {
            $currentMode = $user->getActiveMode();
            $targetMode = $currentMode === 'seller' ? 'buyer' : 'seller';
        }

        session(['user_mode' => $targetMode]);
        if ($user->role !== 'admin') {
            $user->update(['role' => $targetMode]);
        }

        $label = $targetMode === 'seller' ? 'Mode Penjual' : 'Mode Pembeli';

        // Alihkan langsung ke dashboard mode tujuan agar batasan mode langsung terasa
        if ($targetMode === 'seller') {
            return redirect()->route('dashboard', ['tab' => 'dagangan'])
                ->with('success', "Berhasil beralih ke {$label}. Selamat mengelola dagangan Anda!");
        }

        return redirect()->route('dashboard', ['tab' => 'lelang'])
            ->with('success', "Berhasil beralih ke {$label}. Selamat menjelajahi barang mahasiswa!");
    }

    /**
     * Perbarui status iklan (misal: tandai 'sold' atau 'available').
     */

    public function updateListingStatus(Request $request, Listing $listing): RedirectResponse
    {
        abort_if(
            (int) $listing->user_id !== (int) Auth::id(),
            403,
            'Anda tidak memiliki hak untuk mengelola iklan ini.'
        );

    $targetUrl = strtok(url()->previous(), '#') . '#listing-' . $listing->id;

    $listing->loadMissing('auction');

    if ($listing->status === 'sold') {
        return redirect()->to($targetUrl)
            ->with('warning', "Iklan '{$listing->title}' sudah berstatus Terjual secara permanen dan tidak dapat diubah kembali.");
    }

    if ($listing->status === 'archived') {
        return redirect()->to($targetUrl)
            ->with('warning', "Iklan '{$listing->title}' telah diarsipkan dan tidak dapat diaktifkan kembali.");
    }

    if ($listing->status === 'lelang' && $listing->auction && $listing->auction->status === 'active') {
        return redirect()->to($targetUrl)
            ->with('warning', "Iklan '{$listing->title}' sedang dalam sesi lelang aktif sehingga statusnya tidak dapat diubah langsung.");
    }

    if ($listing->auction && $listing->auction->status === 'closed' && $request->input('status') === 'available') {
        return redirect()->to($targetUrl)
            ->with('warning', "Iklan '{$listing->title}' berasal dari sesi lelang yang telah selesai dan diarsipkan sehingga tidak dapat diaktifkan kembali.");
    }

    try {
        $validated = $request->validate([
            'status' => ['required', 'in:available,sold,booked'],
            'buyer_id' => ['nullable', 'required_if:status,sold', 'integer', 'exists:users,id'],
        ], [
            'status.required' => 'Status iklan wajib diisi.',
            'status.in' => 'Pilihan status iklan tidak valid.',
            'buyer_id.required_if' => 'Pilih pembeli terlebih dahulu.',
            'buyer_id.exists' => 'Data pembeli tidak ditemukan.',
        ]);

        if ($validated['status'] === 'sold') {
            $validBuyer = $listing->conversations()
                ->where('buyer_id', $validated['buyer_id'])
                ->exists()
                || \App\Models\Conversation::where('seller_id', Auth::id())
                    ->where('buyer_id', $validated['buyer_id'])
                    ->exists();

            if (! $validBuyer || (int) $validated['buyer_id'] === (int) $listing->user_id) {
                return redirect()->to($targetUrl)
                    ->with('error', 'Pembeli harus merupakan pengguna yang pernah menghubungi Anda.');
            }
        }

        $updateData = [
            'status' => $validated['status'],
            'buyer_id' => $validated['status'] === 'sold'
                ? $validated['buyer_id']
                : null,
        ];

        // Jika barang terjual sebelum masa Boost berakhir, hentikan Boost otomatis tanpa menghapus catatan pembayaran.
        if ($validated['status'] === 'sold') {
            $updateData['is_boosted'] = false;
            $updateData['boosted_until'] = null;
        }

        $listing->update($updateData);

        $statusLabel = [
            'available' => 'Tersedia',
            'sold' => 'Terjual',
            'booked' => 'Dibooking',
        ][$validated['status']];

        return redirect()->to($targetUrl)
            ->with('success', "Status iklan '{$listing->title}' berhasil diubah menjadi {$statusLabel}.");

        } catch (\Illuminate\Validation\ValidationException $e) {
            return redirect()->to($targetUrl)
                ->withErrors($e->validator)
                ->with('error', $e->validator->errors()->first() ?? 'Data tidak valid.');
        } catch (\Throwable $e) {
            report($e);

            return redirect()->to($targetUrl)
                ->with('error', 'Terjadi kesalahan saat memperbarui status iklan. Silakan coba lagi.');
        }
    }

    /**
     * Hapus iklan milik sendiri.
     */
    public function destroyListing(Listing $listing): RedirectResponse
    {
        abort_if((int) $listing->user_id !== (int) Auth::id(), 403, 'Anda tidak memiliki hak untuk menghapus iklan ini.');

        if ($listing->status === 'sold') {
            return back()->with(
                'warning',
                "Iklan '{$listing->title}' sudah berstatus Terjual secara permanen dan tidak dapat dihapus."
            );
        }

        $title = $listing->title;
        $listing->delete();

        return back()->with('success', "Iklan '{$title}' berhasil dihapus.");
    }
}
