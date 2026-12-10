<?php

namespace App\Http\Controllers;

use App\Events\BidPlaced;
use App\Notifications\LungsurinNotification;
use App\Models\Auction;
use App\Models\AuctionBid;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class AuctionController extends Controller
{
    /**
     * Mendapatkan daftar lelang (default: lelang aktif).
     */
    public function index(Request $request): JsonResponse
    {
        $status = $request->query('status', 'active');
        $query = Auction::with(['listing.user', 'listing.category', 'highestBid.user'])
            ->whereHas('listing.user', function ($userQuery) {
                $userQuery->where(function ($statusQuery) {
                    $statusQuery->where('status', 'active')
                        ->orWhere(function ($expiredQuery) {
                            $expiredQuery->where('status', 'suspended')
                                ->whereNotNull('ban_expires_at')
                                ->where('ban_expires_at', '<=', now());
                        });
                });
            })
            ->when($status !== 'all', function ($q) use ($status) {
                $q->where('status', $status);
            })
            ->orderBy('end_time', 'asc');

        $auctions = $query->paginate($request->query('per_page', 15));

        foreach ($auctions as $auction) {
            $auction->listing->user->refreshBanStatus();
        }

        return response()->json([
            'status' => 'success',
            'data' => $auctions->items(),
            'meta' => [
                'current_page' => $auctions->currentPage(),
                'last_page' => $auctions->lastPage(),
                'total' => $auctions->total(),
            ],
        ]);
    }

    /**
     * Detail lelang lengkap beserta status hitung mundur dan penawar tertinggi.
     */
    public function show(Request $request, $id): JsonResponse
    {
        $auction = Auction::with([
            'listing.user:id,name,campus,status,ban_expires_at',
            'listing.category:id,name,slug',
            'winner:id,name,campus',
            'bids.user:id,name,campus',
        ])->find($id);

        if (!$auction) {
            return response()->json([
                'status' => 'error',
                'message' => 'Lelang dengan ID tersebut tidak ditemukan.',
            ], 404);
        }

        if (!$auction->listing || !$auction->listing->user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Lelang dengan ID tersebut tidak ditemukan.',
            ], 404);
        }

        // Memeriksa status akun pemilik barang.
        $auction->listing->user->refreshBanStatus();

        if (in_array($auction->listing->user->status, ['suspended', 'banned'], true)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Lelang tidak tersedia.',
            ], 404);
        }

        $highestBid = $auction->highestBid;
        $viewer = $request->user();
        $canViewFullBidders = $viewer && (
            $viewer->role === 'admin'
            || (int) $viewer->id === (int) $auction->listing->user_id
            || $auction->bids->contains(fn ($b) => (int) $b->user_id === (int) $viewer->id)
        );

        $maskName = static function (?string $name): string {
            $trimmed = trim((string) $name);
            if ($trimmed === '') {
                return 'P***';
            }

            return mb_strtoupper(mb_substr($trimmed, 0, 1)) . '***';
        };

        return response()->json([
            'status' => 'success',
            'data' => [
                'id' => $auction->id,
                'status' => $auction->status,
                'starting_price' => (float) $auction->starting_price,
                'bid_increment' => (float) $auction->bid_increment,
                'bid_cap' => (float) $auction->bid_cap,
                'current_highest_bid' => $highestBid ? (float) $highestBid->bid_amount : null,
                'current_price' => $auction->currentPrice(),
                'min_next_bid' => $auction->minNextBid(),
                'start_time' => $auction->start_time?->toISOString(),
                'end_time' => $auction->end_time?->toISOString(),
                'is_expired' => $auction->isExpired(),
                'time_remaining_seconds' => $auction->timeRemainingSeconds(),
                'listing' => [
                    'id' => $auction->listing->id,
                    'title' => $auction->listing->title,
                    'description' => $auction->listing->description,
                    'condition_checklist' => $auction->listing->condition_checklist,
                    'seller' => [
                        'id' => $auction->listing->user->id,
                        'name' => $auction->listing->user->name,
                        'campus' => $auction->listing->user->campus,
                    ],
                    'category' => $auction->listing->category ? [
                        'id' => $auction->listing->category->id,
                        'name' => $auction->listing->category->name,
                    ] : null,
                ],
                'leader' => $highestBid ? [
                    'id' => $canViewFullBidders ? $highestBid->user->id : null,
                    'name' => $canViewFullBidders ? $highestBid->user->name : $maskName($highestBid->user->name),
                    'campus' => $canViewFullBidders ? $highestBid->user->campus : null,
                    'bid_amount' => (float) $highestBid->bid_amount,
                    'created_at' => $canViewFullBidders ? $highestBid->created_at->toISOString() : null,
                ] : null,
                'winner' => $auction->winner ? [
                    'id' => $canViewFullBidders ? $auction->winner->id : null,
                    'name' => $canViewFullBidders ? $auction->winner->name : $maskName($auction->winner->name),
                    'campus' => $canViewFullBidders ? $auction->winner->campus : null,
                ] : null,
                'winner_id' => $canViewFullBidders ? $auction->winner_id : null,
                'current_user_id' => auth()->id(),
                'is_closed' => $auction->status !== 'active' || $auction->isExpired(),
                'total_bids' => $auction->bids->count(),
                'bid_history' => $auction->bids->map(function ($bid) use ($canViewFullBidders, $maskName) {
                    return [
                        'id' => $bid->id,
                        'bid_amount' => (float) $bid->bid_amount,
                        'bidder' => [
                            'id' => $canViewFullBidders ? $bid->user->id : null,
                            'name' => $canViewFullBidders ? $bid->user->name : $maskName($bid->user->name),
                            'campus' => $canViewFullBidders ? $bid->user->campus : null,
                        ],
                        'created_at' => $canViewFullBidders ? $bid->created_at->toISOString() : null,
                        'formatted_time' => $canViewFullBidders
                            ? $bid->created_at?->timezone('Asia/Jakarta')->format('d M Y, H:i')
                            : null,
                    ];
                })->values(),
            ],
        ]);
    }

    /**
     * Mengajukan tawaran (Bid) ke dalam lelang.
     * Algoritma:
     * 1. Verifikasi akun aktif dan bukan penjual.
     * 2. Pessimistic lock lelang.
     * 3. Validasi status aktif & hitung mundur waktu lelang.
     * 4. Validasi bukan penawar tertinggi saat ini (mencegah outbid diri sendiri).
     * 5. Validasi batas maksimal (Bid Cap) -> jika pas bid_cap, auto-win lelang ditutup.
     * 6. Validasi kelipatan (Bid Increment Modulo).
     * 7. Anti-Sniping: jika bid masuk pada sisa waktu <= 5 menit, perpanjang +5 menit.
     * 8. Simpan penawaran dan siarkan event Pusher BidPlaced.
     */
    public function placeBid(Request $request, $id): JsonResponse
    {
        // 1. Identifikasi pengguna yang menawar
        $user = $request->user();
        if (!$user && (app()->environment('local', 'testing')) && $request->hasHeader('X-User-Id')) {
            $user = User::find($request->header('X-User-Id'));
        }

        if (!$user) {
            return response()->json([
                'status' => 'unauthenticated',
                'message' => 'Silakan masuk (login) terlebih dahulu untuk dapat mengajukan penawaran.',
            ], 401);
        }

        if ($user->verification_status !== 'active') {
            return response()->json([
                'status' => 'forbidden',
                'message' => 'Hanya akun mahasiswa yang telah terverifikasi aktif yang dapat mengikuti lelang.',
            ], 403);
        }

        if ($user->role === 'admin') {
            return response()->json([
                'status' => 'forbidden',
                'message' => 'Akun administrator tidak diperbolehkan mengajukan penawaran lelang.',
            ], 403);
        }

        // 2. Validasi input nominal penawaran
        $validator = Validator::make($request->all(), [
            'bid_amount' => ['required', 'numeric', 'min:1000'],
        ], [
            'bid_amount.required' => 'Nominal tawaran wajib diisi.',
            'bid_amount.numeric' => 'Nominal tawaran harus berupa angka numerik.',
            'bid_amount.min' => 'Nominal tawaran minimal adalah Rp 1.000.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'validation_error',
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $bidAmount = (float) $request->input('bid_amount');

        // 3. Eksekusi dalam DB Transaction dengan Pessimistic Locking
        return DB::transaction(function () use ($id, $user, $bidAmount) {
            /** @var Auction $auction */
            $auction = Auction::lockForUpdate()
                ->with(['listing.user', 'highestBid.user'])
                ->find($id);

            if (!$auction) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Lelang dengan ID tersebut tidak ditemukan.',
                ], 404);
            }

            // Memeriksa status akun pemilik barang.
            $seller = $auction->listing?->user;

            if (!$seller) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Lelang dengan ID tersebut tidak ditemukan.',
                ], 404);
            }

            $seller->refreshBanStatus();

            if (in_array($seller->status, ['suspended', 'banned'], true)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Penawaran tidak dapat dilakukan karena akun penjual sedang diblokir.',
                ], 403);
            }

            // A. Penjual tidak boleh menawar barangnya sendiri
            if ($auction->listing->user_id === $user->id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Penjual tidak diperbolehkan mengajukan penawaran pada lelang barang miliknya sendiri.',
                ], 403);
            }

            // B. Validasi status lelang
            if ($auction->status !== 'active') {
                return response()->json([
                    'status' => 'error',
                    'message' => "Lelang saat ini tidak sedang dibuka untuk penawaran (Status: {$auction->status}).",
                ], 422);
            }

            // C. Validasi waktu mulai
            if ($auction->start_time && now()->lt($auction->start_time)) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Lelang belum dimulai. Waktu mulai: ' . $auction->start_time->format('d/m/Y H:i') . ' WIB.',
                ], 422);
            }

            // D. Validasi batas waktu hitung mundur (Countdown)
            if ($auction->end_time && now()->gte($auction->end_time)) {
                // Tutup otomatis lelang
                $highestBid = $auction->highestBid;
                $auction->update([
                    'status' => 'closed',
                    'winner_id' => $highestBid?->user_id,
                ]);

                $this->markListingBookedIfWinner($auction, $highestBid);

                return response()->json([
                    'status' => 'error',
                    'message' => 'Waktu lelang telah berakhir pada ' . $auction->end_time->format('d/m/Y H:i') . ' WIB. Penawaran baru tidak diterima.',
                ], 422);
            }

            $highestBid = $auction->highestBid;

            // E. Validasi penawar tertinggi saat ini (mencegah outbid diri sendiri)
            if ($highestBid && $highestBid->user_id === $user->id) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Anda saat ini sudah memegang penawaran tertinggi senilai Rp ' . number_format($highestBid->bid_amount, 0, ',', '.') . '. Tunggu penawaran dari peserta lain sebelum menawar kembali.',
                ], 422);
            }

            // F. Validasi Batas Maksimal Tawaran (Bid Cap)
            if ($auction->bid_cap > 0 && $bidAmount > $auction->bid_cap) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Tawaran Rp ' . number_format($bidAmount, 0, ',', '.') . ' melebihi batas maksimal penawaran / buy-out (Rp ' . number_format($auction->bid_cap, 0, ',', '.') . ').',
                ], 422);
            }

            // G. Algoritma Kelipatan Tawaran (Bid Increment Modulo)
            // Pengecualian: nominal pas Menang Instan (Buy-Out / bid_cap) selalu diizinkan meski bukan kelipatan penuh.
            $increment = max(1, (int) round($auction->bid_increment));
            $isBuyOut = $auction->bid_cap > 0 && abs($bidAmount - (float) $auction->bid_cap) < 0.01;

            if (!$highestBid) {
                // Belum ada penawaran sama sekali: tawaran awal harus >= starting_price
                if ($bidAmount < $auction->starting_price) {
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Tawaran minimal adalah harga awal lelang: Rp ' . number_format($auction->starting_price, 0, ',', '.') . '.',
                    ], 422);
                }

                if (!$isBuyOut) {
                    $diff = (int) round($bidAmount - $auction->starting_price);
                    if ($diff % $increment !== 0) {
                        return response()->json([
                            'status' => 'error',
                            'message' => 'Tawaran harus sesuai kelipatan bid increment (Rp ' . number_format($auction->bid_increment, 0, ',', '.') . ') dari harga awal.',
                        ], 422);
                    }
                }
            } else {
                // Sudah ada penawaran sebelumnya: tawaran baru harus > current_highest_bid
                if ($bidAmount <= $highestBid->bid_amount) {
                    $minRequired = $auction->minNextBid();
                    return response()->json([
                        'status' => 'error',
                        'message' => 'Tawaran Anda harus lebih tinggi dari penawaran tertinggi saat ini (Rp ' . number_format($highestBid->bid_amount, 0, ',', '.') . '). Minimal tawaran berikutnya: Rp ' . number_format($minRequired, 0, ',', '.') . '.',
                    ], 422);
                }

                if (!$isBuyOut) {
                    $diff = (int) round($bidAmount - $highestBid->bid_amount);
                    if ($diff % $increment !== 0) {
                        return response()->json([
                            'status' => 'error',
                            'message' => 'Tawaran harus merupakan kelipatan tepat dari bid increment (Rp ' . number_format($auction->bid_increment, 0, ',', '.') . ') di atas penawaran tertinggi saat ini.',
                        ], 422);
                    }
                }
            }

            // H. Algoritma Anti-Sniping:
            // Jika penawaran diajukan di 5 menit terakhir sebelum lelang ditutup,
            // perpanjang waktu lelang 5 menit agar penawar lain punya waktu untuk membalas.
            $isExtended = false;
            $secondsRemaining = $auction->end_time ? now()->diffInSeconds($auction->end_time, false) : 0;
            if ($secondsRemaining > 0 && $secondsRemaining <= 300) {
                $auction->end_time = now()->addMinutes(5);
                $isExtended = true;
            }

            // I. Logika Auto-Win jika mencapai Bid Cap
            $isClosed = false;
            if ($auction->bid_cap > 0 && $bidAmount >= $auction->bid_cap) {
                $auction->status = 'closed';
                $auction->winner_id = $user->id;
                $auction->end_time = now();
                $isClosed = true;

                // Update status listing agar langsung diarsipkan setelah dimenangkan lewat Buy-Out
                if ($auction->listing) {
                    $auction->listing->update([
                        'status' => 'archived',
                        'buyer_id' => $user->id,
                        'is_boosted' => false,
                    ]);
                }
            }

            // J. Simpan Penawaran Baru
            $bid = AuctionBid::create([
                'auction_id' => $auction->id,
                'user_id' => $user->id,
                'bid_amount' => $bidAmount,
            ]);

            $auction->save();

            // Load user data untuk payload event
            $bid->load('user:id,name,campus');

            // K. Siarkan Event Pusher Realtime (BidPlaced)
            try {
                broadcast(new BidPlaced($auction, $bid, $isExtended, $isClosed))->toOthers();
            } catch (\Throwable $e) {
                report($e);
            }

            try {
                $seller = $auction->listing?->user;
                $listingTitle = $auction->listing?->title ?? 'Barang Lelang';
                $formattedBid = number_format($bidAmount, 0, ',', '.');
                $auctionUrl = route('auctions.show', $auction->id);

                if ($seller) {
                    $seller->notify(new LungsurinNotification(
                        title: $isClosed ? 'Lelang Selesai (Buy-Out)' : 'Tawaran Lelang Baru',
                        message: "{$user->name} menawar Rp {$formattedBid} pada \"{$listingTitle}\".",
                        type: $isClosed ? 'auction_won' : 'auction_new',
                        role: 'penjual',
                        url: $auctionUrl
                    ));
                }

                if ($isClosed) {
                    $user->notify(new LungsurinNotification(
                        title: 'Selamat! Anda Menang Lelang',
                        message: "Anda memenangkan lelang \"{$listingTitle}\" dengan tawaran Rp {$formattedBid}.",
                        type: 'auction_won',
                        role: 'pelanggan',
                        url: $auctionUrl
                    ));
                }
            } catch (\Throwable $e) {
                report($e);
            }

            $successMsg = $isClosed
                ? 'Selamat! Tawaran Anda mencapai batas maksimal (Bid Cap). Anda memenangkan lelang ini secara instan!'
                : 'Tawaran sebesar Rp ' . number_format($bidAmount, 0, ',', '.') . ' berhasil diajukan.';

            if ($isExtended) {
                $successMsg .= ' Waktu lelang diperpanjang 5 menit (Anti-Sniping).';
            }

            return response()->json([
                'status' => 'success',
                'message' => $successMsg,
                'data' => [
                    'bid_id' => $bid->id,
                    'auction_id' => $auction->id,
                    'bid_amount' => (float) $bid->bid_amount,
                    'bidder' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'campus' => $user->campus,
                    ],
                    'highest_bid' => (float) $bid->bid_amount,
                    'min_next_bid' => (float) ($bid->bid_amount + $auction->bid_increment),
                    'end_time' => $auction->end_time?->toISOString(),
                    'is_extended' => $isExtended,
                    'is_closed' => $isClosed,
                    'winner_id' => $auction->winner_id,
                    'time_remaining_seconds' => $auction->timeRemainingSeconds(),
                ],
            ], 201);
        });
    }

    /**
     * Menutup lelang secara manual (misal oleh pemilik barang atau saat waktu lelang habis).
     */
    public function close(Request $request, $id): JsonResponse
    {
        $user = $request->user();
        if (!$user && (app()->environment('local', 'testing')) && $request->hasHeader('X-User-Id')) {
            $user = User::find($request->header('X-User-Id'));
        }

        $auction = Auction::with(['listing', 'highestBid'])->findOrFail($id);

        // Hanya pemilik barang atau admin yang dapat menutup lelang manual
        if (! $user || ((int) $user->id !== (int) $auction->listing->user_id && $user->role !== 'admin' && ! $auction->isExpired())) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda tidak memiliki hak akses untuk menutup lelang ini.',
            ], 403);
        }

        $highestBid = $auction->highestBid;
        $auction->update([
            'status' => 'closed',
            'winner_id' => $highestBid?->user_id,
            'end_time' => now(),
        ]);

        $this->markListingBookedIfWinner($auction, $highestBid);

        return response()->json([
            'status' => 'success',
            'message' => 'Lelang berhasil ditutup.',
            'data' => [
                'auction_id' => $auction->id,
                'status' => 'closed',
                'winner_id' => $auction->winner_id,
                'highest_bid' => $highestBid ? (float) $highestBid->bid_amount : null,
            ],
        ]);
    }

    /**
     * Halaman web daftar lelang.
     */
    public function webIndex(Request $request): View
    {
        // Finalisasi lelang aktif yang waktunya sudah melewati end_time agar barang langsung terarsip
        $overdueAuctionIds = Auction::query()
            ->where('status', 'active')
            ->whereNotNull('end_time')
            ->where('end_time', '<=', now())
            ->pluck('id');

        foreach ($overdueAuctionIds as $overdueId) {
            $this->finalizeExpiredAuction((int) $overdueId);
        }

        // Desktop: 20 lelang per halaman. HP: 10 lelang per halaman.
        $perPage = (int) $request->query('per_page', 20);

        if (! in_array($perPage, [10, 20], true)) {
            $perPage = 20;
        }

        // Query dasar untuk daftar lelang aktif (lelang yang ditutup/diarsipkan tidak lagi tampil).
        $baseQuery = Auction::with([
            'listing.category',
            'listing.images',
            'listing.user',
            'highestBid.user',
        ])
            ->where('auctions.status', 'active')
            ->whereNotNull('auctions.end_time')
            ->where('auctions.end_time', '>', now())
            ->whereHas('listing', function ($listingQuery) {
                $listingQuery->whereNotIn('status', ['archived', 'sold']);
            })
            ->whereHas('listing.user', function ($userQuery) {
                $userQuery->where(function ($statusQuery) {
                    $statusQuery->where('status', 'active')
                        ->orWhere(function ($expiredQuery) {
                            $expiredQuery->where('status', 'suspended')
                                ->whereNotNull('ban_expires_at')
                                ->where('ban_expires_at', '<=', now());
                        });
                });
            });

        // Hitung jumlah pengguna berbeda yang pernah menawar.
        $uniqueBiddersQuery = AuctionBid::query()
            ->selectRaw('COUNT(DISTINCT user_id)')
            ->whereColumn('auction_id', 'auctions.id');

        // Spotlight: lelang aktif yang sudah memiliki penawar,
        // diurutkan berdasarkan jumlah pengguna yang menawar.
        $spotlight = (clone $baseQuery)
            ->where('auctions.status', 'active')
            ->whereNotNull('auctions.end_time')
            ->where('auctions.end_time', '>', now())
            ->whereHas('bids')
            ->select('auctions.*')
            ->selectSub($uniqueBiddersQuery, 'unique_bidders_count')
            ->orderByDesc('unique_bidders_count')
            ->orderByDesc('auctions.created_at')
            ->first();

        // Daftar lelang lainnya tidak mengulang kartu Spotlight.
        // Urutkan berdasarkan waktu mulai paling awal.
        $auctions = (clone $baseQuery)
            ->when($spotlight, function ($query) use ($spotlight) {
                $query->where('auctions.id', '!=', $spotlight->id);
            })
            ->orderByRaw(
                'CASE WHEN auctions.start_time IS NULL THEN 1 ELSE 0 END'
            )
            ->orderBy('auctions.start_time', 'asc')
            ->orderByDesc('auctions.created_at')
            ->paginate($perPage)
            ->withQueryString();

        if ($spotlight && $spotlight->listing->user) {
            $spotlight->listing->user->refreshBanStatus();
        }

        foreach ($auctions as $auction) {
            $auction->listing->user->refreshBanStatus();
        }

        return view('auctions.index', compact(
            'auctions',
            'spotlight'
        ));
    }

    /**
     * Halaman web detail lelang.
     */
    public function webShow(int $id): View
    {
        $auction = Auction::with([
            'listing.category',
            'listing.images',
            'listing.user',
            'bids.user',
            'highestBid.user',
            'winner',
        ])->findOrFail($id);

        abort_unless($auction->listing, 404);

        // Memeriksa status akun pemilik barang.
        $auction->listing->user?->refreshBanStatus();

        if (
            !$auction->listing->user ||
            in_array($auction->listing->user->status, ['suspended', 'banned'], true)
        ) {
            abort(404);
        }

        if (in_array($auction->status, ['pending_payment', 'pending_approval', 'canceled'], true)) {
            $user = auth()->user();
            $isAllowed = $user && (
                $user->role === 'admin'
                || (int) $user->id === (int) $auction->listing->user_id
            );
            abort_unless($isAllowed, 404);
        }

        // Tutup lelang jika waktunya sudah habis.
        if (
            $auction->status === 'active' &&
            $auction->isExpired()
        ) {
            $this->finalizeExpiredAuction($auction->id);

            $auction->refresh()->load([
                'listing.category',
                'listing.images',
                'listing.user',
                'bids.user',
                'highestBid.user',
                'winner',
            ]);
        }

        return view('auctions.show', compact('auction'));
    }

    /**
     * Sinkronisasi penutupan lelang ketika countdown habis.
     */
    public function expire(int $id): JsonResponse
    {
        $result = DB::transaction(function () use ($id): array {
            $auction = Auction::query()
                ->lockForUpdate()
                ->findOrFail($id);

            // Jangan tutup jika lelang tidak aktif atau waktunya belum habis.
            if ($auction->status !== 'active') {
                return [
                    'status' => $auction->status,
                    'message' => 'Status lelang sudah diperbarui.',
                ];
            }

            if (
                ! $auction->end_time ||
                now()->lt($auction->end_time)
            ) {
                return [
                    'status' => $auction->status,
                    'message' => 'Waktu lelang belum berakhir.',
                ];
            }

            $highestBid = AuctionBid::query()
                ->where('auction_id', $auction->id)
                ->orderByDesc('bid_amount')
                ->orderBy('created_at')
                ->first();

            $auction->update([
                'status' => 'closed',
                'winner_id' => $highestBid?->user_id,
            ]);

            $this->markListingBookedIfWinner($auction, $highestBid);

            return [
                'status' => 'closed',
                'winner_id' => $highestBid?->user_id,
                'message' => 'Lelang berhasil ditutup.',
            ];
        });

        if ($result['status'] !== 'closed') {
            return response()->json($result, 409);
        }

        if (!empty($result['winner_id'])) {
            try {
                $auction = Auction::with('listing.user')->find($id);
                $listingTitle = $auction?->listing?->title ?? 'Barang Lelang';
                $auctionUrl = route('auctions.show', $id);

                $winner = \App\Models\User::find($result['winner_id']);
                $winner?->notify(new LungsurinNotification(
                    title: 'Selamat! Anda Menang Lelang',
                    message: "Anda memenangkan lelang \"{$listingTitle}\". Silakan lanjutkan proses transaksi.",
                    type: 'auction_won',
                    role: 'pelanggan',
                    url: $auctionUrl
                ));

                $auction?->listing?->user?->notify(new LungsurinNotification(
                    title: 'Lelang Selesai',
                    message: "Lelang \"{$listingTitle}\" telah berakhir dan memiliki pemenang.",
                    type: 'auction_won',
                    role: 'penjual',
                    url: $auctionUrl
                ));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return response()->json([
            'status' => 'success',
            'data' => $result,
        ]);
    }

    /**
     * Menutup lelang kedaluwarsa dan menentukan penawar tertinggi.
     */
    private function finalizeExpiredAuction(int $id): void
    {
        DB::transaction(function () use ($id): void {
            $auction = Auction::query()
                ->lockForUpdate()
                ->find($id);

            if (
                ! $auction ||
                $auction->status !== 'active' ||
                ! $auction->end_time ||
                now()->lt($auction->end_time)
            ) {
                return;
            }

            $highestBid = AuctionBid::query()
                ->where('auction_id', $auction->id)
                ->orderByDesc('bid_amount')
                ->orderBy('created_at')
                ->first();

            $auction->update([
                'status' => 'closed',
                'winner_id' => $highestBid?->user_id,
            ]);
            $this->markListingBookedIfWinner($auction, $highestBid);
        });
    }

    /**
     * Mengarsipkan barang iklan saat lelang selesai/ditutup
     * dan mencatat buyer_id jika terdapat pemenang.
     */
    private function markListingBookedIfWinner(
        Auction $auction,
        ?AuctionBid $highestBid
    ): void {
        $listing = $auction->listing;

        if (! $listing) {
            return;
        }

        $listing->update([
            'status' => 'archived',
            'is_boosted' => false,
            'buyer_id' => $highestBid?->user_id,
        ]);
    }
}
