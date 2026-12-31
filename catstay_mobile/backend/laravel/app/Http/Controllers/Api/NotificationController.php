<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    // ==========================================
    // MENAMPILKAN DAFTAR NOTIFIKASI
    // ==========================================

    public function index(Request $request)
    {
        $notifications = $request->user()
            ->catstayNotifications()
            ->latest('id')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Daftar notifikasi berhasil diambil.',
            'data' => $notifications,
        ]);
    }

    // ==========================================
    // MENGHITUNG NOTIFIKASI BELUM DIBACA
    // ==========================================

    public function unreadCount(Request $request)
    {
        $count = $request->user()
            ->catstayNotifications()
            ->where('is_read', false)
            ->count();

        return response()->json([
            'success' => true,
            'message' => 'Jumlah notifikasi berhasil diambil.',
            'data' => [
                'unread_count' => $count,
            ],
        ]);
    }

    // ==========================================
    // MENAMPILKAN DETAIL NOTIFIKASI
    // ==========================================

    public function show(Request $request, $id)
    {
        $notification = $request->user()
            ->catstayNotifications()
            ->find($id);

        if (!$notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notifikasi tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail notifikasi berhasil diambil.',
            'data' => $notification,
        ]);
    }

    // ==========================================
    // MENANDAI NOTIFIKASI SUDAH DIBACA
    // ==========================================

    public function markAsRead(Request $request, $id)
    {
        $notification = $request->user()
            ->catstayNotifications()
            ->find($id);

        if (!$notification) {
            return response()->json([
                'success' => false,
                'message' => 'Notifikasi tidak ditemukan.',
            ], 404);
        }

        $request->user()
            ->catstayNotifications()
            ->where('id', $id)
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Notifikasi telah dibaca.',
            'data' => $notification->refresh(),
        ]);
    }

    // ==========================================
    // MENANDAI SEMUA NOTIFIKASI SUDAH DIBACA
    // ==========================================

    public function markAllAsRead(Request $request)
    {
        $updated = $request->user()
            ->catstayNotifications()
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => 'Seluruh notifikasi telah dibaca.',
            'data' => [
                'updated_count' => $updated,
            ],
        ]);
    }
}
