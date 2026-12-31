<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cat;
use Illuminate\Http\Request;
use Illuminate\Database\QueryException;

class CatController extends Controller
{
    // ==========================================
    // MENAMPILKAN DAFTAR KUCING
    // ==========================================

    public function index(Request $request)
    {
        $cats = $request->user()
            ->cats()
            ->latest('id')
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Data kucing berhasil diambil.',
            'data' => $cats,
        ]);
    }

    // ==========================================
    // MENAMBAHKAN DATA KUCING
    // ==========================================

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'breed' => 'required|string|max:100',
            'age' => 'required|string|max:50',
            'gender' => 'required|in:Jantan,Betina',
            'notes' => 'nullable|string|max:1000',
        ]);

        $cat = $request->user()
            ->cats()
            ->create($validated);

        return response()->json([
            'success' => true,
            'message' => 'Data kucing berhasil ditambahkan.',
            'data' => $cat->refresh(),
        ], 201);
    }

    // ==========================================
    // MENAMPILKAN DETAIL KUCING
    // ==========================================

    public function show(Request $request, $id)
    {
        $cat = $request->user()
            ->cats()
            ->find($id);

        if (!$cat) {
            return response()->json([
                'success' => false,
                'message' => 'Data kucing tidak ditemukan.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail kucing berhasil diambil.',
            'data' => $cat,
        ]);
    }

    // ==========================================
    // MEMPERBARUI DATA KUCING
    // ==========================================

    public function update(Request $request, $id)
    {
        $cat = $request->user()
            ->cats()
            ->find($id);

        if (!$cat) {
            return response()->json([
                'success' => false,
                'message' => 'Data kucing tidak ditemukan.',
            ], 404);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:100',
            'breed' => 'required|string|max:100',
            'age' => 'required|string|max:50',
            'gender' => 'required|in:Jantan,Betina',
            'notes' => 'nullable|string|max:1000',
        ]);

        $cat->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Data kucing berhasil diperbarui.',
            'data' => $cat->refresh(),
        ]);
    }

    // ==========================================
    // MENGHAPUS DATA KUCING
    // ==========================================

    public function destroy(Request $request, $id)
    {
        $cat = $request->user()
            ->cats()
            ->find($id);

        if (!$cat) {
            return response()->json([
                'success' => false,
                'message' => 'Data kucing tidak ditemukan.',
            ], 404);
        }

        if ($cat->bookings()->exists()) {
            return response()->json([
                'success' => false,
                'message' => 'Kucing memiliki riwayat pemesanan dan tidak dapat dihapus.',
            ], 409);
        }

        try {
            $cat->delete();
        } catch (QueryException $e) {
            if ((string) $e->getCode() !== '23000') {
                throw $e;
            }

            return response()->json([
                'success' => false,
                'message' => 'Data kucing masih terhubung dengan data lainnya.',
            ], 409);
        }

        return response()->json([
            'success' => true,
            'message' => 'Data kucing berhasil dihapus.',
        ]);
    }
}
