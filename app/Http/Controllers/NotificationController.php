<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NotificationController extends Controller
{
    /**
     * Ambil daftar notifikasi terbaru & jumlah unread sesuai role aktif user.
     */
    public function index(Request $request): JsonResponse
    {
        $user = Auth::user();
        $activeRole = $user->isSeller() ? 'penjual' : 'pelanggan';

        $notifications = $user->notifications()
            ->where(function ($query) use ($activeRole) {
                $query->where('data->role', $activeRole)
                    ->orWhere('data->role', 'all');
            })
            ->latest()
            ->take(15)
            ->get()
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

        $unreadCount = $user->unreadNotifications()
            ->where(function ($query) use ($activeRole) {
                $query->where('data->role', $activeRole)
                    ->orWhere('data->role', 'all');
            })
            ->count();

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
        $notification = $user->notifications()->where('id', $id)->first();

        if ($notification && is_null($notification->read_at)) {
            $notification->markAsRead();
        }

        $activeRole = $user->isSeller() ? 'penjual' : 'pelanggan';
        $unreadCount = $user->unreadNotifications()
            ->where(function ($query) use ($activeRole) {
                $query->where('data->role', $activeRole)
                    ->orWhere('data->role', 'all');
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

        $user->unreadNotifications()
            ->where(function ($query) use ($activeRole) {
                $query->where('data->role', $activeRole)
                    ->orWhere('data->role', 'all');
            })
            ->update(['read_at' => now()]);

        return response()->json([
            'status' => 'success',
            'unread_count' => 0,
        ]);
    }
}
