<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AdditionalService;

class AdditionalServiceController extends Controller
{
    // Menampilkan seluruh layanan tambahan aktif
    public function index()
    {
        $services = AdditionalService::where(
            'is_active',
            true
        )
            ->orderBy('id', 'asc')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Data layanan tambahan berhasil diambil.',
            'data' => $services,
        ]);
    }

    // Menampilkan detail layanan tambahan
    public function show($id)
    {
        $service = AdditionalService::where(
            'is_active',
            true
        )->find($id);

        if (!$service) {
            return response()->json([
                'success' => false,
                'message' => 'Layanan tambahan tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail layanan tambahan berhasil diambil.',
            'data' => $service,
        ]);
    }
}
