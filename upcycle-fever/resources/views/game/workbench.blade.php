@extends('layouts.app')
@section('title', 'Bengkel Daur Ulang')

@push('styles')
<link rel="stylesheet" href="{{ asset('title/studio.css') }}">
<style>
    @keyframes speedBonusFloatUp {
        0%   { opacity: 0; transform: translate(-50%, 16px) scale(0.9); }
        15%  { opacity: 1; transform: translate(-50%, 0) scale(1.06); }
        80%  { opacity: 1; transform: translate(-50%, -22px) scale(1); }
        100% { opacity: 0; transform: translate(-50%, -40px) scale(0.96); }
    }
    .animate-speed-bonus {
        animation: speedBonusFloatUp 2.6s ease-out forwards;
    }

    /* PBI-030: Animasi singkat & confetti ringan pop-up lencana */
    @keyframes achievementPopIn {
        0%   { opacity: 0; transform: scale(0.88) translateY(14px); }
        100% { opacity: 1; transform: scale(1) translateY(0); }
    }
    @keyframes achievementIconBounce {
        0%, 100% { transform: translateY(0) scale(1); }
        50%      { transform: translateY(-4px) scale(1.04); }
    }
    @keyframes achievementConfettiFall {
        0%   { opacity: 0; transform: translateY(-12vh) rotate(0deg); }
        12%  { opacity: 1; }
        85%  { opacity: 1; }
        100% { opacity: 0; transform: translateY(105vh) rotate(calc(var(--confetti-rot, 30deg) * 6)); }
    }
    .achievement-modal-card {
        animation: achievementPopIn 0.28s cubic-bezier(.34,1.56,.64,1) both;
    }
    .achievement-icon-badge {
        animation: achievementIconBounce 1.8s ease-in-out infinite;
    }
    .achievement-confetti-piece {
        position: absolute;
        top: -12px;
        width: 10px;
        height: 16px;
        border-radius: 3px;
        opacity: 0;
        animation: achievementConfettiFall 2.4s ease-out forwards;
    }
    @media (prefers-reduced-motion: reduce) {
        .achievement-modal-card,
        .achievement-icon-badge,
        .achievement-confetti-piece {
            animation: none !important;
            transition: none !important;
        }
        .achievement-confetti-layer {
            display: none !important;
        }
    }

</style>
@endpush

@section('content')
@php
    $userPrefs = $user?->preferences ?? [];
    $initialUpgrades = $userPrefs['upgrades'] ?? ['customer_care' => 0, 'studio_time' => 0, 'eco_decor' => 0];
    $initialBuff = $userPrefs['active_buff'] ?? null;
@endphp

