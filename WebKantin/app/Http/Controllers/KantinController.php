<?php

namespace App\Http\Controllers;

use App\Models\Kantin;
use App\Models\ActivityLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class KantinController extends Controller
{
    /**
     * Display a listing of the kantins.
     */
    public function index()
    {
        $kantins = Kantin::withCount('menus')->paginate(10);
        return view('kantins.index', compact('kantins'));
    }

    /**
     * Show the form for creating a new kantin.
     */
    public function create()
    {
        return view('kantins.create');
    }

    /**
     * Store a newly created kantin in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama'        => 'required|string|max:255',
            'deskripsi'   => 'required|string',
            'rating'      => 'nullable|numeric|min:0|max:5',
            'is_open'     => 'boolean',
            'jam_buka'    => 'nullable|date_format:H:i',
            'jam_tutup'   => 'nullable|date_format:H:i',
            'hari_libur'  => 'nullable|string|max:255',
            'gambar'      => 'nullable|string',
            'gambar_file' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            // Fase 4.3 — aturan finansial & SLA per kantin.
            'platform_fee_percentage' => 'nullable|numeric|min:0|max:100',
            'sla_accept_minutes'      => 'nullable|integer|min:1|max:120',
            'sla_prepare_minutes'     => 'nullable|integer|min:1|max:240',
        ]);

        if ($request->filled('gambar')) {
            $imageUrl = $validated['gambar'];
        } elseif ($request->hasFile('gambar_file')) {
            $path = $request->file('gambar_file')->store('kantins', 'public');
            $imageUrl = url('storage/' . $path);
        } else {
            $imageUrl = null;
        }

        $kantin = Kantin::create([
            'nama'      => $validated['nama'],
            'deskripsi' => $validated['deskripsi'],
            'rating'    => $validated['rating'] ?? 0,
            'is_open'   => $request->boolean('is_open', true),
            'jam_buka'  => $validated['jam_buka'] ?? null,
            'jam_tutup' => $validated['jam_tutup'] ?? null,
            'hari_libur'=> $validated['hari_libur'] ?? null,
            'gambar'    => $imageUrl,
            'platform_fee_percentage' => $validated['platform_fee_percentage']
                ?? config('finance.platform_fee_percentage', 5.0),
            'sla_accept_minutes'  => $validated['sla_accept_minutes'] ?? 2,
            'sla_prepare_minutes' => $validated['sla_prepare_minutes'] ?? 15,
        ]);

        ActivityLog::create([
            'user_id'            => Auth::id(),
            'action_description' => "Created kantin '{$kantin->nama}'",
            'action_type'        => 'create',
        ]);

        return redirect()->route('kantins.index')
            ->with('success', 'Kantin created successfully!');
    }

    /**
     * Display the specified kantin.
     */
    public function show(Kantin $kantin)
    {
        $kantin->load('menus');
        return view('kantins.show', compact('kantin'));
    }

    /**
     * Show the form for editing the specified kantin.
     */
    public function edit(Kantin $kantin)
    {
        return view('kantins.edit', compact('kantin'));
    }

    /**
     * Update the specified kantin in storage.
     */
    public function update(Request $request, Kantin $kantin)
    {
        $validated = $request->validate([
            'nama'        => 'required|string|max:255',
            'deskripsi'   => 'required|string',
            'rating'      => 'nullable|numeric|min:0|max:5',
            'is_open'     => 'boolean',
            'jam_buka'    => 'nullable|date_format:H:i',
            'jam_tutup'   => 'nullable|date_format:H:i',
            'hari_libur'  => 'nullable|string|max:255',
            'gambar'      => 'nullable|string',
            'gambar_file' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
            // Fase 4.3 — aturan finansial & SLA per kantin.
            'platform_fee_percentage' => 'nullable|numeric|min:0|max:100',
            'sla_accept_minutes'      => 'nullable|integer|min:1|max:120',
            'sla_prepare_minutes'     => 'nullable|integer|min:1|max:240',
        ]);

        if ($request->filled('gambar')) {
            $imageUrl = $validated['gambar'];
        } elseif ($request->hasFile('gambar_file')) {
            $path = $request->file('gambar_file')->store('kantins', 'public');
            $imageUrl = url('storage/' . $path);
        } else {
            $imageUrl = $kantin->gambar;
        }

        $kantin->update([
            'nama'      => $validated['nama'],
            'deskripsi' => $validated['deskripsi'],
            'rating'    => $kantin->rating,
            'is_open'   => $request->boolean('is_open', $kantin->is_open),
            'jam_buka'  => $validated['jam_buka'] ?? null,
            'jam_tutup' => $validated['jam_tutup'] ?? null,
            'hari_libur'=> $validated['hari_libur'] ?? null,
            'gambar'    => $imageUrl,
            'platform_fee_percentage' => $validated['platform_fee_percentage']
                ?? $kantin->platform_fee_percentage,
            'sla_accept_minutes'  => $validated['sla_accept_minutes'] ?? $kantin->sla_accept_minutes,
            'sla_prepare_minutes' => $validated['sla_prepare_minutes'] ?? $kantin->sla_prepare_minutes,
        ]);

        ActivityLog::create([
            'user_id'            => Auth::id(),
            'action_description' => "Updated kantin '{$kantin->nama}'",
            'action_type'        => 'update',
        ]);

        return redirect()->route('kantins.index')
            ->with('success', 'Kantin updated successfully!');
    }

    /**
     * Toggle is_open status via AJAX.
     */
    public function toggleOpen($id)
    {
        $kantin = Kantin::findOrFail($id);
        $kantin->update(['is_open' => !$kantin->is_open]);

        return response()->json([
            'success' => true,
            'is_open' => $kantin->is_open,
            'message' => $kantin->is_open ? 'Kantin is now open!' : 'Kantin is now closed.',
        ]);
    }

    /**
     * Remove the specified kantin from storage.
     */
    public function destroy(Kantin $kantin)
    {
        $name = $kantin->nama;
        $kantin->delete();

        ActivityLog::create([
            'user_id'            => Auth::id(),
            'action_description' => "Deleted kantin '{$name}'",
            'action_type'        => 'delete',
        ]);

        return redirect()->route('kantins.index')
            ->with('success', 'Kantin deleted successfully!');
    }
}
