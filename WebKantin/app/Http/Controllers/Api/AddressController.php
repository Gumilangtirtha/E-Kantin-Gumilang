<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Address;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AddressController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $addresses = Address::where('user_id', $request->user()->id)
            ->orderByDesc('is_primary')
            ->latest()
            ->get();

        return response()->json(['success' => true, 'data' => $addresses]);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:50'],
            'nama_penerima' => ['required', 'string', 'max:100'],
            'no_hp' => ['required', 'string', 'max:30'],
            'alamat_lengkap' => ['required', 'string', 'max:500'],
            'is_primary' => ['sometimes', 'boolean'],
        ]);

        $userId = $request->user()->id;
        $isPrimary = (bool) ($validated['is_primary'] ?? false);
        if ($isPrimary) {
            Address::where('user_id', $userId)->update(['is_primary' => false]);
        } elseif (!Address::where('user_id', $userId)->exists()) {
            $isPrimary = true;
        }

        $address = Address::create([
            'user_id' => $userId,
            'label' => $validated['label'],
            'nama_penerima' => $validated['nama_penerima'],
            'no_hp' => $validated['no_hp'],
            'alamat_lengkap' => $validated['alamat_lengkap'],
            'is_primary' => $isPrimary,
        ]);

        return response()->json(['success' => true, 'message' => 'Alamat berhasil ditambahkan.', 'data' => $address], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $address = Address::where('user_id', $request->user()->id)->findOrFail($id);
        $validated = $request->validate([
            'label' => ['required', 'string', 'max:50'],
            'nama_penerima' => ['required', 'string', 'max:100'],
            'no_hp' => ['required', 'string', 'max:30'],
            'alamat_lengkap' => ['required', 'string', 'max:500'],
            'is_primary' => ['sometimes', 'boolean'],
        ]);

        $isPrimary = (bool) ($validated['is_primary'] ?? $address->is_primary);
        if ($isPrimary) {
            Address::where('user_id', $request->user()->id)->where('id', '!=', $address->id)->update(['is_primary' => false]);
        }

        $address->update([
            'label' => $validated['label'],
            'nama_penerima' => $validated['nama_penerima'],
            'no_hp' => $validated['no_hp'],
            'alamat_lengkap' => $validated['alamat_lengkap'],
            'is_primary' => $isPrimary,
        ]);

        return response()->json(['success' => true, 'message' => 'Alamat berhasil diperbarui.', 'data' => $address->fresh()]);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $address = Address::where('user_id', $request->user()->id)->findOrFail($id);
        $wasPrimary = $address->is_primary;
        $userId = $request->user()->id;
        $address->delete();

        if ($wasPrimary) {
            $next = Address::where('user_id', $userId)->first();
            if ($next) $next->update(['is_primary' => true]);
        }

        return response()->json(['success' => true, 'message' => 'Alamat berhasil dihapus.']);
    }
}
