<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

class NotificationController extends Controller
{
    /**
     * Ambil daftar notifikasi terbaru & jumlah unread sesuai role aktif user.
     * Memfilter `data['role']` di sisi PHP agar aman di PostgreSQL (kolom `data` bertipe TEXT).
     */
    public function index(Request $request): JsonResponse
    {
        $user = Auth::user();
        $activeRole = $user->isSeller() ? 'penjual' : 'pelanggan';

        $matching = $user->notifications()
            ->latest()
            ->take(100)
            ->get()
            ->filter(function ($notification) use ($activeRole) {
                $role = $notification->data['role'] ?? 'all';

                return $role === $activeRole || $role === 'all';
            });

        $notifications = $matching
            ->take(15)
            ->values()
            ->map(function ($notification) {
                $data = $notification->data;

                return [
                    'id' => $notification->id,
                    'title' => $data['title'] ?? 'Notifikasi',
                    'message' => $data['message'] ?? '',
                    'type' => $data['type'] ?? 'info',
                    'role' => $data['role'] ?? 'all',
                    'url' => $data['url'] ?? '#',
                    'read_at' => $notification->read_at?->toIso8601String(),
                    'created_at' => $data['created_at'] ?? $notification->created_at?->toIso8601String(),
                    'time_ago' => $notification->created_at?->diffForHumans() ?? '',
                ];
            });

        $unreadCount = $matching->whereNull('read_at')->count();

        return response()->json([
            'status' => 'success',
            'active_role' => $activeRole,
            'unread_count' => $unreadCount,
            'notifications' => $notifications,
        ]);
    }

    /**
     * Tandai satu notifikasi sebagai sudah dibaca.
     */
    public function markAsRead(string $id): JsonResponse
    {
        $user = Auth::user();
        $notification = Str::isUuid($id)
            ? $user->notifications()->where('id', $id)->first()
            : null;

        if ($notification && is_null($notification->read_at)) {
            $notification->markAsRead();
        }

        $activeRole = $user->isSeller() ? 'penjual' : 'pelanggan';
        $unreadCount = $user->unreadNotifications()
            ->get()
            ->filter(function ($item) use ($activeRole) {
                $role = $item->data['role'] ?? 'all';

                return $role === $activeRole || $role === 'all';
            })
            ->count();

        return response()->json([
            'status' => 'success',
            'unread_count' => $unreadCount,
        ]);
    }

    /**
     * Tandai semua notifikasi untuk role aktif sebagai sudah dibaca.
     */
    public function markAllAsRead(): JsonResponse
    {
        $user = Auth::user();
        $activeRole = $user->isSeller() ? 'penjual' : 'pelanggan';

        $idsToMark = $user->unreadNotifications()
            ->get()
            ->filter(function ($item) use ($activeRole) {
                $role = $item->data['role'] ?? 'all';

                return $role === $activeRole || $role === 'all';
            })
            ->pluck('id');

        if ($idsToMark->isNotEmpty()) {
            $user->unreadNotifications()->whereIn('id', $idsToMark)->update(['read_at' => now()]);
        }

        return response()->json([
            'status' => 'success',
            'unread_count' => 0,
        ]);
    }
}