<div x-data="{
    inventory: @js($inventory ?? []).map(item => ({
        id: item.material_id || item.id,
        name: item.material ? item.material.name : (item.name || 'Bahan'),
        category: item.material ? item.material.category : (item.category || 'Limbah'),
        icon: item.material ? item.material.icon : (item.icon || '📦'),
        eco_impact: item.material ? item.material.eco_impact : (item.eco_impact || 10),
        description: item.material ? item.material.description : (item.description || ''),
        quantity: item.quantity !== undefined ? item.quantity : 1
    })),

    tools: @js($tools ?? []),
    recipes: @js($recipes ?? []),
    selectedToolId: null,
    isCrafting: false,
    craftProgress: 0,
    craftedProduct: null,

    // PBI-019: Modal Upcycling Blueprint (Fun-Fact & Nilai Guna) — dikumpulkan hingga akhir stage
    showBlueprintModal: false,
    blueprintData: null,
    pendingBlueprints: [],
    currentBlueprintIndex: 0,

    // F-05: State Kuis Pelanggan Spesial (PBI-013, PBI-014, PBI-015)
    specialCustomer: null,
    showQuizModal: false,

    // F-06: State AI Eco-Trend & News Alert (PBI-016 & PBI-017)
    activeEcoTrend: @js($activeEcoTrend ?? null),
    showEcoTrendModal: @js(isset($activeEcoTrend) && $activeEcoTrend !== null),
    currentQuiz: null,
    quizAnswered: false,
    quizResult: null,
    usedQuizIds: [],
    specialCustomerSpawned: false,
    quizConfig: {
        spawnChance: 0.30,
        spawnMinPercent: 30,
        spawnMaxPercent: 70,
        bonusDuration: 10,
        bonusFactor: 0.5,
        penaltyDuration: 5,
        penaltyFactor: 1.5,
    },
    patienceModifier: 1.0,
    patienceModifierTimer: null,
    patienceModifierType: null,

    // 3-Tab Studio Hub Modal (Resep, Upgrade Studio, Kampanye SDG 12)
    showStudioHub: false,
    hubTab: 'recipes', // 'recipes' | 'upgrades' | 'campaign'
    upgrades: @js($initialUpgrades),
    activeBuff: @js($initialBuff),
    isUpgrading: false,
    isRestockingId: null,

    // 4 Slot Meja Kerja
    workbenchSlots: [null, null, null, null],
    assemblyMessage: '',
    assemblyStatus: '',

    // Pelanggan, Piring Saji, Mata Uang
    customers: @js($customers ?? []),
    servingPlates: [null, null],
    playerCoins: {{ ($user->coins ?? 265) }},
    playerEcoPoints: {{ ($user->eco_points ?? 10) }},
    playerXp: {{ ($user->xp ?? 0) }},
    rewardPopup: null,
    penaltyPopup: null,
    speedBonusFloat: null,
    servingOrderId: null,
    slotFeedback: {},

    // Stage Timer & Rekap
    stageSessionId: {{ $stage['id'] ?? 'null' }},
    stageNumber: {{ $stage['stage_number'] ?? 1 }},
    stageDuration: {{ $stage['duration_seconds'] ?? 120 }},
    stageTimeRemaining: {{ $stage['remaining_seconds'] ?? 120 }},
    spawnInterval: {{ $stage['spawn_interval_seconds'] ?? 15 }},
    nextSpawnCountdown: {{ $stage['spawn_interval_seconds'] ?? 15 }},
    stageEnded: false,
    reportError: false,
    stageRecap: null,
    isRestartingStage: false,
    stageTimerInterval: null,
    stageOrdersCompleted: {{ $stage['orders_completed'] ?? 0 }},
    stageOrdersExpired: {{ $stage['orders_expired'] ?? 0 }},
    stageCoinsEarned: {{ $stage['coins_earned'] ?? 0 }},
    stageEcoEarned: {{ $stage['eco_points_earned'] ?? 0 }},
    stageXpEarned: {{ $stage['xp_earned'] ?? 0 }},

    // PBI-030: Antrean Pop-up Lencana Baru Terbuka di Akhir Sesi Stage
    unlockedAchievementQueue: [],
    currentAchievementIndex: 0,
    showAchievementModal: false,
    achievementModalTimer: null,
    prefersReducedMotion: (typeof window !== 'undefined' && window.matchMedia)
        ? window.matchMedia('(prefers-reduced-motion: reduce)').matches
        : false,

    get currentUnlockedAchievement() {
        if (!this.unlockedAchievementQueue.length) return null;
        return this.unlockedAchievementQueue[this.currentAchievementIndex] || null;
    },

    get filledSlotsCount() {
        return this.workbenchSlots.filter(s => s !== null).length;
    },

    get canAssemble() {
        return !this.stageEnded && this.filledSlotsCount >= 1 && this.selectedToolId !== null;
    },

    get selectedTool() {
        return this.tools.find(t => t.id === this.selectedToolId) || null;
    },

    get formattedStageTime() {
        const secs = Math.max(0, Math.floor(this.stageTimeRemaining));
        const mins = Math.floor(secs / 60);
        const rem = secs % 60;
        return `${String(mins).padStart(2, '0')}:${String(rem).padStart(2, '0')}`;
    },

    get stageTimePercent() {
        return Math.max(0, Math.min(100, (this.stageTimeRemaining / Math.max(1, this.stageDuration)) * 100));
    },

    get customerSlots() {
        return [0, 1, 2].map(idx => this.customers.find(c => c.slot_index === idx && c.status === 'waiting') || null);
    },

    patiencePercent(customer) {
        if (!customer || !customer.patience_max) return 0;
        return Math.max(0, Math.min(100, (customer.patience_remaining / customer.patience_max) * 100));
    },

    // Cek apakah pesanan pelanggan sudah tersedia di salah satu piring saji
    matchingPlateIndex(customer) {
        if (!customer || customer.status !== 'waiting') return -1;
        return this.servingPlates.findIndex(p => p && p.id === customer.recipe_id);
    },

    recipeForCustomer(customer) {
        if (!customer) return null;
        return this.recipes.find(r => r.id === customer.recipe_id) || null;
    },

    // F-06: Helper Eco-Trend (PBI-016 & PBI-017)
    formatTrendMultiplier(val) {
        const num = parseFloat(val || 1);
        return Number.isInteger(num) ? String(num) : String(num);
    },

    categoryMatchesTrend(matCat, targetCat) {
        if (!matCat || !targetCat) return false;
        const mat = String(matCat).toLowerCase().trim();
        const target = String(targetCat).toLowerCase().trim();
        if (mat === target || mat.includes(target) || target.includes(mat)) return true;
        const aliases = {
            plastik: ['plastik'],
            kardus: ['kertas', 'karton', 'kardus'],
            kertas: ['kertas', 'karton', 'kardus'],
            kaleng: ['logam', 'kaleng', 'aluminium'],
            logam: ['logam', 'kaleng', 'aluminium'],
            kain: ['tekstil', 'kain', 'perca'],
            tekstil: ['tekstil', 'kain', 'perca'],
            kaca: ['kaca', 'beling']
        };
        for (const [key, list] of Object.entries(aliases)) {
            if (target.includes(key) && list.some(a => mat.includes(a))) return true;
        }
        return false;
    },

    isOrderEcoTrend(customer) {
        if (!this.activeEcoTrend || !this.activeEcoTrend.is_active || !customer) return false;
        const ings = customer.ingredients && customer.ingredients.length
            ? customer.ingredients
            : (this.recipeForCustomer(customer)?.ingredients || []);
        return ings.some(ing => this.categoryMatchesTrend(ing.category, this.activeEcoTrend.target_material_category));
    },

    async fetchActiveEcoTrend() {
        try {
            const res = await fetch('{{ route('api.game.eco-trend.active') }}', {
                headers: { 'Accept': 'application/json' }
            });
            const data = await res.json();
            if (data.success && data.data) {
                this.activeEcoTrend = data.data;
            }
        } catch (e) {}
    },

    closeEcoTrendModal() {
        this.showEcoTrendModal = false;
    },

    openHub(tab = 'recipes') {
        this.hubTab = tab;
        this.showStudioHub = true;
    },

    upgradePrice(lv) {
        const prices = { 0: 80, 1: 160, 2: 280 };
        return prices[lv] || null;
    },

    setSlotFeedback(slotIndex, type, text) {
        this.slotFeedback[slotIndex] = { type, text };
        setTimeout(() => {
            if (this.slotFeedback[slotIndex] && this.slotFeedback[slotIndex].text === text) {
                delete this.slotFeedback[slotIndex];
            }
        }, 2800);
    },

    showNotification(msg, status = 'info') {
        this.assemblyMessage = msg;
        this.assemblyStatus = status;
        setTimeout(() => {
            if (this.assemblyMessage === msg) {
                this.assemblyMessage = '';
                this.assemblyStatus = '';
            }
        }, 3200);
    },

    moveToWorkbench(item) {
        if (this.stageEnded || this.isCrafting) return;
        if (item.quantity <= 0) {
            this.quickRestock(item);
            return;
        }
        const emptyIdx = this.workbenchSlots.findIndex(s => s === null);
        if (emptyIdx === -1) {
            this.showNotification('Meja kerja penuh (maks 4 bahan)! Kosongkan slot dulu.', 'warning');
            return;
        }
        item.quantity--;
        this.workbenchSlots[emptyIdx] = { ...item };
    },

    // Fitur Quick-Load dari Buku Resep: langsung taruh bahan & pilih alat
    quickLoadRecipe(recipe) {
        if (this.stageEnded || this.isCrafting) return;
        this.clearWorkbench();

        let missing = [];
        (recipe.ingredients || []).forEach(ing => {
            const qty = (ing.pivot && ing.pivot.quantity) ? ing.pivot.quantity : 1;
            const invItem = this.inventory.find(i => i.id === ing.id);
            for (let c = 0; c < qty; c++) {
                if (invItem && invItem.quantity > 0) {
                    const slotIdx = this.workbenchSlots.findIndex(s => s === null);
                    if (slotIdx !== -1) {
                        invItem.quantity--;
                        this.workbenchSlots[slotIdx] = { ...invItem };
                    }
                } else {
                    missing.push(ing.name);
                }
            }
        });

        if (recipe.tool_id) {
            this.selectedToolId = recipe.tool_id;
        }

        this.showStudioHub = false;
        if (missing.length > 0) {
            this.showNotification(`Stok kurang: ${missing.join(', ')}. Klik keranjang bahan habis untuk restok!`, 'warning');
        } else {
            this.showNotification(`Bahan & alat untuk ${recipe.name} siap dirakit!`, 'success');
        }
    },

    async quickRestock(item) {
        if (this.isRestockingId === item.id) return;
        this.isRestockingId = item.id;
        try {
            const res = await fetch('{{ route('api.inventory.restock') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                },
                body: JSON.stringify({ material_id: item.id })
            });
            const data = await res.json();
            if (res.ok && data.success) {
                if (data.updated_inventory) {
                    this.inventory = data.updated_inventory.map(it => ({
                        id: it.material_id || it.id,
                        name: it.material ? it.material.name : (it.name || 'Bahan'),
                        category: it.material ? it.material.category : (it.category || 'Limbah'),
                        icon: it.material ? it.material.icon : (it.icon || '📦'),
                        eco_impact: it.material ? it.material.eco_impact : (it.eco_impact || 10),
                        description: it.material ? it.material.description : '',
                        quantity: it.quantity !== undefined ? it.quantity : 0
                    }));
                } else {
                    item.quantity += (data.added || 3);
                }
                if (data.coins !== undefined) this.playerCoins = data.coins;
                this.showNotification(data.message, 'success');
            } else {
                this.showNotification(data.message || 'Gagal restok bahan.', 'error');
            }
        } catch (e) {
            item.quantity += 2;
            this.showNotification(`Pasokan darurat ${item.name} +2 ditambahkan!`, 'info');
        } finally {
            this.isRestockingId = null;
        }
    },

    async buyStudioUpgrade(key) {
        if (this.isUpgrading) return;
        this.isUpgrading = true;
        try {
            const res = await fetch('{{ route('api.studio.upgrade') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                },
                body: JSON.stringify({ upgrade_key: key })
            });
            const data = await res.json();
            if (res.ok && data.success) {
                this.upgrades = data.upgrades;
                this.playerCoins = data.coins;
                if (data.added_seconds) {
                    this.stageDuration += data.added_seconds;
                    this.stageTimeRemaining += data.added_seconds;
                }
                this.showNotification(data.message, 'success');
            } else {
                this.showNotification(data.message || 'Belum dapat upgrade.', 'warning');
            }
        } catch (e) {
            this.showNotification('Gagal menghubungi server upgrade.', 'error');
        } finally {
            this.isUpgrading = false;
        }
    },

    async triggerCampaignBuff() {
        if (this.isUpgrading) return;
        this.isUpgrading = true;
        try {
            const res = await fetch('{{ route('api.studio.campaign') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                }
            });
            const data = await res.json();
            if (res.ok && data.success) {
                this.activeBuff = data.buff;
                if (data.coins !== undefined) this.playerCoins = data.coins;
                this.showNotification(data.message, 'success');
            } else {
                this.showNotification(data.message || 'Koin belum mencukupi untuk kampanye.', 'warning');
            }
        } catch (e) {
            this.showNotification('Gagal mengaktifkan kampanye.', 'error');
        } finally {
            this.isUpgrading = false;
        }
    },

    removeFromWorkbench(index) {
        const item = this.workbenchSlots[index];
        if (!item || this.isCrafting) return;
        const inv = this.inventory.find(i => i.id === item.id);
        if (inv) inv.quantity++;
        this.workbenchSlots[index] = null;
    },

    clearWorkbench() {
        if (this.isCrafting) return;
        this.workbenchSlots.forEach((slot, idx) => {
            if (slot) this.removeFromWorkbench(idx);
        });
    },

    async refreshTools() {
        try {
            const res = await fetch('{{ route('api.tools.index') }}', {
                headers: { 'Accept': 'application/json' }
            });
            const payload = await res.json();
            if (res.ok && payload.success && Array.isArray(payload.data)) {
                payload.data.forEach(fresh => {
                    const existing = this.tools.find(t => t.id === fresh.id);
                    if (existing) {
                        existing.name = fresh.name;
                        existing.user_level = fresh.user_level;
                        existing.max_level = fresh.max_level;
                        existing.craft_duration_ms = fresh.craft_duration_ms;
                        existing.duration_multiplier = fresh.duration_multiplier;
                        existing.speed_bonus_percent = fresh.speed_bonus_percent;
                    }
                });
            }
        } catch (e) {}
    },

    effectiveCraftDurationMs(tool) {
        const base = (tool && tool.craft_duration_ms) ? Number(tool.craft_duration_ms) : 2000;
        const isFast = this.activeBuff && this.activeBuff.code === 'fast_craft';
        return Math.max(600, Math.round(isFast ? base * 0.75 : base));
    },

    async executeCrafting() {
        if (!this.canAssemble || this.isCrafting) return;
        const materialIds = this.workbenchSlots.filter(s => s !== null).map(s => s.id);
        const activeTool = this.selectedTool;
        const durationMs = this.effectiveCraftDurationMs(activeTool);
        const startedAt = Date.now();

        this.isCrafting = true;
        this.craftProgress = 5;
        const timerStep = setInterval(() => {
            const elapsed = Date.now() - startedAt;
            const pct = Math.min(95, Math.round((elapsed / durationMs) * 100));
            this.craftProgress = Math.max(this.craftProgress, pct);
        }, 60);

        try {
            const res = await fetch('{{ route('api.workbench.craft') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                },
                body: JSON.stringify({
                    material_ids: materialIds,
                    stage_session_id: this.stageSessionId,
                    tool_id: this.selectedToolId
                })
            });

            const data = await res.json();

            if (!res.ok || !data.success) {
                clearInterval(timerStep);
                this.showNotification(data.message || 'Kombinasi bahan & perkakas belum sesuai resep!', 'error');
                this.isCrafting = false;
                this.craftProgress = 0;
                return;
            }

            // Sinkronkan durasi aktual dari backend agar perubahan level alat langsung akurat
            const targetDuration = (data.crafting_meta && data.crafting_meta.craft_duration_ms)
                ? Math.max(600, Math.round((this.activeBuff && this.activeBuff.code === 'fast_craft') ? data.crafting_meta.craft_duration_ms * 0.75 : data.crafting_meta.craft_duration_ms))
                : durationMs;
            const remainingWait = Math.max(0, targetDuration - (Date.now() - startedAt));
            if (remainingWait > 0) {
                await new Promise(resolve => setTimeout(resolve, remainingWait));
            }

            clearInterval(timerStep);
            this.craftProgress = 100;

            if (data.crafting_meta && activeTool) {
                activeTool.user_level = data.crafting_meta.tool_level;
                activeTool.craft_duration_ms = data.crafting_meta.craft_duration_ms;
                activeTool.speed_bonus_percent = data.crafting_meta.speed_bonus_percent;
            }

            const emptyPlate = this.servingPlates.findIndex(p => p === null);
            if (emptyPlate !== -1) {
                this.servingPlates[emptyPlate] = data.product;
            } else {
                this.craftedProduct = data.product;
            }
            this.workbenchSlots = [null, null, null, null];
            if (data.updated_inventory) {
                this.inventory = data.updated_inventory.map(item => ({
                    id: item.material_id || item.id,
                    name: item.material ? item.material.name : (item.name || 'Bahan'),
                    category: item.material ? item.material.category : (item.category || 'Limbah'),
                    icon: item.material ? item.material.icon : (item.icon || '📦'),
                    eco_impact: item.material ? item.material.eco_impact : (item.eco_impact || 10),
                    description: item.material ? item.material.description : (item.description || ''),
                    quantity: item.quantity !== undefined ? item.quantity : 0
                }));
            }
            let blueprintSavedNote = '';
            if (data.show_blueprint_modal && data.blueprint) {
                const bpName = data.blueprint.craft_name || data.product.name;
                if (!this.pendingBlueprints.some(bp => bp.craft_name === bpName)) {
                    this.pendingBlueprints.push(data.blueprint);
                    blueprintSavedNote = ' · Blueprint baru disimpan untuk akhir stage!';
                }
            }
            const speedNote = (data.crafting_meta && data.crafting_meta.speed_bonus_percent > 0)
                ? ` (⚡ LV${data.crafting_meta.tool_level} -${data.crafting_meta.speed_bonus_percent}%)`
                : '';
            this.showNotification(`✨ ${data.product.name} siap di Piring Saji!${speedNote}${blueprintSavedNote}`, 'success');
        } catch (e) {
            clearInterval(timerStep);
            this.showNotification('Terjadi kesalahan jaringan saat merakit.', 'error');
        } finally {
            setTimeout(() => {
                this.isCrafting = false;
                this.craftProgress = 0;
            }, 150);
        }
    },

    // Klik langsung piring keramik -> otomatis sajikan ke pelanggan yang paling mendesak yang memesan produk tsb
    clickPlateToServe(plateIndex) {
        const product = this.servingPlates[plateIndex];
        if (!product || this.stageEnded) return;

        const matchingCustomers = this.customers
            .filter(c => c.status === 'waiting' && c.recipe_id === product.id)
            .sort((a, b) => a.patience_remaining - b.patience_remaining);

        if (matchingCustomers.length === 0) {
            this.showNotification(`Belum ada pelanggan yang memesan ${product.name}. Tunggu pelanggan berikutnya atau buang dengan klik kanan.`, 'warning');
            return;
        }

        this.serveToCustomer(plateIndex, matchingCustomers[0]);
    },

    discardPlate(plateIndex) {
        if (!this.servingPlates[plateIndex]) return;
        const nm = this.servingPlates[plateIndex].name;
        this.servingPlates[plateIndex] = null;
        this.showNotification(`${nm} dikosongkan dari piring saji.`, 'info');
    },

    async serveToCustomer(plateIndex, customer) {
        if (this.stageEnded || this.servingOrderId === customer.id) return;
        const product = this.servingPlates[plateIndex];
        if (!product) return;

        if (customer.patience_remaining <= 0 || customer.status !== 'waiting') {
            this.showNotification(`${customer.customer_name} sudah pergi!`, 'error');
            return;
        }

        if (product.id !== customer.recipe_id) {
            this.showNotification(`Bukan pesanan ${customer.customer_name}!`, 'error');
            return;
        }

        this.servingOrderId = customer.id;
        try {
            const res = await fetch('{{ route('api.game.serve') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                },
                body: JSON.stringify({
                    order_id: customer.id,
                    recipe_id: product.id,
                    client_patience_remaining: customer.patience_remaining
                })
            });

            const data = await res.json();
            if (data.success) {
                this.servingPlates[plateIndex] = null;
                const decorBonus = (this.upgrades.eco_decor || 0) * 5;
                const buffBonus = (this.activeBuff && this.activeBuff.code === 'green_patron') ? 15 : 0;

                this.rewardPopup = data.reward;
                this.playerCoins += data.reward.coins + decorBonus + buffBonus;
                this.playerEcoPoints += data.reward.eco_points;
                this.playerXp += data.reward.xp;
                this.stageOrdersCompleted++;
                this.stageCoinsEarned += data.reward.coins;
                this.stageEcoEarned += data.reward.eco_points;
                this.stageXpEarned += data.reward.xp;
                setTimeout(() => this.rewardPopup = null, 2600);

                if (data.speed_bonus || (data.reward && data.reward.speed_bonus_awarded)) {
                    this.speedBonusFloat = {
                        label: data.reward.speed_bonus_label || '+Speed Bonus!',
                        bonus_coins: data.reward.bonus_coins || 0,
                        bonus_score: data.reward.bonus_score || 0
                    };
                    setTimeout(() => this.speedBonusFloat = null, 2500);
                }

                this.setSlotFeedback(customer.slot_index, 'success', `🎉 +${data.reward.coins} Koin · +${data.reward.eco_points} Eco`);
                const idx = this.customers.findIndex(c => c.id === customer.id);
                if (idx !== -1) {
                    if (data.new_customer) this.customers[idx] = data.new_customer;
                    else this.customers.splice(idx, 1);
                }
            } else {
                this.showNotification(data.message || 'Gagal menyajikan pesanan.', 'error');
            }
        } catch (e) {
            this.showNotification('Terjadi gangguan jaringan.', 'error');
        } finally {
            this.servingOrderId = null;
        }
    },

    async notifyExpiredOrder(customer) {
        if (!customer || customer.status !== 'waiting') return;
        customer.status = 'expired';
        this.setSlotFeedback(customer.slot_index, 'expired', '😤 Pelanggan Pergi!');
        this.stageOrdersExpired++;
        try {
            const res = await fetch('{{ route('api.game.customers.expire') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                },
                body: JSON.stringify({ order_id: customer.id })
            });
            const data = await res.json();
            if (data.success && data.penalty) {
                this.penaltyPopup = data.penalty;
                setTimeout(() => this.penaltyPopup = null, 2600);
                this.playerCoins = Math.max(0, this.playerCoins - (data.penalty.coins || 0));
                this.playerEcoPoints = Math.max(0, this.playerEcoPoints - (data.penalty.eco_points || 0));
            }
            const idx = this.customers.findIndex(c => c.id === customer.id);
            if (idx !== -1) {
                if (data.new_customer) this.customers[idx] = data.new_customer;
                else this.customers.splice(idx, 1);
            }
        } catch (e) {}
    },

    async triggerPeriodicSpawn() {
        if (this.stageEnded || !this.stageSessionId) return;
        try {
            const res = await fetch('{{ route('api.game.stage.spawn') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                },
                body: JSON.stringify({ stage_session_id: this.stageSessionId })
            });
            const data = await res.json();
            if (data.stage_ended) {
                this.endStage(data.recap, data.newly_unlocked_achievements || []);
                return;
            }
            if (data.success && data.customers) {
                this.customers = data.customers;
            }
        } catch (e) {}
    },

    async finishStageOnBackend() {
        if (!this.stageSessionId || this.stageRecap) return;
        this.reportError = false;
        this.endStage(null);
        try {
            const res = await fetch('{{ route('api.game.stage.finish') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                },
                body: JSON.stringify({ stage_session_id: this.stageSessionId })
            });
            const data = await res.json();
            if (!res.ok || !data.recap) throw new Error();
            this.endStage(data.recap, data.newly_unlocked_achievements || []);
        } catch (e) {
            this.reportError = !this.stageRecap;
        }
    },

    endStage(recap, newlyUnlockedAchievements = []) {
        this.stageEnded = true;
        this.stageTimeRemaining = 0;
        this.stageRecap = recap;
        this.reportError = false;
        this.showBlueprintModal = false;
        this.showStudioHub = false;
        this.showEcoTrendModal = false;
        this.$nextTick(() => this.$refs.reportDialog.focus());
        this.specialCustomer = null;
        this.showQuizModal = false;
        this.currentQuiz = null;
        this.quizAnswered = false;
        this.quizResult = null;
        this.patienceModifier = 1.0;
        if (this.patienceModifierTimer) {
            clearTimeout(this.patienceModifierTimer);
            this.patienceModifierTimer = null;
        }
        if (this.stageTimerInterval) clearInterval(this.stageTimerInterval);

        if (Array.isArray(newlyUnlockedAchievements) && newlyUnlockedAchievements.length > 0) {
            this.queueUnlockedAchievements(newlyUnlockedAchievements);
        }
    },

    openPendingBlueprints() {
        if (!this.pendingBlueprints.length) return;
        this.currentBlueprintIndex = 0;
        this.blueprintData = this.pendingBlueprints[0];
        this.showBlueprintModal = true;
    },

    advanceBlueprintModal() {
        if (this.currentBlueprintIndex + 1 < this.pendingBlueprints.length) {
            this.currentBlueprintIndex++;
            this.blueprintData = this.pendingBlueprints[this.currentBlueprintIndex];
        } else {
            this.showBlueprintModal = false;
            this.blueprintData = null;
        }
    },

    closeBlueprintModal() {
        this.showBlueprintModal = false;
        this.blueprintData = null;
    },

    queueUnlockedAchievements(achievements) {
        if (this.achievementModalTimer) {
            clearTimeout(this.achievementModalTimer);
            this.achievementModalTimer = null;
        }
        this.unlockedAchievementQueue = achievements;
        this.currentAchievementIndex = 0;

        // Muncul setelah modal hasil sesi stage tampil (instan bila reduced motion aktif)
        const delayMs = this.prefersReducedMotion ? 0 : 450;
        this.achievementModalTimer = setTimeout(() => {
            this.showAchievementModal = true;
            this.achievementModalTimer = null;
        }, delayMs);
    },

    advanceAchievementModal() {
        if (this.currentAchievementIndex + 1 < this.unlockedAchievementQueue.length) {
            this.currentAchievementIndex++;
        } else {
            this.showAchievementModal = false;
            this.unlockedAchievementQueue = [];
            this.currentAchievementIndex = 0;
        }
    },

    // F-05: Kuis Pelanggan Spesial SDG 12 (PBI-013, PBI-014, PBI-015)
    checkSpawnSpecialCustomer() {
        if (this.specialCustomer || this.specialCustomerSpawned || this.stageEnded) return;

        const progressPercent = ((this.stageDuration - this.stageTimeRemaining) / Math.max(1, this.stageDuration)) * 100;

        if (progressPercent >= this.quizConfig.spawnMinPercent && progressPercent <= this.quizConfig.spawnMaxPercent) {
            if (Math.random() <= this.quizConfig.spawnChance) {
                this.specialCustomer = {
                    name: 'Duta SDG 12',
                    avatar: '🌟',
                    title: 'Pelanggan Spesial',
                    badge: 'Kuis Edukasi',
                    dialog: 'Jawab kuis SDG 12 untuk perlambatan waktu kesabaran!'
                };
                this.specialCustomerSpawned = true;
                this.showNotification('🌟 Duta SDG 12 hadir! Klik banner kuning di atas untuk Kuis Spesial!', 'info');
            }
        }
    },

    async openQuizModal() {
        if (this.showQuizModal || this.stageEnded || !this.specialCustomer) return;

        try {
            const res = await fetch(`{{ route('api.game.quiz.question') }}?used_ids=${encodeURIComponent(JSON.stringify(this.usedQuizIds))}`, {
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                }
            });
            const data = await res.json();
            if (data.success && data.question) {
                this.currentQuiz = data.question;
                this.usedQuizIds.push(data.question.id);
                this.quizAnswered = false;
                this.quizResult = null;
                this.showQuizModal = true;
            } else {
                this.showNotification('Belum ada soal kuis yang dapat dimuat.', 'warning');
            }
        } catch (e) {
            this.showNotification('Gagal memuat kuis SDG 12.', 'error');
        }
    },

    async submitQuizAnswer(optionIdx) {
        if (this.quizAnswered || !this.currentQuiz) return;
        this.quizAnswered = true;

        try {
            const res = await fetch('{{ route('api.game.quiz.answer') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                },
                body: JSON.stringify({
                    question_id: this.currentQuiz.id,
                    answer_index: optionIdx
                })
            });

            const data = await res.json();
            if (data.success) {
                this.quizResult = {
                    selected: optionIdx,
                    is_correct: data.is_correct,
                    correct_index: data.correct_index,
                    explanation: data.explanation
                };

                const mod = data.modifier;
                this.applyPatienceModifier(mod.factor, mod.duration, mod.type);

                if (data.is_correct) {
                    this.showNotification('🎉 Benar! Penurunan kesabaran melambat 50% selama 10 detik!', 'success');
                } else {
                    this.showNotification('⚠️ Kurang tepat! Penurunan kesabaran dipercepat 1.5x selama 5 detik!', 'warning');
                }
            }
        } catch (e) {
            this.showNotification('Terjadi gangguan saat memvalidasi jawaban.', 'error');
        }
    },

    applyPatienceModifier(factor, duration, type) {
        this.patienceModifier = factor;
        this.patienceModifierType = type;

        if (this.patienceModifierTimer) {
            clearTimeout(this.patienceModifierTimer);
            this.patienceModifierTimer = null;
        }

        this.patienceModifierTimer = setTimeout(() => {
            this.patienceModifier = 1.0;
            this.patienceModifierType = null;
            this.patienceModifierTimer = null;
        }, duration * 1000);
    },

    closeQuizModal() {
        this.showQuizModal = false;
        this.specialCustomer = null;
        this.currentQuiz = null;
        this.quizResult = null;
        this.quizAnswered = false;
    },

    async restartStage(nextStage = false) {
        this.isRestartingStage = true;
        const nextNum = nextStage ? Math.min(20, this.stageNumber + 1) : this.stageNumber;
        try {
            const res = await fetch('{{ route('api.game.stage.start') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                },
                body: JSON.stringify({ stage_number: nextNum, duration_seconds: this.stageDuration })
            });
            const data = await res.json();
            if (data.success) {
                window.location.reload();
            }
        } catch (e) {
            this.isRestartingStage = false;
        }
    },

    init() {
        window.addEventListener('focus', () => this.refreshTools());
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) this.refreshTools();
        });
        if (!this.activeEcoTrend) {
            this.fetchActiveEcoTrend().then(() => {
                if (this.activeEcoTrend && !this.stageEnded) this.showEcoTrendModal = true;
            });
        }
        const slowPatience = (this.activeBuff && this.activeBuff.code === 'eco_mania') || (this.upgrades.customer_care > 0);
        let tickCount = 0;

        const startedAt = Date.now() - (this.stageDuration - this.stageTimeRemaining) * 1000;
        this.stageTimerInterval = setInterval(() => {
            if (this.stageEnded) return;
            this.stageTimeRemaining = Math.max(0, this.stageDuration - Math.floor((Date.now() - startedAt) / 1000));
            if (!this.stageTimeRemaining) return this.finishStageOnBackend();
            if (this.showQuizModal || this.showEcoTrendModal) return;
            tickCount++;

            if (!this.specialCustomer && !this.specialCustomerSpawned) {
                this.checkSpawnSpecialCustomer();
            }

            this.customers.forEach(customer => {
                if (customer.status === 'waiting') {
                    // Jika punya upgrade keramahan / kampanye eco_mania, setiap tick ke-4 kesabaran dihemat
                    if (slowPatience && tickCount % 4 === 0) return;

                    if (customer.patience_remaining > 0) {
                        customer.patience_remaining = Math.max(0, customer.patience_remaining - (1 * this.patienceModifier));
                    } else {
                        this.notifyExpiredOrder(customer);
                    }
                }
            });

            if (this.nextSpawnCountdown > 0) {
                this.nextSpawnCountdown--;
            } else {
                this.nextSpawnCountdown = this.spawnInterval;
                this.triggerPeriodicSpawn();
            }
        }, 1000);
    }
}" class="studio-viewport">
    @include('game.partials.studio', ['trial' => false])

    {{-- ═══ FLOATING SPEED BONUS & REWARD TOASTS ═══ --}}
    <div x-show="speedBonusFloat" x-cloak data-testid="speed-bonus-floating"
         class="fixed top-24 left-1/2 z-50 pointer-events-none animate-speed-bonus">
        <div class="feedback">
            <div x-text="speedBonusFloat ? speedBonusFloat.label : '+Speed Bonus!'"></div>
            <div x-text="speedBonusFloat ? `+${speedBonusFloat.bonus_coins} Koin · +${speedBonusFloat.bonus_score} Skor` : ''"></div>
        </div>
    </div>

    <div x-show="rewardPopup" x-cloak x-transition data-testid="reward-popup" role="status" class="feedback payout"
         x-text="rewardPopup ? `+${rewardPopup.coins} Koin · +${rewardPopup.eco_points} Eco` : ''"></div>
    <div x-show="penaltyPopup" x-cloak x-transition data-testid="penalty-popup" role="status" class="feedback payout penalty"
         x-text="penaltyPopup ? `-${penaltyPopup.coins} Koin · -${penaltyPopup.eco_points} Eco · -${penaltyPopup.score} Skor` : ''"></div>

    <div x-show="showStudioHub" x-cloak @keydown.escape.window="showStudioHub = false"
         class="fixed inset-0 z-50 bg-[#0d2d33]/70 backdrop-blur-sm grid place-items-center p-3 sm:p-5">
        <div @click.away="showStudioHub = false" class="hub-modal-card" role="dialog" aria-label="Buku Studio">
            <div class="hub-header-ribbon">
                <h3>Buku Studio</h3>
                <span class="balance"><i class="sprite" data-icon="🪙"></i><span x-text="playerCoins"></span></span>
                <button type="button" class="pixel-btn square" @click="showStudioHub = false" aria-label="Tutup buku">×</button>
            </div>

            {{-- Body: Sidebar Tab Kiri + Area Kartu Kanan --}}
            <div class="grid grid-cols-1 md:grid-cols-12 flex-1 min-h-0 overflow-hidden">

                <aside class="md:col-span-3 p-4 border-b md:border-b-0 md:border-r-2 border-amber-300/60 flex md:flex-col gap-2 justify-center md:justify-start bg-[#fffdf4]/70">
                    <button type="button"
                            @click="hubTab = 'recipes'"
                            :class="hubTab === 'recipes' ? 'active' : 'hover:bg-amber-100/70'"
                            class="hub-tab-btn">
                        Resep Kreasi
                    </button>

                    <button type="button"
                            @click="hubTab = 'upgrades'"
                            :class="hubTab === 'upgrades' ? 'active' : 'hover:bg-amber-100/70'"
                            class="hub-tab-btn">
                        Upgrade Studio
                    </button>

                    <button type="button"
                            @click="hubTab = 'campaign'"
                            :class="hubTab === 'campaign' ? 'active' : 'hover:bg-amber-100/70'"
                            class="hub-tab-btn">
                        Kampanye SDG 12
                    </button>
                </aside>

                {{-- Konten Tab Kanan --}}
                <div class="md:col-span-9 p-5 overflow-y-auto space-y-4">

                    <div x-show="hubTab === 'recipes'" class="space-y-3">
                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                            <template x-for="r in recipes" :key="r.id">
                                <div class="recipe-card">
                                    <div>
                                        <i class="sprite text-4xl mb-2" :data-icon="r.output_icon"></i>
                                        <h4 class="font-display font-extrabold text-base text-[#472b16] leading-snug" x-text="r.name"></h4>

                                        {{-- Syarat Bahan & Alat --}}
                                        <div class="my-2.5 flex flex-wrap justify-center gap-1">
                                            <template x-for="ing in r.ingredients" :key="ing.id">
                                                <span>
                                                    <i class="sprite" :data-icon="ing.icon"></i> <span x-text="ing.name"></span>
                                                    <span x-show="ing.pivot?.quantity > 1" x-text="`×${ing.pivot?.quantity}`"></span>
                                                </span>
                                            </template>
                                            <template x-if="r.tool">
                                                <span>
                                                    <i class="sprite" :data-icon="r.tool.icon"></i> <span x-text="r.tool.name"></span>
                                                </span>
                                            </template>
                                        </div>

                                        <p class="text-[11px] text-gray-500 line-clamp-2 mb-2" x-text="r.description"></p>
                                    </div>

                                    <div class="pt-2 border-t border-amber-100 space-y-2">
                                        <div class="balance">
                                            <i class="sprite" data-icon="🪙"></i><span x-text="r.coin_reward"></span>
                                            <i class="sprite" data-icon="🌱"></i><span x-text="r.eco_points"></span>
                                        </div>
                                        <button type="button"
                                                @click="quickLoadRecipe(r)"
                                                class="pixel-btn honey w-full">
                                            Pasang ke Meja
                                        </button>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- TAB 2: UPGRADE STUDIO LV1-LV3 (Seperti Gambar 4 "Upgrade Abilities") --}}
                    <div x-show="hubTab === 'upgrades'" x-cloak class="space-y-3.5">
                        <div class="flex flex-wrap items-center justify-between gap-2 bg-emerald-50 border-2 border-emerald-200 rounded-2xl px-3.5 py-2">
                            <span class="text-xs font-extrabold text-emerald-900">
                                🛒 Ingin melihat upgrade Gunting Cepat, Dispenser Lem Efisien, &amp; Kuas Cat Presisi?
                            </span>
                            <a href="{{ route('tool-shop.index') }}"
                               class="btn-tactile btn-green px-3.5 py-1.5 rounded-xl font-display font-extrabold text-xs whitespace-nowrap">
                                Buka Katalog Tool Shop →
                            </a>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3.5">
                        {{-- Card 1: Keramahan Pelanggan --}}
                        <div class="bg-white rounded-2xl border-2 border-amber-200 p-4 shadow-sm flex flex-col justify-between text-center">
                            <div>
                                <div class="w-16 h-16 mx-auto rounded-full bg-sky-100 border-2 border-sky-300 grid place-items-center text-3xl mb-2">🧑‍🤝‍🧑</div>
                                <span class="inline-block bg-emerald-200 text-emerald-900 text-xs font-extrabold px-3 py-0.5 rounded-full mb-3">Pelanggan</span>

                                <div class="space-y-2.5 text-left text-xs">
                                    <div class="flex items-start gap-2" :class="upgrades.customer_care >= 1 ? 'text-[#472b16] font-extrabold' : 'text-gray-400'">
                                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black" :class="upgrades.customer_care >= 1 ? 'bg-pink-500 text-white' : 'bg-gray-200 text-gray-600'">LV1</span>
                                        <span>Kesabaran warga lebih awet +15%</span>
                                    </div>
                                    <div class="flex items-start gap-2" :class="upgrades.customer_care >= 2 ? 'text-[#472b16] font-extrabold' : 'text-gray-400'">
                                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black" :class="upgrades.customer_care >= 2 ? 'bg-pink-500 text-white' : 'bg-gray-200 text-gray-600'">LV2</span>
                                        <span>Toleransi antrean lebih ramah</span>
                                    </div>
                                    <div class="flex items-start gap-2" :class="upgrades.customer_care >= 3 ? 'text-[#472b16] font-extrabold' : 'text-gray-400'">
                                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black" :class="upgrades.customer_care >= 3 ? 'bg-pink-500 text-white' : 'bg-gray-200 text-gray-600'">LV3</span>
                                        <span>Pelanggan VIP pecinta upcycle</span>
                                    </div>
                                </div>
                            </div>

                            <button type="button"
                                    @click="buyStudioUpgrade('customer_care')"
                                    :disabled="upgrades.customer_care >= 3 || isUpgrading"
                                    class="mt-4 w-full py-2 rounded-xl font-display font-extrabold text-sm"
                                    :class="upgrades.customer_care >= 3 ? 'bg-gray-200 text-gray-500' : 'btn-tactile btn-gold'">
                                <span x-text="upgrades.customer_care >= 3 ? 'Maksimal (LV3)' : `Upgrade 🪙 ${upgradePrice(upgrades.customer_care)}`"></span>
                            </button>
                        </div>

                        {{-- Card 2: Waktu Operasional Studio --}}
                        <div class="bg-white rounded-2xl border-2 border-amber-200 p-4 shadow-sm flex flex-col justify-between text-center">
                            <div>
                                <div class="w-16 h-16 mx-auto rounded-full bg-amber-100 border-2 border-amber-300 grid place-items-center text-3xl mb-2">⏱️</div>
                                <span class="inline-block bg-emerald-200 text-emerald-900 text-xs font-extrabold px-3 py-0.5 rounded-full mb-3">Waktu Babak</span>

                                <div class="space-y-2.5 text-left text-xs">
                                    <div class="flex items-start gap-2" :class="upgrades.studio_time >= 1 ? 'text-[#472b16] font-extrabold' : 'text-gray-400'">
                                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black" :class="upgrades.studio_time >= 1 ? 'bg-pink-500 text-white' : 'bg-gray-200 text-gray-600'">LV1</span>
                                        <span>Waktu babak bertambah +20 detik</span>
                                    </div>
                                    <div class="flex items-start gap-2" :class="upgrades.studio_time >= 2 ? 'text-[#472b16] font-extrabold' : 'text-gray-400'">
                                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black" :class="upgrades.studio_time >= 2 ? 'bg-pink-500 text-white' : 'bg-gray-200 text-gray-600'">LV2</span>
                                        <span>Waktu babak bertambah +40 detik</span>
                                    </div>
                                    <div class="flex items-start gap-2" :class="upgrades.studio_time >= 3 ? 'text-[#472b16] font-extrabold' : 'text-gray-400'">
                                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black" :class="upgrades.studio_time >= 3 ? 'bg-pink-500 text-white' : 'bg-gray-200 text-gray-600'">LV3</span>
                                        <span>Waktu babak bertambah +60 detik</span>
                                    </div>
                                </div>
                            </div>

                            <button type="button"
                                    @click="buyStudioUpgrade('studio_time')"
                                    :disabled="upgrades.studio_time >= 3 || isUpgrading"
                                    class="mt-4 w-full py-2 rounded-xl font-display font-extrabold text-sm"
                                    :class="upgrades.studio_time >= 3 ? 'bg-gray-200 text-gray-500' : 'btn-tactile btn-gold'">
                                <span x-text="upgrades.studio_time >= 3 ? 'Maksimal (LV3)' : `Upgrade 🪙 ${upgradePrice(upgrades.studio_time)}`"></span>
                            </button>
                        </div>

                        {{-- Card 3: Dekorasi Hijau SDG 12 --}}
                        <div class="bg-white rounded-2xl border-2 border-amber-200 p-4 shadow-sm flex flex-col justify-between text-center">
                            <div>
                                <div class="w-16 h-16 mx-auto rounded-full bg-emerald-100 border-2 border-emerald-300 grid place-items-center text-3xl mb-2">🪴</div>
                                <span class="inline-block bg-emerald-200 text-emerald-900 text-xs font-extrabold px-3 py-0.5 rounded-full mb-3">Dekorasi Eco</span>

                                <div class="space-y-2.5 text-left text-xs">
                                    <div class="flex items-start gap-2" :class="upgrades.eco_decor >= 1 ? 'text-[#472b16] font-extrabold' : 'text-gray-400'">
                                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black" :class="upgrades.eco_decor >= 1 ? 'bg-pink-500 text-white' : 'bg-gray-200 text-gray-600'">LV1</span>
                                        <span>Tip apresiasi +5 Koin tiap pesanan</span>
                                    </div>
                                    <div class="flex items-start gap-2" :class="upgrades.eco_decor >= 2 ? 'text-[#472b16] font-extrabold' : 'text-gray-400'">
                                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black" :class="upgrades.eco_decor >= 2 ? 'bg-pink-500 text-white' : 'bg-gray-200 text-gray-600'">LV2</span>
                                        <span>Tip apresiasi +10 Koin tiap pesanan</span>
                                    </div>
                                    <div class="flex items-start gap-2" :class="upgrades.eco_decor >= 3 ? 'text-[#472b16] font-extrabold' : 'text-gray-400'">
                                        <span class="px-1.5 py-0.5 rounded-full text-[10px] font-black" :class="upgrades.eco_decor >= 3 ? 'bg-pink-500 text-white' : 'bg-gray-200 text-gray-600'">LV3</span>
                                        <span>Tip apresiasi +15 Koin tiap pesanan</span>
                                    </div>
                                </div>
                            </div>

                            <button type="button"
                                    @click="buyStudioUpgrade('eco_decor')"
                                    :disabled="upgrades.eco_decor >= 3 || isUpgrading"
                                    class="mt-4 w-full py-2 rounded-xl font-display font-extrabold text-sm"
                                    :class="upgrades.eco_decor >= 3 ? 'bg-gray-200 text-gray-500' : 'btn-tactile btn-gold'">
                                <span x-text="upgrades.eco_decor >= 3 ? 'Maksimal (LV3)' : `Upgrade 🪙 ${upgradePrice(upgrades.eco_decor)}`"></span>
                            </button>
                        </div>
                        </div>
                    </div>

                    {{-- TAB 3: KAMPANYE PROMOSI SDG 12 (Seperti Gambar 5 "Marketing Promotion") --}}
                    <div x-show="hubTab === 'campaign'" x-cloak class="space-y-4">
                        <div class="bg-emerald-200/80 text-emerald-950 text-xs font-extrabold text-center py-1.5 px-4 rounded-full max-w-md mx-auto">
                            📣 Kampanye Edukasi SDG 12.5 memberikan efek Buff acak bagi studiomu!
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-12 items-center gap-6 py-4 px-4 bg-white/80 rounded-3xl border-2 border-amber-200">
                            <div class="sm:col-span-5 flex flex-col items-center">
                                <div class="relative">
                                    <div class="w-28 h-28 rounded-full bg-gradient-to-b from-sky-200 to-emerald-200 border-4 border-white shadow-lg grid place-items-center text-6xl">
                                        🐢
                                    </div>
                                    <div class="absolute -top-3 -right-8 bg-white border-2 border-pink-400 rounded-2xl px-2.5 py-1 shadow font-display font-extrabold text-xs text-pink-600">
                                        📈 SDG 12!
                                    </div>
                                </div>
                                <span class="font-display font-extrabold text-sm text-emerald-800 mt-2">Duta Sirkular Taman</span>
                            </div>

                            <div class="sm:col-span-7 text-center sm:text-left space-y-4">
                                <template x-if="activeBuff">
                                    <div class="bg-emerald-50 border-2 border-emerald-300 rounded-2xl p-3.5">
                                        <span class="text-[10px] font-black uppercase tracking-wider text-emerald-700">Buff Aktif Saat Ini</span>
                                        <h4 class="font-display font-extrabold text-lg text-emerald-950 mt-0.5" x-text="activeBuff.title"></h4>
                                        <p class="text-xs text-emerald-800" x-text="activeBuff.desc"></p>
                                    </div>
                                </template>
                                <template x-if="!activeBuff">
                                    <div class="py-4 text-gray-500 font-bold text-sm">
                                        Belum ada Buff Kampanye yang aktif pada sesi ini.
                                    </div>
                                </template>

                                <button type="button"
                                        @click="triggerCampaignBuff()"
                                        :disabled="isUpgrading"
                                        class="btn-tactile btn-gold px-8 py-3 rounded-full font-display font-extrabold text-base">
                                    📣 Aktifkan Kampanye · 🪙 40
                                </button>
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </div>

    {{-- ═══ MODAL REKAPITULASI SKOR AKHIR STAGE ═══ --}}
    <div x-show="stageEnded" x-cloak class="fixed inset-0 z-[9999] flex items-center justify-center bg-[#0d2d33]/80 backdrop-blur-sm p-3" data-testid="stage-score-recap">
        <div x-ref="reportDialog" role="dialog" aria-modal="true" aria-label="Laporan Eco-Impact" tabindex="-1"
             class="bg-[#fff8e7] rounded-[28px] shadow-[0_7px_0_#8c5818,0_24px_48px_rgba(0,0,0,0.45)] max-w-2xl w-full max-h-[94dvh] overflow-y-auto overscroll-contain text-center border-4 border-[#ffd03b] outline-none">
            <div x-show="!stageRecap" role="status" class="p-6 font-bold">
                <p x-text="reportError ? 'Laporan belum bisa dimuat.' : '🌱 Menyusun laporan Eco-Impact…'"></p>
                <button x-show="reportError" type="button" @click="finishStageOnBackend()" class="btn-tactile btn-green mt-3 px-4 py-2 rounded-xl">Coba lagi</button>
            </div>
            <template x-if="stageRecap">
                @include('game.partials.eco-impact-report')
            </template>
            <div x-show="stageRecap && pendingBlueprints.length > 0" class="px-4 sm:px-6 pb-2.5">
                <button type="button"
                        @click="openPendingBlueprints()"
                        data-testid="open-stage-blueprints"
                        class="pixel-btn mint w-full"
                        style="font-size: 21px;">
                    <svg aria-hidden="true"><use href="#book"/></svg>
                    <span x-text="`Lihat ${pendingBlueprints.length} Blueprint Baru`"></span>
                </button>
            </div>
            <div x-show="stageRecap" class="flex flex-col sm:flex-row gap-3 px-4 sm:px-6">
                <button type="button"
                        @click="restartStage(false)"
                        :disabled="isRestartingStage"
                        class="flex-1 btn-tactile btn-gold py-3 rounded-2xl font-display font-extrabold text-base">
                    🔄 Ulang Stage
                </button>
                <button type="button"
                        x-show="stageRecap?.passed && stageNumber < 20"
                        @click="restartStage(true)"
                        :disabled="isRestartingStage"
                        class="flex-1 btn-tactile btn-green py-3 rounded-2xl font-display font-extrabold text-base">
                    🚀 Stage Berikutnya →
                </button>
            </div>
            <div class="flex flex-wrap justify-center gap-x-5 gap-y-1 py-3 text-sm font-extrabold">
                @auth
                    <a href="{{ route('profile.impact') }}" class="text-teal-800 hover:underline">Riwayat Eco-Impact →</a>
                @endauth
                <a href="{{ route(auth()->check() ? 'game.lobby' : 'home') }}" class="text-amber-900 hover:underline">Kembali ke {{ auth()->check() ? 'Lobi Studio' : 'Beranda' }}</a>
            </div>
        </div>
    </div>

    {{-- ═══ MODAL UCAPAN SELAMAT LENCANA BARU (PBI-030) ═══ --}}
    <x-achievement-unlocked-modal />

    {{-- ═══ MODAL KUIS SPESIAL SDG 12 (PBI-013, PBI-014, PBI-015) ═══ --}}
    <div x-show="showQuizModal" x-cloak style="z-index: 9999;" class="fixed inset-0 z-50 flex items-center justify-center bg-[#0d2d33]/80 backdrop-blur-sm p-4">
        <div @click.away="quizAnswered ? closeQuizModal() : null"
             data-testid="quiz-modal"
             class="bg-[#fff8e7] rounded-[28px] shadow-[0_10px_0_#b87d0e,0_24px_48px_rgba(0,0,0,0.45)] max-w-lg w-full p-6 space-y-4 border-4 border-amber-400">

            <div class="flex items-center justify-between pb-3 border-b-2 border-amber-200">
                <div class="flex items-center gap-2.5">
                    <span class="text-3xl">🌟</span>
                    <div>
                        <h3 class="font-display font-extrabold text-lg text-[#472b16]">Kuis Spesial SDG 12</h3>
                        <span class="text-[11px] text-amber-700 font-bold">Konsumsi & Produksi Bertanggung Jawab</span>
                    </div>
                </div>
                <button type="button" x-show="quizAnswered" @click="closeQuizModal()" class="text-gray-400 hover:text-gray-700 font-bold text-lg">✕</button>
            </div>

            <template x-if="currentQuiz">
                <div class="space-y-4">
                    <div class="bg-white p-3.5 rounded-2xl border-2 border-amber-200">
                        <p class="text-xs sm:text-sm font-black text-gray-800 leading-relaxed" x-text="currentQuiz.question"></p>
                    </div>

                    <div class="space-y-2">
                        <template x-for="(option, idx) in currentQuiz.options" :key="idx">
                            <button type="button"
                                    @click="submitQuizAnswer(idx)"
                                    :disabled="quizAnswered"
                                    class="w-full text-left p-3 rounded-xl border-2 font-bold text-xs transition-all flex items-center justify-between"
                                    :class="{
                                        'bg-white border-amber-200 hover:border-amber-400 hover:bg-amber-50 cursor-pointer': !quizAnswered,
                                        'border-emerald-500 bg-emerald-50 text-emerald-900 ring-2 ring-emerald-400': quizAnswered && quizResult && idx === quizResult.correct_index,
                                        'border-red-500 bg-red-50 text-red-900 ring-2 ring-red-400': quizAnswered && quizResult && !quizResult.is_correct && idx === quizResult.selected,
                                        'bg-white opacity-50 border-gray-200 cursor-not-allowed': quizAnswered && (idx !== quizResult?.correct_index && idx !== quizResult?.selected)
                                    }">
                                <div class="flex items-center gap-2.5">
                                    <span class="w-6 h-6 rounded-full flex items-center justify-center text-[10px] font-black border"
                                          :class="{
                                              'bg-amber-100 text-amber-900 border-amber-300': !quizAnswered,
                                              'bg-emerald-500 text-white border-emerald-500': quizAnswered && quizResult && idx === quizResult.correct_index,
                                              'bg-red-500 text-white border-red-500': quizAnswered && quizResult && !quizResult.is_correct && idx === quizResult.selected,
                                              'bg-gray-100 text-gray-400': quizAnswered && idx !== quizResult?.correct_index && idx !== quizResult?.selected
                                          }"
                                          x-text="['A', 'B', 'C', 'D'][idx]"></span>
                                    <span x-text="option"></span>
                                </div>
                                <template x-if="quizAnswered && quizResult">
                                    <span x-text="idx === quizResult.correct_index ? '✅ Benar' : (idx === quizResult.selected ? '❌ Salah' : '')" class="text-xs font-black"></span>
                                </template>
                            </button>
                        </template>
                    </div>

                    <template x-if="quizAnswered && quizResult">
                        <div class="space-y-3 pt-2">
                            <div class="p-3.5 rounded-2xl border-2"
                                 :class="quizResult.is_correct ? 'bg-emerald-50 border-emerald-300 text-emerald-900' : 'bg-red-50 border-red-300 text-red-900'">
                                <div class="font-black text-xs mb-1" x-text="quizResult.is_correct ? '🎉 Hebat! Jawaban Kamu Benar!' : '💡 Kunci Jawaban & Fakta Edukatif:'"></div>
                                <p class="text-xs leading-relaxed" x-text="quizResult.explanation"></p>
                                <div class="mt-2 text-[11px] font-bold"
                                     :class="quizResult.is_correct ? 'text-emerald-700' : 'text-amber-700'">
                                    <span x-text="quizResult.is_correct ? '🛡️ Bonus aktif: Laju penurunan kesabaran berkurang 50% selama 10 detik!' : '⚡ Penalti aktif: Kesabaran berkurang 1.5x lebih cepat selama 5 detik!'"></span>
                                </div>
                            </div>

                            <button type="button"
                                    @click="closeQuizModal()"
                                    class="w-full btn-tactile btn-green py-3 rounded-2xl font-display font-extrabold text-sm">
                                Lanjutkan Bermain 🚀
                            </button>
                        </div>
                    </template>
                </div>
            </template>
        </div>
    </div>

    {{-- ═══ MODAL UPCYCLING BLUEPRINT (PBI-019 / F-07) — PIXEL ART, AKHIR STAGE ═══ --}}
    <div x-show="showBlueprintModal && blueprintData" x-cloak style="z-index: 10000;" class="fixed inset-0 flex items-center justify-center bg-[#141c30]/75 p-4" data-testid="upcycling-blueprint-modal">
        <div @click.away="closeBlueprintModal()" class="bp-modal-card max-w-md w-full">
            <div class="bp-modal-head">
                <div class="bp-icon-frame">
                    <i class="sprite" :data-icon="blueprintData ? blueprintData.output_icon : '🪴'"></i>
                </div>
                <div class="min-w-0 flex-1">
                    <div class="flex items-center flex-wrap gap-1.5 mb-1">
                        <span class="bp-kicker">
                            <svg class="w-4 h-4 shrink-0" aria-hidden="true"><use href="#book"/></svg>
                            <span>Upcycling Blueprint</span>
                        </span>
                        <span x-show="pendingBlueprints.length > 1"
                              class="bp-counter"
                              x-text="`${currentBlueprintIndex + 1}/${pendingBlueprints.length}`"></span>
                    </div>
                    <h3 class="bp-title" x-text="blueprintData ? blueprintData.craft_name : ''"></h3>
                </div>
                <button type="button" @click="closeBlueprintModal()" class="pixel-btn square bp-close" aria-label="Tutup">×</button>
            </div>

            <div class="bp-body">
                <div class="bp-well">
                    <span class="bp-label">Nama Kerajinan</span>
                    <div class="bp-value" x-text="blueprintData ? blueprintData.craft_name : ''"></div>
                </div>

                <div class="bp-well amber">
                    <span class="bp-label">Bahan Dasar</span>
                    <div class="flex flex-wrap gap-1.5 mt-1">
                        <template x-for="(mat, idx) in (blueprintData ? blueprintData.base_materials : [])" :key="idx">
                            <span class="bp-chip">
                                <i class="sprite" :data-icon="mat.icon"></i>
                                <span x-text="`${mat.name} (x${mat.quantity})`"></span>
                            </span>
                        </template>
                    </div>
                </div>

                <div class="bp-well teal">
                    <span class="bp-label">Estimasi Nilai Guna</span>
                    <div class="bp-value" x-text="blueprintData ? blueprintData.estimated_utility_value : ''"></div>
                </div>

                <div class="bp-well mint">
                    <span class="bp-label">Fakta Unik Pemanfaatan Limbah</span>
                    <p class="bp-text" x-text="blueprintData ? blueprintData.fun_fact : ''"></p>
                </div>
            </div>

            <div class="bp-foot">
                <button type="button"
                        @click="advanceBlueprintModal()"
                        class="pixel-btn honey w-full"
                        style="font-size: 24px;">
                    <span x-text="currentBlueprintIndex + 1 < pendingBlueprints.length ? 'Blueprint Berikutnya ›' : 'Tutup Blueprint'"></span>
                </button>
            </div>
        </div>
    </div>

    @include('game.partials.eco-trend-modal')

</div>
@endsection
