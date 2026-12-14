<?php

namespace App\Http\Controllers;

use App\Models\Kantin;
use App\Models\Menu;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use RuntimeException;

class MenuController extends Controller
{
    public function index(): View
    {
        $menus = Menu::with('kantin')->orderByDesc('id')->paginate(15);

        return view('menus.index', compact('menus'));
    }

    public function create(): View
    {
        $kantins = Kantin::orderBy('nama')->get();

        return view('menus.create', compact('kantins'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'kantin_id' => ['required', 'integer', 'exists:kantins,id'],
            'nama_menu' => ['required', 'string', 'max:255'],
            'harga' => ['required', 'numeric', 'min:0'],
            'stok' => ['nullable', 'integer', 'min:0'],
            'deskripsi' => ['nullable', 'string'],
            'gambar' => ['nullable', 'url', 'max:2048'],
            'gambar_file' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
        ]);

        $gambar = $request->hasFile('gambar_file')
            ? $this->storeMenuImage($request->file('gambar_file'))
            : ($validated['gambar'] ?? null);

        Menu::create([
            'kantin_id' => $validated['kantin_id'],
            'nama_menu' => $validated['nama_menu'],
            'harga' => $validated['harga'],
            'stok' => $validated['stok'] ?? null,
            'deskripsi' => $validated['deskripsi'] ?? null,
            'gambar' => $gambar,
        ]);

        return redirect()->route('menus.index')->with('success', 'Menu berhasil ditambahkan.');
    }

    public function show(Menu $menu): RedirectResponse
    {
        return redirect()->route('menus.edit', $menu);
    }

    public function edit(Menu $menu): View
    {
        $kantins = Kantin::orderBy('nama')->get();

        return view('menus.edit', compact('menu', 'kantins'));
    }

    public function update(Request $request, Menu $menu)
    {
        $validated = $request->validate([
            'kantin_id' => ['required', 'integer', 'exists:kantins,id'],
            'nama_menu' => ['required', 'string', 'max:255'],
            'harga' => ['required', 'numeric', 'min:0'],
            'stok' => ['nullable', 'integer', 'min:0'],
            'deskripsi' => ['nullable', 'string'],
            'gambar' => ['nullable', 'url', 'max:2048'],
            'gambar_file' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:2048'],
        ]);

        $gambarLama = $menu->gambar;
        if ($request->hasFile('gambar_file')) {
            $gambar = $this->storeMenuImage($request->file('gambar_file'));
        } elseif ($request->filled('gambar')) {
            $gambar = $validated['gambar'];
        } else {
            $gambar = $gambarLama;
        }

        $updated = $menu->update([
            'kantin_id' => $validated['kantin_id'],
            'nama_menu' => $validated['nama_menu'],
            'harga' => $validated['harga'],
            'stok' => $validated['stok'] ?? null,
            'deskripsi' => $validated['deskripsi'] ?? null,
            'gambar' => $gambar,
        ]);

        if (!$updated) {
            if ($gambar !== $gambarLama) {
                $this->deleteMenuImage($gambar);
            }

            throw new RuntimeException('Perubahan menu gagal disimpan.');
        }

        if ($gambar !== $gambarLama) {
            $this->deleteMenuImage($gambarLama);
        }

        return redirect()->route('menus.index')->with('success', 'Menu berhasil diperbarui.');
    }

    public function destroy(Menu $menu)
    {
        $gambar = $menu->gambar;
        if (!$menu->delete()) {
            throw new RuntimeException('Menu gagal dihapus.');
        }

        $this->deleteMenuImage($gambar);

        return redirect()->route('menus.index')->with('success', 'Menu berhasil dihapus.');
    }

    private function storeMenuImage(UploadedFile $file): string
    {
        $this->ensurePublicStorageLink();

        $path = $file->store('menus', 'public');
        if (!is_string($path) || $path === '') {
            throw new RuntimeException('Gambar menu gagal disimpan ke storage publik.');
        }

        return url('storage/' . $path);
    }

    private function ensurePublicStorageLink(): void
    {
        $link = public_path('storage');
        $linkTarget = file_exists($link) ? readlink($link) : false;
        if (is_link($link) || $linkTarget !== false) {
            return;
        }

        if (file_exists($link)) {
            throw new RuntimeException('Path public/storage sudah ada tetapi bukan symlink storage.');
        }

        if (Artisan::call('storage:link') !== 0 || !is_link($link)) {
            throw new RuntimeException('Symlink storage publik gagal dibuat. Jalankan php artisan storage:link.');
        }
    }

    private function deleteMenuImage(?string $gambar): void
    {
        if (!$gambar) {
            return;
        }

        $imageUrl = parse_url($gambar);
        $path = $imageUrl['path'] ?? null;
        if (!is_string($path)) {
            return;
        }

        if (isset($imageUrl['host']) && $imageUrl['host'] !== parse_url(config('app.url'), PHP_URL_HOST)) {
            return;
        }

        if (str_starts_with($path, '/storage/')) {
            $path = substr($path, strlen('/storage/'));
        } elseif (str_starts_with($path, 'storage/')) {
            $path = substr($path, strlen('storage/'));
        }

        $segments = explode('/', $path);
        if (!str_starts_with($path, 'menus/') || in_array('..', $segments, true)) {
            return;
        }

        $disk = Storage::disk('public');
        if ($disk->exists($path) && !$disk->delete($path)) {
            throw new RuntimeException('Gambar menu gagal dihapus dari storage publik.');
        }
    }
}
