<?php

namespace App\Http\Controllers;

use App\Models\Menu;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** MSP-22: backend JSON endpoints, integrated with the MSP-21 Eloquent models. */
class MenuController extends Controller
{
    private const IMAGE_FOLDER = 'menu-images';

    public function index(): JsonResponse
    {
        $menus = Menu::query()
            ->join('categories', 'menus.category_id', '=', 'categories.id')
            ->select('menus.id', 'menus.name', 'menus.category_id', 'categories.name as category_name', 'menus.price', 'menus.is_available', 'menus.image_path')
            ->orderBy('menus.name')
            ->orderBy('menus.id')
            ->get();

        return response()->json(['data' => $menus]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validatedMenu($request);

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store(self::IMAGE_FOLDER, 'public');
        }

        $menu = Menu::create($data + ['is_available' => true]);

        return response()->json(['message' => 'Menu berhasil ditambahkan.', 'data' => $menu], 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $menu = Menu::findOrFail($id);
        $data = $this->validatedMenu($request);
        $gambarLama = $menu->image_path;

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store(self::IMAGE_FOLDER, 'public');
        }

        $menu->update($data);

        // Ganti gambar: file upload lama tidak boleh tertinggal di disk.
        // Gambar bawaan di public/images/menu milik proyek, jadi tidak dihapus.
        if (isset($data['image_path']) && $gambarLama && $gambarLama !== $data['image_path'] && ! Menu::isBuiltInImagePath($gambarLama)) {
            Storage::disk('public')->delete($gambarLama);
        }

        return response()->json(['message' => 'Menu berhasil diperbarui.', 'data' => $menu->fresh()]);
    }

    /**
     * Kasir memakai endpoint ini untuk menandai menu habis atau tersedia lagi.
     * Nama, kategori, harga, dan gambar menu tetap hanya boleh diubah admin.
     */
    public function updateAvailability(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'is_available' => ['required', 'boolean'],
        ]);
        $menu = Menu::findOrFail($id);
        $menu->update(['is_available' => (bool) $data['is_available']]);

        return response()->json([
            'message' => $menu->is_available ? 'Menu ditandai tersedia.' : 'Menu ditandai habis.',
            'data' => $menu->fresh(),
        ]);
    }

    public function destroy(int $id): JsonResponse
    {
        $menu = Menu::findOrFail($id);
        $gambar = $menu->image_path;
        $menu->delete();

        if ($gambar && ! Menu::isBuiltInImagePath($gambar)) {
            Storage::disk('public')->delete($gambar);
        }

        return response()->json(['message' => 'Menu berhasil dihapus.']);
    }

    private function validatedMenu(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'category_id' => ['required', 'integer', 'min:1', Rule::exists('categories', 'id')],
            'price' => ['required', 'numeric', 'decimal:0,2', 'gt:0', 'max:9999999999.99'],
            'is_available' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);
    }
}
