<?php

use App\Http\Controllers\AchievementController;
use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BlueprintController;
use App\Http\Controllers\CraftingController;
use App\Http\Controllers\EcoTrendController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\ServingController;
use App\Http\Controllers\StageController;
use App\Http\Controllers\ToolShopController;
use Illuminate\Support\Facades\Route;

// Home
Route::get('/', fn () => view('home'))->name('home');

// PBI-028: Papan Peringkat Global Publik (akses tanpa login)
Route::get('/leaderboard', [LeaderboardController::class, 'index'])->name('leaderboard.index');

// Katalog & Master Data Bahan Limbah (PBI-004)
Route::get('/materials', [MaterialController::class, 'index'])->name('materials.index');

// Galeri Katalog Upcycling Blueprint Publik (PBI-020 / F-07)
Route::get('/blueprints', [BlueprintController::class, 'index'])->name('blueprints.index');

// F-03: Gudang & Pemilahan Sampah (Trash Sorting)
Route::get('/inventory/warehouse', [InventoryController::class, 'index'])->name('inventory.warehouse');
Route::post('/inventory/sort', [InventoryController::class, 'apiSortAndAdd'])->name('inventory.sort');

// F-09: Katalog Tool Shop (PBI-025)
Route::get('/tool-shop', [ToolShopController::class, 'index'])->name('tool-shop.index');

// Meja Kerja (Workbench Crafting) (PBI-004 & PBI-005)
Route::get('/game/workbench', [MaterialController::class, 'workbench'])->name('game.workbench');

// API Endpoints Pengelolaan Bahan, Inventaris, dan Crafting (PBI-004 & PBI-005)
Route::prefix('api')->name('api.')->group(function () {
    Route::get('/materials', [MaterialController::class, 'apiIndex'])->name('materials.index');
    Route::post('/materials', [MaterialController::class, 'apiStore'])
        ->middleware(['auth', 'role:admin'])
        ->name('materials.store');
    Route::get('/inventory', [MaterialController::class, 'apiInventory'])->name('inventory.index');
    Route::post('/workbench/validate', [MaterialController::class, 'apiValidateWorkbench'])->name('workbench.validate');
    Route::post('/workbench/craft', [CraftingController::class, 'apiCraft'])->name('workbench.craft');
    Route::get('/recipes', [CraftingController::class, 'apiRecipes'])->name('recipes.index');
    Route::get('/blueprints/{recipe}/fun-fact', [BlueprintController::class, 'apiFunFact'])->name('blueprints.fun-fact');
    Route::get('/tools', [CraftingController::class, 'apiTools'])->name('tools.index');
    Route::get('/tool-shop', [ToolShopController::class, 'apiIndex'])->name('tool-shop.index');
    Route::get('/tool-shop/recipes', [ToolShopController::class, 'apiRecipes'])->name('tool-shop.recipes');

    // Penyerahan Produk ke Pelanggan (PBI-006)
    Route::get('/game/customers', [ServingController::class, 'apiCustomers'])->name('game.customers');
    Route::post('/game/serve', [ServingController::class, 'apiServe'])->name('game.serve');
    Route::post('/game/customers/expire', [ServingController::class, 'apiExpire'])->name('game.customers.expire');

    // Sistem Manajemen Waktu Stage & Spawn Pesanan Berkala (PBI-010)
    Route::post('/game/stage/start', [StageController::class, 'apiStart'])->name('game.stage.start');
    Route::post('/game/stage/spawn', [StageController::class, 'apiSpawnOrder'])->name('game.stage.spawn');
    Route::post('/game/stage/finish', [StageController::class, 'apiFinish'])->name('game.stage.finish');

    // Studio Restock, Upgrade & SDG 12 Campaign Buffs
    Route::post('/inventory/restock', [InventoryController::class, 'apiRestock'])->name('inventory.restock');
    Route::post('/studio/upgrade', [InventoryController::class, 'apiUpgradeStudio'])->name('studio.upgrade');
    Route::post('/studio/campaign', [InventoryController::class, 'apiActivateCampaign'])->name('studio.campaign');

    // F-05: Kuis SDG 12 Pelanggan Spesial (PBI-013, PBI-014, PBI-015)
    Route::get('/game/quiz/question', [QuizController::class, 'apiGetQuestion'])->name('game.quiz.question');
    Route::post('/game/quiz/answer', [QuizController::class, 'apiSubmitAnswer'])->name('game.quiz.answer');
    Route::get('/game/quiz/config', [QuizController::class, 'apiGetConfig'])->name('game.quiz.config');

    // F-06: AI Eco-Trend & News Alert (PBI-016, PBI-017, PBI-018)
    Route::get('/game/eco-trend/active', [EcoTrendController::class, 'apiActive'])->name('game.eco-trend.active');
    Route::post('/eco-trends/refresh', [EcoTrendController::class, 'apiRefresh'])->name('eco-trends.refresh');

    // PBI-028: Papan Peringkat Global Publik (tanpa login, tanpa data pribadi)
    Route::get('/leaderboard', [LeaderboardController::class, 'apiIndex'])->name('leaderboard.index');

    // F-01, F-09 (PBI-026) & PBI-029: Endpoint API yang wajib login
    Route::middleware('auth')->group(function () {
        Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update.api');
        Route::get('/achievements', [AchievementController::class, 'apiIndex'])->name('achievements.index');
        Route::post('/tool-shop/upgrade', [ToolShopController::class, 'apiUpgrade'])->name('tool-shop.upgrade');
        Route::post('/tool-shop/recipes/unlock', [ToolShopController::class, 'apiUnlockRecipe'])->name('tool-shop.recipes.unlock');
    });
});

