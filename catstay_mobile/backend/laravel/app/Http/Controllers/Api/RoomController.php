<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Room;

class RoomController extends Controller
{
    // Menampilkan seluruh kamar aktif
    public function index()
    {
        $rooms = Room::where('is_active', true)
            ->orderBy('price_per_day', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Data kamar berhasil diambil.',
            'data' => $rooms,
        ]);
    }

    // Menampilkan detail kamar
    public function show($id)
    {
        $room = Room::where('is_active', true)
            ->find($id);

        if (!$room) {
            return response()->json([
                'success' => false,
                'message' => 'Kamar tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail kamar berhasil diambil.',
            'data' => $room,
        ]);
    }
}
