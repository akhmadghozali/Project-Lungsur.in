<?php

namespace App\Http\Controllers;

use App\Events\MessageSent;
use App\Notifications\LungsurinNotification;
use App\Models\Conversation;
use App\Models\Listing;
use App\Models\Message;
use App\Models\User;
use App\Models\Report;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class ChatController extends Controller
{
    /**
     * Memeriksa apakah obrolan untuk listing terkait dibatasi (misal lelang sudah ditutup bukan untuk pemenang atau iklan diarsipkan).
     */
    protected function getListingChatLockReason(?Listing $listing, User $user, ?Conversation $conversation = null): ?string
    {
        if (! $listing) {
            return null;
        }

        if ($listing->status === 'sold') {
            return 'Barang ini sudah terjual sehingga ruang obrolan untuk barang ini telah ditutup otomatis.';
        }

        $listing->loadMissing('auction');
        $auction = $listing->auction;

        if ($auction && $auction->status === 'closed') {
            $winnerId = (int) ($auction->winner_id ?? 0);
            $userId = (int) $user->id;
            $sellerId = (int) $listing->user_id;

            if ($winnerId <= 0 || ($userId !== $sellerId && $userId !== $winnerId)) {
                return 'Sesi lelang untuk barang ini telah ditutup. Hanya pemenang lelang dan penjual yang dapat mengakses obrolan.';
            }

            if ($conversation && (int) $conversation->buyer_id !== $winnerId) {
                return 'Sesi lelang telah ditutup. Percakapan ini dikunci karena hanya pemenang lelang yang dapat berkoordinasi dengan penjual.';
            }

            return null;
        }

        if ($listing->status === 'archived') {
            $buyerId = (int) ($listing->buyer_id ?? 0);
            $userId = (int) $user->id;

            if ($conversation) {
                if ($buyerId > 0 && (int) $conversation->buyer_id === $buyerId) {
                    return null;
                }

                return 'Iklan ini telah diarsipkan oleh penjual sehingga obrolan tidak lagi tersedia.';
            }

            if ($buyerId > 0 && ($userId === $buyerId || $userId === (int) $listing->user_id)) {
                return null;
            }

            return 'Iklan ini telah diarsipkan oleh penjual sehingga obrolan baru tidak dapat dimulai.';
        }

        return null;
    }
    /**
     * Mendapatkan user yang sedang aktif (mendukung session auth & header X-User-Id di testing/local).
     */
    protected function resolveUser(Request $request): ?User
    {
        $user = $request->user();
        if (!$user && (app()->environment('local', 'testing')) && $request->hasHeader('X-User-Id')) {
            $user = User::find($request->header('X-User-Id'));
        }

        return $user;
    }

    /**
     * Mendapatkan daftar percakapan aktif yang melibatkan pengguna saat ini.
     */
    public function index(Request $request)
    {
        $listingId = $request->query('listing_id');
        $selectedListing = $listingId ? Listing::find($listingId) : null;

        $user = $this->resolveUser($request);

        // Jika request mengharapkan JSON (API)
        if ($request->expectsJson() || $request->is('api/*') || $request->is('chat/api/*')) {
            if (!$user) {
                return response()->json([
                    'status' => 'unauthenticated',
                    'message' => 'Silakan masuk (login) terlebih dahulu.',
                ], 401);
            }

            $conversations = Conversation::with([
                'listing.auction',
                'listing:id,user_id,buyer_id,title,price,status',
                'buyer:id,name,email,avatar,campus,status,ban_expires_at',
                'seller:id,name,email,avatar,campus,status,ban_expires_at',
                'latestMessage.sender:id,name',
            ])
            ->where(function ($query) use ($user) {
                if ($user->isSeller()) {
                    $query->where('seller_id', $user->id);
                } else {
                    $query->where('buyer_id', $user->id);
                }
            })
            ->orderByDesc('last_message_at')
            ->orderByDesc('created_at')
            ->get();

            $data = $conversations->map(function ($conversation) use ($user) {
                $otherParticipant = $conversation->getOtherParticipant($user->id);

                if ($otherParticipant) {
                    $otherParticipant->refreshBanStatus();
                }

                $chatLockReason = $this->getListingChatLockReason($conversation->listing, $user, $conversation);

                $unreadCount = Message::where('conversation_id', $conversation->id)
                    ->where('sender_id', '!=', $user->id)
                    ->where('is_read', false)
                    ->count();

                return [
                    'id' => $conversation->id,
                    'listing' => $conversation->listing ? [
                        'id' => $conversation->listing->id,
                        'title' => $conversation->listing->title,
                        'price' => (float) $conversation->listing->price,
                        'status' => $conversation->listing->status,
                        'chat_locked' => $chatLockReason !== null,
                        'chat_lock_reason' => $chatLockReason,
                    ] : null,
                    'interlocutor' => $otherParticipant ? [
                        'id' => $otherParticipant->id,
                        'name' => $otherParticipant->name,
                        'campus' => $otherParticipant->campus,
                        'avatar_url' => $otherParticipant->avatarUrl(80),
                        'is_blocked' => in_array($otherParticipant->status, ['suspended', 'banned'], true),
                        'block_type' => $otherParticipant->status === 'banned' ? 'permanent' : ($otherParticipant->status === 'suspended' ? 'temporary' : null),
                        'ban_expires_at' => $otherParticipant->status === 'suspended' ? $otherParticipant->ban_expires_at?->toISOString() : null,
                    ] : null,
                    'latest_message' => $conversation->latestMessage ? [
                        'id' => $conversation->latestMessage->id,
                        'sender_id' => $conversation->latestMessage->sender_id,
                        'sender_name' => $conversation->latestMessage->sender?->name,
                        'message_text' => $conversation->latestMessage->message_text,
                        'image_url' => $conversation->latestMessage->image_path
                        ? Storage::disk('public')->url($conversation->latestMessage->image_path)
                        : null,
                        'is_read' => $conversation->latestMessage->is_read,
                        'created_at' => $conversation->latestMessage->created_at?->toISOString(),
                    ] : null,
                    'unread_count' => $unreadCount,
                    'last_message_at' => $conversation->last_message_at?->toISOString()
                        ?? $conversation->created_at?->toISOString(),
                ];
            });

            return response()->json([
                'status' => 'success',
                'data' => $data,
            ]);
        }

        // Tampilan Web biasa (Blade View)
        return view('chat.index', compact('selectedListing'));
    }

    /**
     * Memulai percakapan baru atau membuka percakapan yang sudah ada untuk suatu listing.
     */
    public function startConversation(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json([
                'status' => 'unauthenticated',
                'message' => 'Silakan masuk (login) terlebih dahulu.',
            ], 401);
        }

        if ($user->verification_status !== 'active') {
            return response()->json([
                'status' => 'forbidden',
                'message' => 'Akun Anda harus terverifikasi aktif untuk dapat mengirim pesan.',
            ], 403);
        }

        if ($user->role === 'admin') {
            return response()->json([
                'status' => 'forbidden',
                'message' => 'Akun administrator tidak diperbolehkan menggunakan fitur obrolan transaksi.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'listing_id' => ['required', 'integer', 'exists:listings,id'],
            'message' => ['nullable', 'string', 'max:2000'],
        ], [
            'listing_id.required' => 'ID barang listing wajib disertakan.',
            'listing_id.exists' => 'Barang listing tidak ditemukan.',
            'message.max' => 'Pesan maksimal 2000 karakter.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'validation_error',
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $startRateKey = 'chat-start:' . $user->id;
        if (RateLimiter::tooManyAttempts($startRateKey, 8)) {
            $seconds = RateLimiter::availableIn($startRateKey);
            return response()->json([
                'status' => 'too_many_requests',
                'message' => "Terlalu banyak percakapan baru dalam waktu singkat. Silakan tunggu {$seconds} detik.",
            ], 429);
        }

        $listing = Listing::with(['user:id,name,campus,status,ban_expires_at', 'auction'])->findOrFail($request->listing_id);

        $chatLockReason = $this->getListingChatLockReason($listing, $user);
        if ($chatLockReason !== null) {
            return response()->json([
                'status' => 'forbidden',
                'message' => $chatLockReason,
            ], 403);
        }

        RateLimiter::hit($startRateKey, 60);

        if ((int) $listing->user_id === (int) $user->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda tidak dapat memulai percakapan pada barang jualan Anda sendiri.',
            ], 422);
        }

        if ($listing->user) {
            $listing->user->refreshBanStatus();

            if (in_array($listing->user->status, ['suspended', 'banned'], true)) {
                return response()->json([
                    'status' => 'forbidden',
                    'message' => $listing->user->status === 'banned'
                        ? 'Akun penjual telah diblokir secara permanen oleh admin Lungsur.in karena melanggar ketentuan penggunaan platform.'
                        : 'Akun penjual sedang diblokir sementara oleh admin Lungsur.in. Silakan coba kembali setelah masa pemblokiran berakhir.',
                ], 403);
            }
        }

        $conversation = Conversation::firstOrCreate(
            [
                'listing_id' => $listing->id,
                'buyer_id' => $user->id,
                'seller_id' => $listing->user_id,
            ],
            [
                'last_message_at' => now(),
            ]
        );

        $initialMessage = null;
        if ($request->filled('message')) {
            $msg = Message::create([
                'conversation_id' => $conversation->id,
                'sender_id' => $user->id,
                'message_text' => $request->message,
            ]);

            $conversation->update(['last_message_at' => now()]);
            $msg->load('sender:id,name,campus');

            try {
                broadcast(new MessageSent($msg))->toOthers();
            } catch (\Throwable $e) {
                report($e);
            }

            try {
                $listing->user?->notify(new LungsurinNotification(
                    title: 'Pesan Baru dari ' . $user->name,
                    message: \Illuminate\Support\Str::limit($request->message, 60),
                    type: 'chat',
                    role: 'penjual',
                    url: route('chat.index', ['conversation_id' => $conversation->id])
                ));
            } catch (\Throwable $e) {
                report($e);
            }

            $initialMessage = [
                'id' => $msg->id,
                'message_text' => $msg->message_text,
                'created_at' => $msg->created_at->toISOString(),
            ];
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Percakapan berhasil dimulai.',
            'data' => [
                'conversation_id' => $conversation->id,
                'listing' => [
                    'id' => $listing->id,
                    'title' => $listing->title,
                    'price' => (float) $listing->price,
                ],
                'seller' => [
                    'id' => $listing->user->id,
                    'name' => $listing->user->name,
                    'campus' => $listing->user->campus,
                ],
                'interlocutor' => [
                    'id' => $listing->user->id,
                    'name' => $listing->user->name,
                    'campus' => $listing->user->campus,
                ],
                'initial_message' => $initialMessage,
            ],
        ], 201);
    }

    /**
     * Memuat riwayat pesan dalam satu percakapan.
     */
    public function show(Request $request, $id): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json([
                'status' => 'unauthenticated',
                'message' => 'Silakan masuk (login) terlebih dahulu.',
            ], 401);
        }

        $conversation = Conversation::with([
            'listing.auction',
            'listing:id,user_id,buyer_id,title,price,status',
            'buyer:id,name,email,avatar,campus,status,ban_expires_at',
            'seller:id,name,email,avatar,campus,status,ban_expires_at',
        ])->find($id);

        if (!$conversation) {
            return response()->json([
                'status' => 'error',
                'message' => 'Percakapan tidak ditemukan.',
            ], 404);
        }

        if (!$conversation->isParticipant($user->id)) {
            return response()->json([
                'status' => 'forbidden',
                'message' => 'Anda tidak memiliki akses ke percakapan ini.',
            ], 403);
        }

        Message::where('conversation_id', $conversation->id)
            ->where('sender_id', '!=', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        $messages = $conversation->messages()
            ->with('sender:id,name,campus')
            ->get()
            ->map(function ($msg) {
                return [
                    'id' => $msg->id,
                    'sender' => [
                        'id' => $msg->sender->id,
                        'name' => $msg->sender->name,
                        'campus' => $msg->sender->campus,
                    ],
                    'message_text' => $msg->message_text,
                    'image_path' => $msg->image_path,
                    'image_url' => $msg->image_path
                        ? Storage::disk('public')->url($msg->image_path)
                        : null,
                    'is_read' => $msg->is_read,
                    'created_at' => $msg->created_at?->toISOString(),
                ];
            });

        $otherParticipant = $conversation->getOtherParticipant($user->id);

        if ($otherParticipant) {
            $otherParticipant->refreshBanStatus();
        }

        $chatLockReason = $this->getListingChatLockReason($conversation->listing, $user, $conversation);

        return response()->json([
            'status' => 'success',
            'data' => [
                'conversation_id' => $conversation->id,
                'listing' => $conversation->listing ? [
                    'id' => $conversation->listing->id,
                    'title' => $conversation->listing->title,
                    'price' => (float) $conversation->listing->price,
                    'status' => $conversation->listing->status,
                    'chat_locked' => $chatLockReason !== null,
                    'chat_lock_reason' => $chatLockReason,
                ] : null,
                'interlocutor' => $otherParticipant ? [
                    'id' => $otherParticipant->id,
                    'name' => $otherParticipant->name,
                    'campus' => $otherParticipant->campus,
                    'avatar_url' => $otherParticipant->avatarUrl(80),
                    'is_blocked' => in_array($otherParticipant->status, ['suspended', 'banned'], true),
                    'block_type' => $otherParticipant->status === 'banned' ? 'permanent' : ($otherParticipant->status === 'suspended' ? 'temporary' : null),
                    'ban_expires_at' => $otherParticipant->status === 'suspended' ? $otherParticipant->ban_expires_at?->toISOString() : null,
                ] : null,
                'messages' => $messages,
            ],
        ]);
    }

    /**
     * Mengirim pesan baru ke percakapan dan menyiarkan event Pusher MessageSent.
     */
    public function sendMessage(Request $request, $id): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json([
                'status' => 'unauthenticated',
                'message' => 'Silakan masuk (login) terlebih dahulu.',
            ], 401);
        }

        if ($user->verification_status !== 'active') {
            return response()->json([
                'status' => 'forbidden',
                'message' => 'Akun Anda harus terverifikasi aktif untuk dapat mengirim pesan.',
            ], 403);
        }

        if ($user->role === 'admin') {
            return response()->json([
                'status' => 'forbidden',
                'message' => 'Akun administrator tidak diperbolehkan menggunakan fitur obrolan transaksi.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'message_text' => ['nullable', 'string', 'max:2000'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
        ], [
            'message_text.max' => 'Pesan maksimal 2000 karakter.',
            'image.image' => 'File harus berupa gambar.',
            'image.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'image.max' => 'Ukuran foto maksimal 2 MB.',
        ]);

        $validator->after(function ($validator) use ($request) {
            if (!$request->filled('message_text') && !$request->hasFile('image')) {
                $validator->errors()->add('message_text', 'Pesan atau foto harus diisi.');
            }
        });

        if ($validator->fails()) {
            return response()->json([
                'status' => 'validation_error',
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $conversation = Conversation::with('listing.auction')->find($id);
        if (!$conversation) {
            return response()->json([
                'status' => 'error',
                'message' => 'Percakapan tidak ditemukan.',
            ], 404);
        }

        if (!$conversation->isParticipant($user->id)) {
            return response()->json([
                'status' => 'forbidden',
                'message' => 'Anda tidak memiliki hak akses untuk mengirim pesan di percakapan ini.',
            ], 403);
        }

        if ($user->isSeller() && (int) $conversation->seller_id !== (int) $user->id) {
            return response()->json([
                'status' => 'forbidden',
                'message' => 'Anda sedang berada di Mode Penjual. Beralih ke Mode Pembeli terlebih dahulu untuk menghubungi penjual barang lain.',
            ], 403);
        }

        $chatLockReason = $this->getListingChatLockReason($conversation->listing, $user, $conversation);
        if ($chatLockReason !== null) {
            return response()->json([
                'status' => 'forbidden',
                'message' => $chatLockReason,
                'chat_locked' => true,
            ], 403);
        }

        $burstKey = 'chat-burst:' . $user->id;
        $minuteKey = 'chat-minute:' . $user->id;

        if (RateLimiter::tooManyAttempts($burstKey, 3) || RateLimiter::tooManyAttempts($minuteKey, 12)) {
            $seconds = max(RateLimiter::availableIn($burstKey), RateLimiter::availableIn($minuteKey), 1);
            return response()->json([
                'status' => 'too_many_requests',
                'message' => "Anda mengirim pesan terlalu cepat (anti-spam aktif). Silakan tunggu {$seconds} detik.",
                'retry_after' => $seconds,
            ], 429);
        }

        if (! Cache::add("chat-cooldown:{$user->id}", 1, 2)) {
            return response()->json([
                'status' => 'too_many_requests',
                'message' => 'Jeda pengiriman pesan minimal 2 detik (anti-spam aktif).',
                'retry_after' => 2,
            ], 429);
        }

        $normalizedText = mb_strtolower(trim((string) $request->message_text));
        if ($normalizedText !== '' && ! $request->hasFile('image')) {
            $lastSentKey = "chat-last-text:{$conversation->id}:{$user->id}";
            if (Cache::get($lastSentKey) === md5($normalizedText)) {
                return response()->json([
                    'status' => 'too_many_requests',
                    'message' => 'Pesan yang sama baru saja dikirim. Hindari mengirim pesan berulang.',
                    'retry_after' => 5,
                ], 429);
            }
            Cache::put($lastSentKey, md5($normalizedText), 5);
        }

        RateLimiter::hit($burstKey, 10);
        RateLimiter::hit($minuteKey, 60);

        $otherParticipant = $conversation->getOtherParticipant($user->id);

        if ($otherParticipant) {
            $otherParticipant->refreshBanStatus();

            if (in_array($otherParticipant->status, ['suspended', 'banned'], true)) {
                return response()->json([
                    'status' => 'forbidden',
                    'message' => $otherParticipant->status === 'banned'
                        ? 'Akun lawan bicara telah diblokir secara permanen oleh admin Lungsur.in karena melanggar ketentuan penggunaan platform. Percakapan ini tidak dapat dilanjutkan.'
                        : 'Akun lawan bicara sedang diblokir sementara oleh admin Lungsur.in. Percakapan tidak dapat dilanjutkan selama masa pemblokiran berlangsung.',
                ], 403);
            }
        }

        $imagePath = $request->hasFile('image')
            ? \App\Services\WebpImageService::storeAsWebp($request->file('image'), 'chat-images', 'public')
            : null;

        $message = Message::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $user->id,
            'message_text' => $request->message_text,
            'image_path' => $imagePath,
            'is_read' => false,
        ]);

        $conversation->update(['last_message_at' => now()]);
        $message->load('sender:id,name,campus');

        try {
            broadcast(new MessageSent($message))->toOthers();
        } catch (\Throwable $e) {
            report($e);
        }

        if ($otherParticipant) {
            try {
                $preview = $request->filled('message_text')
                    ? \Illuminate\Support\Str::limit($request->message_text, 60)
                    : 'Mengirimkan gambar';

                $otherParticipant->notify(new LungsurinNotification(
                    title: 'Pesan Baru dari ' . $user->name,
                    message: $preview,
                    type: 'chat',
                    role: ((int) $otherParticipant->id === (int) $conversation->seller_id) ? 'penjual' : 'pelanggan',
                    url: route('chat.index', ['conversation_id' => $conversation->id])
                ));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Pesan berhasil terkirim.',
            'data' => [
                'id' => $message->id,
                'conversation_id' => $conversation->id,
                'sender' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'campus' => $user->campus,
                ],
                'message_text' => $message->message_text,
                'image_path' => $message->image_path,
                'image_url' => $message->image_path
                    ? Storage::disk('public')->url($message->image_path)
                    : null,
                'is_read' => $message->is_read,
                'created_at' => $message->created_at?->toISOString(),
            ],
        ], 201);
    }

    /**
     * Menandai semua pesan dalam percakapan sebagai telah dibaca.
     */
    public function markAsRead(Request $request, $id): JsonResponse
    {
        $user = $this->resolveUser($request);
        if (!$user) {
            return response()->json([
                'status' => 'unauthenticated',
                'message' => 'Silakan masuk (login) terlebih dahulu.',
            ], 401);
        }

        $conversation = Conversation::find($id);
        if (!$conversation || !$conversation->isParticipant($user->id)) {
            return response()->json([
                'status' => 'error',
                'message' => 'Percakapan tidak ditemukan atau Anda bukan peserta.',
            ], 404);
        }

        $updatedCount = Message::where('conversation_id', $conversation->id)
            ->where('sender_id', '!=', $user->id)
            ->where('is_read', false)
            ->update(['is_read' => true]);

        return response()->json([
            'status' => 'success',
            'message' => "{$updatedCount} pesan ditandai telah dibaca.",
            'marked_count' => $updatedCount,
        ]);
    }

    /**
     * Melaporkan akun lawan bicara dalam suatu percakapan.
     */
    public function reportAccount(Request $request, $id): JsonResponse
    {
        $user = $this->resolveUser($request);

        if (!$user) {
            return response()->json([
                'status' => 'unauthenticated',
                'message' => 'Silakan masuk (login) terlebih dahulu.',
            ], 401);
        }

        // Mencari percakapan
        $conversation = Conversation::find($id);

        if (!$conversation) {
            return response()->json([
                'status' => 'error',
                'message' => 'Percakapan tidak ditemukan.',
            ], 404);
        }

        // Memastikan pelapor adalah peserta percakapan
        if (!$conversation->isParticipant($user->id)) {
            return response()->json([
                'status' => 'forbidden',
                'message' => 'Anda tidak memiliki akses untuk melaporkan akun dalam percakapan ini.',
            ], 403);
        }

        // Mengambil akun lawan bicara secara otomatis
        $reportedUser = $conversation->getOtherParticipant($user->id);

        if (!$reportedUser) {
            return response()->json([
                'status' => 'error',
                'message' => 'Akun yang akan dilaporkan tidak ditemukan.',
            ], 404);
        }

        // Mencegah laporan terhadap akun sendiri
        if ((int) $reportedUser->id === (int) $user->id) {
            return response()->json([
                'status' => 'error',
                'message' => 'Anda tidak dapat melaporkan akun sendiri.',
            ], 422);
        }

        // Alasan laporan akun
        $allowedReasons = [
            'Penipuan',
            'Spam',
            'Pelecehan atau kata-kata kasar',
            'Ancaman atau intimidasi',
            'Perilaku mencurigakan',
            'Lainnya',
        ];

        $validator = Validator::make($request->all(), [
            'reason' => [
                'required',
                'string',
                Rule::in($allowedReasons),
            ],
            'details' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ], [
            'reason.required' => 'Pilih alasan laporan terlebih dahulu.',
            'reason.in' => 'Alasan laporan tidak valid.',
            'details.max' => 'Detail laporan maksimal 1000 karakter.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'validation_error',
                'message' => $validator->errors()->first(),
                'errors' => $validator->errors(),
            ], 422);
        }

        $validated = $validator->validated();

        // Mencegah laporan pending yang sama dikirim berulang kali
        $duplicateReport = Report::where('report_type', 'account')
            ->where('reporter_id', $user->id)
            ->where('reported_user_id', $reportedUser->id)
            ->where('conversation_id', $conversation->id)
            ->where('status', 'pending')
            ->exists();

        if ($duplicateReport) {
            return response()->json([
                'status' => 'duplicate',
                'message' => 'Anda sudah melaporkan akun ini melalui percakapan tersebut. Laporan masih menunggu pemeriksaan admin.',
            ], 422);
        }

        // Menyimpan laporan akun
        $report = Report::create([
            'reporter_id' => $user->id,
            'reported_user_id' => $reportedUser->id,
            'report_type' => 'account',
            'conversation_id' => $conversation->id,
            'reported_message_id' => null,
            'reason' => $validated['reason'],
            'details' => $validated['details'] ?? null,
            'status' => 'pending',
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Laporan akun berhasil dikirim dan akan diperiksa oleh admin.',
            'data' => [
                'report_id' => $report->id,
                'report_type' => $report->report_type,
                'reported_user' => $reportedUser->name,
                'conversation_id' => $conversation->id,
                'status' => $report->status,
            ],
        ], 201);
    }

    /**
     * Mendapatkan jumlah total pesan masuk yang belum dibaca pengguna aktif.
     */
    public function unreadCount(Request $request): JsonResponse
    {
        $user = $this->resolveUser($request);

        if (!$user) {
            return response()->json([
                'status' => 'unauthenticated',
                'unread_count' => 0,
            ], 401);
        }

        $unreadCount = Message::whereHas('conversation', function ($query) use ($user) {
                if ($user->isSeller()) {
                    $query->where('seller_id', $user->id);
                } else {
                    $query->where('buyer_id', $user->id);
                }
            })
            ->where('sender_id', '!=', $user->id)
            ->where('is_read', false)
            ->count();

        return response()->json([
            'status' => 'success',
            'unread_count' => $unreadCount,
        ]);
    }
}