// Auth
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Guest trial
Route::get('/guest/start', [AuthController::class, 'startGuest'])->name('guest.start');
Route::middleware('guest.trial')->group(function () {
    Route::get('/game/trial', fn () => view('game.trial'))->name('game.trial');
    Route::post('/game/trial/complete', [AuthController::class, 'completeTrial'])->name('guest.trial.complete');
});
Route::get('/game/check-trial', [AuthController::class, 'checkGuestTrial'])->name('guest.check');

// Player
Route::middleware('auth')->group(function () {
    Route::get('/game/lobby', fn () => view('game.lobby'))->name('game.lobby');

    // F-01: Profile Management
    Route::get('/profile', [ProfileController::class, 'show'])->name('profile.show');
    Route::get('/profile/eco-impact', [ProfileController::class, 'impact'])->name('profile.impact');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // PBI-029: Galeri Lencana dan Daftar Pencapaian
    Route::get('/achievements', [AchievementController::class, 'index'])->name('achievements.index');
});

// Admin
Route::middleware(['auth', 'role:admin'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/players', [AdminController::class, 'players'])->name('players');
    Route::patch('/players/{user}/toggle', [AdminController::class, 'toggleActive'])->name('players.toggle');

    // Kelola Master Data & Konten Admin (Kategori Gudang Pilah, Ensiklopedia, Blueprint, Tool Shop, Lencana)
    Route::get('/content', [ContentController::class, 'index'])->name('content');

    Route::post('/categories', [ContentController::class, 'storeCategory'])->name('categories.store');
    Route::put('/categories/{category}', [ContentController::class, 'updateCategory'])->name('categories.update');
    Route::delete('/categories/{category}', [ContentController::class, 'destroyCategory'])->name('categories.destroy');

    Route::post('/materials', [ContentController::class, 'storeMaterial'])->name('materials.store');
    Route::put('/materials/{material}', [ContentController::class, 'updateMaterial'])->name('materials.update');
    Route::delete('/materials/{material}', [ContentController::class, 'destroyMaterial'])->name('materials.destroy');

    Route::post('/recipes', [ContentController::class, 'storeRecipe'])->name('recipes.store');
    Route::put('/recipes/{recipe}', [ContentController::class, 'updateRecipe'])->name('recipes.update');
    Route::delete('/recipes/{recipe}', [ContentController::class, 'destroyRecipe'])->name('recipes.destroy');

    Route::post('/tools', [ContentController::class, 'storeTool'])->name('tools.store');
    Route::put('/tools/{tool}', [ContentController::class, 'updateTool'])->name('tools.update');
    Route::delete('/tools/{tool}', [ContentController::class, 'destroyTool'])->name('tools.destroy');

    Route::post('/achievements', [ContentController::class, 'storeAchievement'])->name('achievements.store');
    Route::put('/achievements/{achievement}', [ContentController::class, 'updateAchievement'])->name('achievements.update');
    Route::delete('/achievements/{achievement}', [ContentController::class, 'destroyAchievement'])->name('achievements.destroy');
});
