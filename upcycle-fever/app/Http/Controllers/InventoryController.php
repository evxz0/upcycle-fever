<?php

namespace App\Http\Controllers;

use App\Models\Material;
use App\Services\Game\InventoryService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function __construct(
        protected InventoryService $inventoryService
    ) {}

    /**
     * Halaman Antarmuka Gudang & Penyortiran Sampah (F-03 Trash Sorting)
     * Menampilkan kategori terpisah: Plastik, Kardus/Kertas, Logam, Kain Perca
     */
    public function index(Request $request): View
    {
        $userId = auth()->id();
        $inventory = $this->inventoryService->getUserInventory($userId);
        $allMaterials = Material::where('is_active', true)->get();

        // Kategori utama sesuai Acceptance Criteria F-03
        $categories = [
            'Plastik'       => ['icon' => '🧴', 'desc' => 'Botol PET, Tutup Botol HDPE, Kantong Plastik'],
            'Kertas/Karton' => ['icon' => '📦', 'desc' => 'Kardus Karton Bekas, Koran & Majalah'],
            'Logam'         => ['icon' => '🥫', 'desc' => 'Kaleng Minuman Aluminium, Tutup Kaleng'],
            'Tekstil'       => ['icon' => '🧵', 'desc' => 'Kain Perca Denim/Katun, Benang'],
        ];

        return view('inventory.index', compact('inventory', 'allMaterials', 'categories'));
    }

    /**
     * API Endpoint: Sortir & Tambah pasokan bahan baru ke kategori masing-masing (F-03 AC 2)
     */
    public function apiSortAndAdd(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'material_id' => 'required|integer|exists:materials,id',
            'category'    => 'required|string',
            'quantity'    => 'required|integer|min:1|max:50',
        ]);

        $material = Material::findOrFail($validated['material_id']);

        // Verifikasi keakuratan kategori saat menyortir (Trash Sorting Game/Logic)
        $normalizedInputCat = strtolower(str_replace('/', '', $validated['category']));
        $normalizedMaterialCat = strtolower(str_replace('/', '', $material->category));

        $isMatch = str_contains($normalizedMaterialCat, $normalizedInputCat) || 
                   str_contains($normalizedInputCat, $normalizedMaterialCat) ||
                   ($validated['category'] === 'Kain Perca' && $material->category === 'Tekstil') ||
                   ($validated['category'] === 'Kardus' && str_contains($material->category, 'Kertas'));

        if (!$isMatch) {
            return response()->json([
                'success' => false,
                'message' => "Kategori sampah tidak cocok! {$material->name} termasuk kategori {$material->category}.",
            ], 422);
        }

        $userId = auth()->id();
        if ($userId) {
            $invItem = $this->inventoryService->addToInventory(
                $userId,
                $material->id,
                $validated['quantity']
            );
        }

        return response()->json([
            'success'  => true,
            'message'  => "Berhasil menyortir dan menambahkan +{$validated['quantity']} {$material->name} ke kategori {$material->category}!",
            'material' => $material,
            'quantity' => $validated['quantity'],
        ]);
    }

    /**
     * POST /api/inventory/restock — Restok cepat bahan limbah langsung dari keranjang studio.
     */
    public function apiRestock(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'material_id' => 'required|integer|exists:materials,id',
        ]);

        $material = Material::findOrFail($validated['material_id']);
        $restockQty = 3;
        $cost = 10;
        $user = $request->user();

        if ($user) {
            $deducted = 0;
            if (($user->coins ?? 0) >= $cost) {
                $user->coins = max(0, $user->coins - $cost);
                $user->save();
                $deducted = $cost;
            }
            $this->inventoryService->addToInventory($user->id, $material->id, $restockQty);
            $updatedInventory = $this->inventoryService->getUserInventory($user->id);

            return response()->json([
                'success'           => true,
                'message'           => $deducted > 0
                    ? "Pasokan {$material->name} +{$restockQty} berhasil dipilah! (-{$deducted} Koin)"
                    : "Bantuan Komunitas SDG 12: Pasokan darurat {$material->name} +{$restockQty} diberikan gratis!",
                'coins'             => $user->coins,
                'updated_inventory' => $updatedInventory,
            ]);
        }

        return response()->json([
            'success'  => true,
            'message'  => "Pasokan {$material->name} +{$restockQty} ditambahkan ke sesi latihan!",
            'added'    => $restockQty,
        ]);
    }

    /**
     * POST /api/studio/upgrade — Tingkatkan kemampuan Eco-Studio (Pelanggan, Waktu, Dekorasi SDG 12).
     */
    public function apiUpgradeStudio(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'upgrade_key' => 'required|string|in:customer_care,studio_time,eco_decor',
        ]);

        $user = $request->user();
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'Silakan masuk akun pemain untuk menyimpan upgrade studio secara permanen.',
            ], 401);
        }

        $costs = [1 => 80, 2 => 160, 3 => 280];
        $prefs = $user->preferences ?? [];
        $upgrades = $prefs['upgrades'] ?? [
            'customer_care' => 0,
            'studio_time'   => 0,
            'eco_decor'     => 0,
        ];

        $key = $validated['upgrade_key'];
        $currentLv = (int) ($upgrades[$key] ?? 0);

        if ($currentLv >= 3) {
            return response()->json([
                'success' => false,
                'message' => 'Level upgrade ini sudah mencapai batas maksimal (LV3)!',
            ], 422);
        }

        $nextLv = $currentLv + 1;
        $price = $costs[$nextLv];

        if (($user->coins ?? 0) < $price) {
            return response()->json([
                'success' => false,
                'message' => "Koin belum cukup! Butuh {$price} Koin untuk naik ke LV{$nextLv}.",
            ], 422);
        }

        $user->coins -= $price;
        $upgrades[$key] = $nextLv;
        $prefs['upgrades'] = $upgrades;
        $user->preferences = $prefs;
        $user->save();

        // Jika upgrade studio_time, langsung tambahkan +20 detik ke sesi stage aktif
        $addedSeconds = 0;
        if ($key === 'studio_time') {
            $activeStage = \App\Models\StageSession::where('user_id', $user->id)
                ->where('status', 'active')
                ->latest('id')
                ->first();
            if ($activeStage && $activeStage->ends_at) {
                $addedSeconds = 20;
                $activeStage->update([
                    'duration_seconds' => $activeStage->duration_seconds + $addedSeconds,
                    'ends_at'          => $activeStage->ends_at->copy()->addSeconds($addedSeconds),
                ]);
            }
        }

        $labels = [
            'customer_care' => 'Keramahan Pelanggan',
            'studio_time'   => 'Jam Operasional Studio',
            'eco_decor'     => 'Dekorasi Hijau SDG 12',
        ];

        return response()->json([
            'success'       => true,
            'message'       => "🎉 {$labels[$key]} berhasil ditingkatkan ke LV{$nextLv}!",
            'coins'         => $user->coins,
            'upgrades'      => $upgrades,
            'added_seconds' => $addedSeconds,
        ]);
    }

    /**
     * POST /api/studio/campaign — Aktifkan Kampanye Edukasi SDG 12 untuk memicu buff acak.
     */
    public function apiActivateCampaign(Request $request): JsonResponse
    {
        $user = $request->user();
        $cost = 40;

        $buffPool = [
            [
                'code'  => 'fast_craft',
                'title' => '⚡ Tangan Terampil Sirkular',
                'desc'  => 'Kecepatan merakit produk di meja kerja 2x lebih ngebut!',
                'icon'  => '⚡',
            ],
            [
                'code'  => 'eco_mania',
                'title' => '🌿 Demam Upcycle SDG 12.5',
                'desc'  => 'Antusiasme warga meningkat! Kesabaran pelanggan turun lebih lambat.',
                'icon'  => '🌿',
            ],
            [
                'code'  => 'green_patron',
                'title' => '💎 Donatur Ekonomi Hijau',
                'desc'  => 'Apresiasi produk daur ulang tinggi (+15 Bonus Koin visual setiap sajian)!',
                'icon'  => '💎',
            ],
        ];

        $chosen = $buffPool[array_rand($buffPool)];

        if ($user) {
            if (($user->coins ?? 0) < $cost) {
                return response()->json([
                    'success' => false,
                    'message' => "Butuh {$cost} Koin untuk meluncurkan Kampanye SDG 12!",
                ], 422);
            }
            $user->coins -= $cost;
            $prefs = $user->preferences ?? [];
            $prefs['active_buff'] = $chosen;
            $user->preferences = $prefs;
            $user->save();

            return response()->json([
                'success' => true,
                'message' => "📣 Kampanye aktif: {$chosen['title']}!",
                'coins'   => $user->coins,
                'buff'    => $chosen,
            ]);
        }

        return response()->json([
            'success' => true,
            'message' => "📣 Simulasi Kampanye: {$chosen['title']}!",
            'buff'    => $chosen,
        ]);
    }
}
