@extends('layouts.app')
@section('title', 'Studio Upcycle — Gameplay')

@push('styles')
<style>
    /* ═══ 2.5D ECO-STUDIO SCENE & TACTILE SURFACES ═══ */
    .studio-viewport {
        height: 100dvh;
        width: 100vw;
        overflow: hidden;
        display: grid;
        grid-template-rows: minmax(215px, 40vh) 1fr;
        background: #1a6b72;
        position: relative;
        font-family: var(--f-body);
    }

    /* Upper Wall & Panoramic Window Scene */
    .studio-wall {
        position: relative;
        background:
            repeating-linear-gradient(90deg, rgba(84, 44, 18, 0.14) 0 2px, transparent 2px 44px),
            linear-gradient(180deg, #a86438 0%, #8b4f28 76%, #6e3d1c 100%);
        display: flex;
        flex-direction: column;
        justify-content: flex-end;
        overflow: hidden;
        border-bottom: 8px solid #598a6f;
        box-shadow: inset 0 -14px 0 #74a889;
    }

    /* Side Perspective Walls (Left & Right angled studio walls like casual cooking games) */
    .wall-wing-left, .wall-wing-right {
        position: absolute;
        top: 0;
        bottom: 0;
        width: clamp(68px, 9vw, 145px);
        z-index: 2;
        pointer-events: none;
    }
    .wall-wing-left {
        left: 0;
        background:
            radial-gradient(circle at 30% 30%, rgba(255,255,255,0.18) 0 5px, transparent 6px) 0 0 / 28px 28px,
            linear-gradient(135deg, #62b6cb 0%, #4895ef 100%);
        clip-path: polygon(0 0, 100% 0, 72% 100%, 0 100%);
        border-right: 5px solid #3a7ca5;
    }
    .wall-wing-right {
        right: 0;
        background:
            radial-gradient(circle at 30% 30%, rgba(255,255,255,0.18) 0 5px, transparent 6px) 0 0 / 28px 28px,
            linear-gradient(225deg, #62b6cb 0%, #4895ef 100%);
        clip-path: polygon(0 0, 100% 0, 100% 100%, 28% 100%);
        border-left: 5px solid #3a7ca5;
    }

    /* Studio Floor Walk-up Strip */
    .studio-floor {
        height: 36px;
        background: repeating-linear-gradient(
            90deg,
            #5d8756 0px,
            #5d8756 46px,
            #52784b 46px,
            #52784b 49px
        );
        border-top: 4px solid #44663e;
        position: relative;
        z-index: 1;
    }

    /* Golden Top Timer Banner (homage to reference HUD) */
    .timer-crest {
        background: linear-gradient(180deg, #ffe169 0%, #f5b82e 100%);
        border: 3px solid #fff5c0;
        box-shadow: 0 5px 0 #b87d0e, 0 8px 18px rgba(0,0,0,0.28);
        border-radius: 999px;
        padding: 4px 14px 4px 6px;
        display: flex;
        align-items: center;
        gap: 8px;
        min-width: clamp(190px, 24vw, 290px);
    }
    .timer-clock-orb {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: linear-gradient(180deg, #a855f7 0%, #7e22ce 100%);
        border: 2px solid #f3e8ff;
        box-shadow: 0 3px 0 #581c87;
        display: grid;
        place-items: center;
        font-size: 1.05rem;
        flex: none;
    }

    /* Customer Standing Character + Vertical Patience Speech Bubble */
    .customer-stage-grid {
        position: relative;
        z-index: 10;
        max-width: 1080px;
        width: 100%;
        margin: 0 auto;
        padding: 0 clamp(60px, 8vw, 130px);
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: clamp(8px, 1.5vw, 22px);
        align-items: end;
        margin-bottom: -6px;
    }

    .npc-figure {
        display: flex;
        align-items: flex-end;
        justify-content: center;
        gap: 8px;
        position: relative;
        min-height: 138px;
    }

    @keyframes npcIdle {
        0%, 100% { transform: translateY(0px); }
        50% { transform: translateY(-4px); }
    }
    .npc-body-wrap {
        display: flex;
        flex-direction: column;
        align-items: center;
        animation: npcIdle 2.4s ease-in-out infinite;
        filter: drop-shadow(0 6px 6px rgba(0,0,0,0.28));
        flex: none;
    }
    .npc-head {
        width: clamp(54px, 7.2vh, 72px);
        height: clamp(54px, 7.2vh, 72px);
        border-radius: 50%;
        background: radial-gradient(circle at 35% 30%, #fff6e0, #ffd89b);
        border: 3px solid #fff;
        box-shadow: 0 4px 0 rgba(71, 43, 22, 0.35);
        display: grid;
        place-items: center;
        font-size: clamp(1.85rem, 4.4vh, 2.55rem);
        position: relative;
        z-index: 2;
    }
    .npc-apron {
        margin-top: -10px;
        width: clamp(48px, 6.4vh, 64px);
        height: clamp(28px, 3.8vh, 38px);
        border-radius: 16px 16px 8px 8px;
        background: linear-gradient(180deg, #34d399 0%, #059669 100%);
        border: 2px solid #a7f3d0;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #fff;
        font-size: 0.65rem;
        font-weight: 900;
        padding-top: 6px;
        letter-spacing: 0.02em;
    }

    /* Vertical Order Speech Bubble (just like Reference Image 2!) */
    .order-bubble-card {
        position: relative;
        background: linear-gradient(180deg, #fffef7 0%, #fff4d2 100%);
        border: 3px solid #d49a45;
        border-radius: 18px;
        padding: 7px 9px;
        box-shadow: 0 6px 0 rgba(92, 53, 15, 0.35), 0 8px 16px rgba(0,0,0,0.22);
        display: flex;
        align-items: stretch;
        gap: 7px;
        min-width: 128px;
        max-width: 195px;
        transition: transform 0.16s cubic-bezier(.34,1.56,.64,1), border-color 0.2s;
    }
    .order-bubble-card::before {
        content: "";
        position: absolute;
        left: -9px;
        bottom: 24px;
        width: 13px;
        height: 13px;
        background: #fff8df;
        border-left: 3px solid #d49a45;
        border-bottom: 3px solid #d49a45;
        transform: rotate(45deg);
    }
    .order-bubble-card.ready-serve {
        border-color: #22c55e;
        box-shadow: 0 0 0 3px rgba(34, 197, 94, 0.45), 0 6px 0 #15803d;
        cursor: pointer;
        animation: pulseServe 1.1s ease-in-out infinite;
    }
    @keyframes pulseServe {
        0%, 100% { transform: scale(1); }
        50% { transform: scale(1.04) translateY(-2px); }
    }

    /* Lower Countertop Area */
    .studio-countertop {
        background:
            linear-gradient(180deg, #7bc4b2 0%, #56a897 14px, #3f7c85 14px, #32646d 100%);
        padding: clamp(8px, 1.3vh, 14px) clamp(10px, 1.8vw, 24px) clamp(10px, 1.5vh, 16px);
        display: grid;
        grid-template-rows: minmax(0, 1fr) auto;
        gap: clamp(8px, 1.3vh, 13px);
        position: relative;
        z-index: 15;
        box-shadow: inset 0 4px 0 rgba(255,255,255,0.38);
    }

    /* 3D Countertop Stations */
    .station-machine {
        background: linear-gradient(180deg, #ff7e47 0%, #e0531f 100%);
        border: 3px solid #ffb088;
        border-radius: 22px;
        box-shadow: 0 7px 0 #9e3109, 0 10px 18px rgba(0,0,0,0.26);
        padding: 9px 11px;
        display: flex;
        flex-direction: column;
        gap: 6px;
        min-height: 0;
    }

    .station-mat {
        background: linear-gradient(180deg, #f6b25b 0%, #e09132 100%);
        border: 3px solid #ffd699;
        border-radius: 24px;
        box-shadow: 0 7px 0 #9c5b11, 0 10px 18px rgba(0,0,0,0.26);
        padding: 9px 13px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 7px;
        min-height: 0;
    }

    .station-tray {
        background: linear-gradient(180deg, #ffd166 0%, #f4a62a 100%);
        border: 3px solid #ffeaad;
        border-radius: 24px;
        box-shadow: 0 7px 0 #a86808, 0 10px 18px rgba(0,0,0,0.26);
        padding: 9px 12px;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        gap: 6px;
        min-height: 0;
    }

    /* Ceramic White Oval Plates */
    .ceramic-plate {
        width: 100%;
        height: 100%;
        min-height: 68px;
        max-height: 108px;
        border-radius: 50% / 44%;
        background: radial-gradient(ellipse at 50% 38%, #ffffff 0%, #f4f1ea 62%, #ded8cc 100%);
        border: 3px solid #ffffff;
        box-shadow:
            inset 0 4px 8px rgba(0,0,0,0.08),
            inset 0 -5px 0 #cfc8b8,
            0 6px 0 rgba(120, 74, 12, 0.32);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        position: relative;
        transition: transform 0.15s cubic-bezier(.34,1.56,.64,1);
    }
    .ceramic-plate.has-item {
        cursor: pointer;
        animation: plateBob 1.25s ease-in-out infinite;
        border-color: #bbf7d0;
    }
    .ceramic-plate.has-item:hover {
        transform: scale(1.06) translateY(-3px);
    }
    @keyframes plateBob {
        0%, 100% { transform: translateY(0); }
        50% { transform: translateY(-4px); }
    }

    /* Under-Counter Pull-Out Recycling Baskets */
    .basket-drawer {
        background: linear-gradient(180deg, #fff9ea 0%, #f7e6c4 100%);
        border: 3px solid #e0be82;
        border-radius: 18px;
        padding: 6px 10px;
        box-shadow: 0 5px 0 #8c6223, 0 7px 14px rgba(0,0,0,0.25);
        display: flex;
        align-items: center;
        gap: 9px;
        text-align: left;
        transition: transform 0.12s cubic-bezier(.34,1.56,.64,1);
        position: relative;
    }
    .basket-drawer:hover:not(:disabled) {
        transform: translateY(-3px);
    }
    .basket-drawer:active:not(:disabled) {
        transform: translateY(2px);
    }
    .basket-drawer.empty-stock {
        background: linear-gradient(180deg, #e5e7eb 0%, #d1d5db 100%);
        border-style: dashed;
        border-color: #9ca3af;
        box-shadow: 0 4px 0 #6b7280;
    }

    /* ═══ REFERENCE IMAGES 3-5: STUDIO UPGRADE & RECIPE RIBBON MODAL ═══ */
    .hub-modal-card {
        background:
            radial-gradient(circle at 12% 88%, rgba(255, 204, 51, 0.25) 0 3px, transparent 4px) 0 0 / 18px 18px,
            linear-gradient(180deg, #fffef8 0%, #fff7db 78%, #ffec9e 100%);
        border: 4px solid #38bdf8;
        border-radius: 28px;
        box-shadow: 0 12px 0 #0369a1, 0 24px 48px rgba(0,0,0,0.45);
        overflow: hidden;
        max-width: 940px;
        width: 100%;
        max-height: 88dvh;
        display: flex;
        flex-direction: column;
    }
    .hub-header-ribbon {
        background: linear-gradient(90deg, #0284c7 0%, #06b6d4 45%, #22d3ee 100%);
        padding: 12px 22px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        border-bottom: 4px solid #f472b6;
        position: relative;
    }
    .hub-tab-btn {
        position: relative;
        width: 100%;
        text-align: center;
        padding: 11px 12px;
        border-radius: 16px;
        font-family: var(--f-display);
        font-weight: 800;
        font-size: 0.95rem;
        line-height: 1.15;
        color: #784717;
        transition: all 0.15s ease;
    }
    .hub-tab-btn.active {
        background: linear-gradient(180deg, #38bdf8 0%, #0284c7 100%);
        color: #ffffff;
        box-shadow: 0 4px 0 #075985;
        text-shadow: 0 1px 2px rgba(0,0,0,0.28);
    }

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

    /* Responsive fallback on small screens */
    @media (max-width: 900px), (max-height: 640px) {
        .studio-viewport {
            height: auto;
            min-height: 100dvh;
            overflow-y: auto;
            grid-template-rows: auto auto;
        }
        body {
            overflow-y: auto !important;
            height: auto !important;
        }
        .customer-stage-grid {
            padding: 56px 12px 6px;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        }
        .wall-wing-left, .wall-wing-right { display: none; }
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

    // PBI-019: Modal Upcycling Blueprint (Fun-Fact & Nilai Guna)
    showBlueprintModal: false,
    blueprintData: null,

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

    categoryBadgeClass(cat) {
        if (!cat) return 'bg-emerald-100 text-emerald-800';
        if (cat.includes('Plastik')) return 'bg-sky-100 text-sky-800 border border-sky-300';
        if (cat.includes('Kertas') || cat.includes('Kardus')) return 'bg-amber-100 text-amber-900 border border-amber-300';
        if (cat.includes('Logam') || cat.includes('Kaleng')) return 'bg-slate-200 text-slate-800 border border-slate-300';
        if (cat.includes('Tekstil') || cat.includes('Kain')) return 'bg-fuchsia-100 text-fuchsia-800 border border-fuchsia-300';
        if (cat.includes('Kaca')) return 'bg-teal-100 text-teal-800 border border-teal-300';
        return 'bg-emerald-100 text-emerald-800';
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
            if (data.show_blueprint_modal && data.blueprint) {
                this.blueprintData = data.blueprint;
                this.showBlueprintModal = true;
            }
            const speedNote = (data.crafting_meta && data.crafting_meta.speed_bonus_percent > 0)
                ? ` (⚡ LV${data.crafting_meta.tool_level} -${data.crafting_meta.speed_bonus_percent}%)`
                : '';
            this.showNotification(`✨ ${data.product.name} siap di Piring Saji!${speedNote}`, 'success');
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
        if (!this.stageSessionId) return;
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
            if (data.success) {
                this.endStage(data.recap, data.newly_unlocked_achievements || []);
            }
        } catch (e) {}
    },

    endStage(recap, newlyUnlockedAchievements = []) {
        this.stageEnded = true;
        this.stageTimeRemaining = 0;
        this.stageRecap = recap;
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
                if (this.activeEcoTrend) this.showEcoTrendModal = true;
            });
        }
        const slowPatience = (this.activeBuff && this.activeBuff.code === 'eco_mania') || (this.upgrades.customer_care > 0);
        let tickCount = 0;

        this.stageTimerInterval = setInterval(() => {
            if (this.stageEnded) return;
            if (this.showQuizModal || this.showEcoTrendModal) return;
            tickCount++;

            if (this.stageTimeRemaining > 0) {
                this.stageTimeRemaining = Math.max(0, this.stageTimeRemaining - 1);
            } else {
                this.finishStageOnBackend();
            }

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

    {{-- ═══════════════════════════════════════════════════════════════════════
         BAGIAN ATAS: DINDING STUDIO 2.5D, JENDELA TAMAN SDG 12, HUD & PELANGGAN
         ═══════════════════════════════════════════════════════════════════════ --}}
    <section class="studio-wall">

        {{-- Dinding Samping Perspektif Kiri + Poster SDG 12 --}}
        <div class="wall-wing-left">
            <div class="mt-16 ml-3 w-12 bg-[#fff9e6] border-2 border-amber-700 rounded-lg p-1 rotate-[-6deg] shadow-md text-center">
                <span class="text-sm block">🌍</span>
                <span class="text-[8px] font-extrabold text-emerald-800 leading-none block">SDG 12.5</span>
            </div>
            <div class="mt-3 ml-5 w-11 bg-white border-2 border-sky-700 rounded-lg p-1 rotate-[5deg] shadow-md text-center">
                <span class="text-sm block">♻️</span>
                <span class="text-[7px] font-black text-sky-900 block">REUSE</span>
            </div>
        </div>

        {{-- Dinding Samping Perspektif Kanan + Gantungan Alat Studio --}}
        <div class="wall-wing-right flex flex-col items-end pr-3 pt-16">
            <div class="w-16 h-2 bg-slate-300 rounded-full border border-slate-500 shadow"></div>
            <div class="flex gap-2 pr-2 -mt-1 text-xl drop-shadow">
                <span>🪴</span>
                <span>🧹</span>
            </div>
        </div>

        {{-- FLOATING TOP HUD (Kembali, Timer Emas Tengah, Upgrade & Info Kanan) --}}
        <header class="absolute top-2.5 inset-x-3 sm:inset-x-5 z-30 flex items-center justify-between gap-2 pointer-events-none">
            {{-- Kiri: Tombol Back Taktil + Badge Stage --}}
            <div class="flex items-center gap-2 pointer-events-auto">
                <a href="{{ auth()->check() ? route('game.lobby') : route('home') }}"
                   class="btn-tactile bg-white hover:bg-amber-50 text-[#472b16] border-3 border-[#d49a45] rounded-2xl px-3.5 py-1.5 shadow-[0_4px_0_#8c5818,0_6px_12px_rgba(0,0,0,0.25)] font-display font-extrabold text-base flex items-center gap-1.5"
                   title="Kembali ke Lobi">
                    <span>↩</span>
                    <span class="hidden sm:inline text-xs font-body font-black">Lobi</span>
                </a>

                <div class="bg-gradient-to-b from-emerald-500 to-emerald-700 text-white border-2 border-emerald-200 rounded-2xl px-3 py-1 shadow-[0_4px_0_#14532d] flex items-center gap-1.5">
                    <span class="text-sm">🌿</span>
                    <span class="font-display font-extrabold text-sm tracking-wide" x-text="`Stage ${stageNumber}`">Stage 1</span>
                    <span class="text-[10px] bg-black/25 px-1.5 py-0.5 rounded-full font-extrabold" x-text="`✅ ${stageOrdersCompleted}`"></span>
                </div>

                <template x-if="activeBuff">
                    <button @click="openHub('campaign')" class="hidden lg:flex items-center gap-1 bg-amber-100 border-2 border-amber-400 text-amber-900 px-2.5 py-1 rounded-full text-[11px] font-extrabold shadow">
                        <span x-text="activeBuff.icon">⚡</span>
                        <span x-text="activeBuff.title"></span>
                    </button>
                </template>

                <template x-if="activeEcoTrend">
                    <button type="button"
                            @click="showEcoTrendModal = true"
                            data-testid="eco-trend-hud-pill"
                            class="hidden md:flex items-center gap-1 bg-emerald-100 hover:bg-emerald-200 border-2 border-emerald-400 text-emerald-900 px-2.5 py-1 rounded-full text-[11px] font-extrabold shadow transition cursor-pointer"
                            :title="activeEcoTrend.title">
                        <span>📰</span>
                        <span x-text="`${formatTrendMultiplier(activeEcoTrend.multiplier)}x ${activeEcoTrend.target_material_category}`"></span>
                    </button>
                </template>
            </div>

            {{-- Tengah: Golden Timer Crest (Seperti Referensi Gambar 2) --}}
            <div class="timer-crest pointer-events-auto" data-testid="stage-countdown-timer">
                <div class="timer-clock-orb">⏰</div>
                <div class="flex-1">
                    <div class="h-5 rounded-full bg-[#5a3b0c]/25 p-0.5 relative overflow-hidden shadow-inner">
                        <div class="h-full rounded-full transition-all duration-1000"
                             :class="{
                                 'bg-gradient-to-r from-[#4ade80] to-[#16a34a]': stageTimeRemaining > 30,
                                 'bg-gradient-to-r from-[#facc15] to-[#d97706]': stageTimeRemaining <= 30 && stageTimeRemaining > 12,
                                 'bg-gradient-to-r from-[#f87171] to-[#dc2626] animate-pulse': stageTimeRemaining <= 12
                             }"
                             :style="`width: ${stageTimePercent}%`"></div>
                        <span class="absolute inset-0 grid place-items-center font-display font-extrabold text-xs text-white drop-shadow-[0_1px_2px_rgba(0,0,0,0.85)]"
                              x-text="formattedStageTime">02:00</span>
                    </div>
                </div>
            </div>

            {{-- Kanan: Tombol Upgrade Studio, Gudang Pilah, & Info Buku Resep --}}
            <div class="flex items-center gap-2 pointer-events-auto">
                <button @click="openHub('upgrades')"
                        class="btn-tactile btn-gold rounded-2xl px-3 py-1.5 font-display font-extrabold text-xs sm:text-sm flex items-center gap-1.5">
                    <span>⬆️</span>
                    <span class="hidden sm:inline">Upgrade</span>
                </button>

                <a href="{{ route('inventory.warehouse') }}"
                   class="btn-tactile btn-green rounded-2xl px-3 py-1.5 font-display font-extrabold text-xs sm:text-sm hidden md:flex items-center gap-1"
                   title="Gudang Pemilahan Sampah">
                    <span>♻️</span>
                    <span>Gudang</span>
                </a>

                <button @click="openHub('recipes')"
                        class="btn-tactile btn-cyan w-10 h-10 rounded-2xl font-display font-black text-lg grid place-items-center"
                        title="Buku Resep & Panduan SDG 12">
                    i
                </button>
            </div>
        </header>

        {{-- BANNER PELANGGAN SPESIAL KUIS SDG 12 (PBI-013) --}}
        <template x-if="specialCustomer">
            <button type="button"
                    @click="openQuizModal()"
                    data-testid="special-customer-card"
                    style="z-index: 40;"
                    class="absolute top-14 left-1/2 -translate-x-1/2 bg-gradient-to-r from-amber-400 via-yellow-300 to-amber-500 text-gray-900 rounded-2xl px-4 py-1.5 shadow-lg border-2 border-yellow-100 flex items-center gap-3 hover:scale-105 transition cursor-pointer">
                <span class="text-2xl">🌟</span>
                <div class="text-left leading-tight">
                    <span class="text-[10px] font-black uppercase tracking-wider bg-black/10 px-2 py-0.5 rounded-full" x-text="specialCustomer.name">Duta SDG 12</span>
                    <span class="block text-[11px] font-extrabold text-gray-900 mt-0.5" x-text="specialCustomer.dialog"></span>
                </div>
                <span class="text-[10px] font-black bg-gray-900 text-white px-2.5 py-1 rounded-xl animate-pulse">
                    Ikut Kuis!
                </span>
            </button>
        </template>

        {{-- JENDELA PANORAMA TAMAN HIJAU SDG 12 (2 Jendela Kayu + Pintu Taman Tengah) --}}
        <div class="absolute inset-x-0 top-12 bottom-9 flex items-stretch justify-center gap-4 px-20 sm:px-32 pointer-events-none z-0">
            {{-- Jendela Kiri --}}
            <div class="flex-1 max-w-xs rounded-2xl border-[6px] border-[#5c3214] bg-gradient-to-b from-[#7dd3fc] via-[#bae6fd] to-[#bbf7d0] shadow-inner relative overflow-hidden hidden sm:block">
                <div class="absolute top-3 left-6 w-12 h-4 bg-white/80 rounded-full"></div>
                <div class="absolute top-5 right-8 w-16 h-5 bg-white/75 rounded-full"></div>
                {{-- Bukit & Kincir Angin Ramah Lingkungan --}}
                <div class="absolute -bottom-4 -left-6 w-44 h-16 bg-[#4ade80] rounded-t-full"></div>
                <div class="absolute -bottom-5 right-0 w-48 h-20 bg-[#22c55e] rounded-t-full"></div>
                <div class="absolute bottom-4 left-8 text-2xl">🌳</div>
                <div class="absolute bottom-5 right-10 text-2xl">🏡</div>
                <div class="absolute bottom-6 left-1/2 text-xl">🌻</div>
            </div>

            {{-- Pintu Kayu Studio Tengah --}}
            <div class="w-28 rounded-t-2xl border-[6px] border-b-0 border-[#5c3214] bg-gradient-to-b from-[#93c5fd] to-[#dcfce7] relative overflow-hidden hidden md:block">
                <div class="absolute inset-x-0 bottom-0 h-3/5 bg-[#8c5227] border-t-4 border-[#5c3214] grid grid-cols-2 gap-0.5 p-1">
                    <div class="bg-[#a46334] rounded-sm"></div>
                    <div class="bg-[#a46334] rounded-sm"></div>
                </div>
            </div>

            {{-- Jendela Kanan --}}
            <div class="flex-1 max-w-xs rounded-2xl border-[6px] border-[#5c3214] bg-gradient-to-b from-[#7dd3fc] via-[#bae6fd] to-[#bbf7d0] shadow-inner relative overflow-hidden hidden sm:block">
                <div class="absolute top-4 left-10 w-14 h-4 bg-white/80 rounded-full"></div>
                <div class="absolute -bottom-5 -left-4 w-48 h-20 bg-[#22c55e] rounded-t-full"></div>
                <div class="absolute -bottom-4 -right-6 w-44 h-16 bg-[#4ade80] rounded-t-full"></div>
                <div class="absolute bottom-4 left-8 text-2xl">🌲</div>
                <div class="absolute bottom-5 right-10 text-2xl">♻️</div>
                <div class="absolute bottom-4 left-1/2 text-xl">🚲</div>
            </div>
        </div>

        {{-- BARIS 3 PELANGGAN BERDIRI DI DEPAN JENDELA --}}
        <div class="customer-stage-grid">
            <template x-for="(customer, slotIdx) in customerSlots" :key="slotIdx">
                <div class="npc-figure">
                    {{-- Floating Badge Sukses / Gagal per Slot --}}
                    <template x-if="slotFeedback[slotIdx]">
                        <div x-transition
                             class="absolute -top-4 left-1/2 -translate-x-1/2 z-30 whitespace-nowrap text-xs font-display font-extrabold px-3 py-1 rounded-full shadow-lg border-2 border-white"
                             :class="slotFeedback[slotIdx].type === 'success' ? 'bg-emerald-500 text-white' : 'bg-rose-500 text-white'"
                             x-text="slotFeedback[slotIdx].text"></div>
                    </template>

                    <template x-if="customer">
                        <div class="flex items-end gap-2.5 w-full justify-center">
                            {{-- Karakter NPC Berdiri --}}
                            <div class="npc-body-wrap"
                                 @click="matchingPlateIndex(customer) !== -1 && serveToCustomer(matchingPlateIndex(customer), customer)"
                                 :class="matchingPlateIndex(customer) !== -1 ? 'cursor-pointer' : ''">
                                <div class="npc-head"
                                     :class="patiencePercent(customer) <= 25 ? 'ring-4 ring-rose-400' : ''">
                                    <span x-text="customer.customer_avatar"></span>
                                </div>
                                <div class="npc-apron">
                                    <span class="truncate px-1.5" x-text="customer.customer_name.split(' ')[0]"></span>
                                </div>
                            </div>

                            {{-- Balon Pesanan Vertikal (Seperti Gambar Referensi 2!) --}}
                            <div class="order-bubble-card"
                                 :class="matchingPlateIndex(customer) !== -1 ? 'ready-serve' : ''"
                                 @click="matchingPlateIndex(customer) !== -1 && serveToCustomer(matchingPlateIndex(customer), customer)">

                                {{-- Bar Kesabaran Vertikal di Sisi Kiri Dalam Balon --}}
                                <div class="flex flex-col items-center justify-between py-0.5" data-testid="patience-bar-vertical">
                                    <div class="w-3 h-24 rounded-full bg-amber-950/15 p-0.5 flex flex-col justify-end overflow-hidden border border-amber-900/15"
                                         role="progressbar"
                                         :aria-valuenow="customer.patience_remaining"
                                         aria-valuemin="0"
                                         :aria-valuemax="customer.patience_max">
                                        <div class="w-full rounded-full transition-all duration-1000 ease-linear"
                                             data-testid="patience-bar-fill"
                                             :class="{
                                                 'bg-gradient-to-t from-emerald-600 to-lime-400': patiencePercent(customer) > 50,
                                                 'bg-gradient-to-t from-amber-500 to-yellow-300': patiencePercent(customer) <= 50 && patiencePercent(customer) > 25,
                                                 'bg-gradient-to-t from-red-600 to-orange-400 animate-pulse': patiencePercent(customer) <= 25
                                             }"
                                             :style="`height: ${patiencePercent(customer)}%`"></div>
                                    </div>
                                    <span class="text-[9px] font-black mt-0.5"
                                          :class="patiencePercent(customer) <= 25 ? 'text-rose-600' : 'text-amber-900/70'"
                                          x-text="`${Math.round(patiencePercent(customer))}%`"></span>
                                </div>

                                {{-- Konten Pesanan Produk + Formula Mini + Harga --}}
                                <div class="flex-1 flex flex-col justify-between min-w-0">
                                    <div>
                                        <div class="flex items-center gap-1.5">
                                            <span class="text-2xl leading-none drop-shadow-sm" x-text="customer.recipe_icon"></span>
                                            <span class="font-display font-extrabold text-xs text-[#472b16] leading-tight line-clamp-2" x-text="customer.recipe_name"></span>
                                        </div>

                                        {{-- PBI-017: Badge Bonus Eco-Trend jika bahan pesanan sesuai tren aktif --}}
                                        <template x-if="isOrderEcoTrend(customer)">
                                            <div class="mt-1">
                                                <span data-testid="eco-trend-order-badge"
                                                      class="inline-flex items-center gap-1 bg-gradient-to-r from-emerald-500 to-teal-600 text-white text-[9px] font-black px-2 py-0.5 rounded-full shadow-sm border border-emerald-200">
                                                    <span>⚡</span>
                                                    <span x-text="`${formatTrendMultiplier(activeEcoTrend.multiplier)}x Eco-Trend Bonus`"></span>
                                                </span>
                                            </div>
                                        </template>

                                        {{-- Formula Resep Ringkas (Bahan + Alat) --}}
                                        <div class="mt-1.5 flex flex-wrap items-center gap-1">
                                            <template x-for="ing in (customer.ingredients || (recipeForCustomer(customer)?.ingredients || []))" :key="ing.id">
                                                <span class="inline-flex items-center gap-0.5 text-[10px] font-extrabold bg-amber-100/90 border border-amber-300 text-amber-950 px-1.5 py-0.5 rounded-full"
                                                      :title="ing.name">
                                                    <span x-text="ing.icon"></span>
                                                    <span x-show="(ing.quantity || ing.pivot?.quantity || 1) > 1" x-text="`x${ing.quantity || ing.pivot?.quantity}`"></span>
                                                </span>
                                            </template>
                                            <template x-if="customer.tool || recipeForCustomer(customer)?.tool">
                                                <span class="inline-flex items-center gap-0.5 text-[10px] font-extrabold bg-sky-100 border border-sky-300 text-sky-900 px-1.5 py-0.5 rounded-full"
                                                      :title="(customer.tool || recipeForCustomer(customer)?.tool)?.name">
                                                    <span x-text="(customer.tool || recipeForCustomer(customer)?.tool)?.icon"></span>
                                                </span>
                                            </template>
                                        </div>
                                    </div>

                                    {{-- Reward Baris Bawah / Tombol Saji Cepat --}}
                                    <div class="mt-1.5 pt-1 border-t border-amber-900/10 flex items-center justify-between gap-1">
                                        <span class="text-[10px] font-black"
                                              :class="isOrderEcoTrend(customer) ? 'text-emerald-700' : 'text-amber-800'">
                                            🪙 <span x-text="isOrderEcoTrend(customer) ? Math.round((customer.coin_reward || recipeForCustomer(customer)?.coin_reward || 50) * activeEcoTrend.multiplier) : (customer.coin_reward || recipeForCustomer(customer)?.coin_reward || 50)"></span>
                                        </span>
                                        <template x-if="matchingPlateIndex(customer) !== -1">
                                            <span class="bg-emerald-500 text-white text-[9px] font-black px-2 py-0.5 rounded-full animate-bounce">
                                                🤝 Sajikan!
                                            </span>
                                        </template>
                                        <template x-if="matchingPlateIndex(customer) === -1 && patiencePercent(customer) > 70">
                                            <span class="text-[9px] font-extrabold text-emerald-700 bg-emerald-100 px-1.5 py-0.5 rounded-full">⚡ Bonus</span>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>

                    {{-- Slot Kosong Menunggu Pelanggan Datang --}}
                    <template x-if="!customer">
                        <div class="mb-3 px-4 py-2 rounded-2xl bg-black/20 backdrop-blur-[2px] border-2 border-dashed border-white/25 text-white/75 text-center">
                            <span class="text-xs font-bold block">🚶 Menunggu warga...</span>
                            <span class="text-[10px] opacity-80" x-text="`${nextSpawnCountdown}d`"></span>
                        </div>
                    </template>
                </div>
            </template>
        </div>

        {{-- Kotak Kasir Koin & Eco-Points di Sudut Kanan Meja Depan (Seperti Gambar 2!) --}}
        <div class="hidden lg:flex items-center gap-2.5 absolute right-5 bottom-2 z-20 bg-gradient-to-b from-[#d99b52] to-[#9c6224] border-3 border-[#fbe0a8] rounded-2xl px-3.5 py-1.5 shadow-[0_5px_0_#5c350d] text-white">
            <div class="flex items-center gap-1 font-display font-extrabold text-base">
                <span class="text-lg">🪙</span>
                <span x-text="playerCoins">265</span>
            </div>
            <span class="opacity-40">|</span>
            <div class="flex items-center gap-1 font-display font-extrabold text-sm text-emerald-200">
                <span>🌱</span>
                <span x-text="playerEcoPoints">10</span>
            </div>
        </div>

        {{-- Lantai Garis Kayu Hijau --}}
        <div class="studio-floor"></div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════════════
         BAGIAN BAWAH: MEJA COUNTERTOP STUDIO 3D & KERANJANG BAHAN DAUR ULANG
         ═══════════════════════════════════════════════════════════════════════ --}}
    <section class="studio-countertop">

        {{-- BARIS STASIUN ATAS: [1. Mesin/Perkakas] + [2. Alas Rakit 4 Slot] + [3. Nampan Piring Saji] --}}
        <div class="max-w-6xl w-full mx-auto grid grid-cols-1 lg:grid-cols-12 gap-3 min-h-0">

            {{-- STASIUN KIRI (3 Kolom): MESIN & PERKAKAS UPCYCLE --}}
            <div class="lg:col-span-3 station-machine">
                <div class="flex items-center justify-between text-white px-1">
                    <h2 class="font-display font-extrabold text-base tracking-wide drop-shadow-[0_2px_0_rgba(0,0,0,0.25)] flex items-center gap-1.5">
                        <span>🧰</span> Perkakas Studio
                    </h2>
                    <span class="text-[10px] font-extrabold bg-black/20 px-2 py-0.5 rounded-full">Pilih 1 Alat</span>
                </div>

                <div class="grid grid-cols-2 gap-2 flex-1 min-h-0">
                    <template x-for="tool in tools" :key="tool.id">
                        <button type="button"
                                @click="selectedToolId = tool.id"
                                :class="selectedToolId === tool.id
                                    ? 'bg-[#eaffef] border-emerald-500 ring-3 ring-emerald-300/70 -translate-y-0.5'
                                    : 'bg-[#fff8e7] border-[#e4c89a] hover:bg-white'"
                                class="btn-tactile rounded-2xl border-3 p-2 shadow-[0_4px_0_rgba(0,0,0,0.22)] flex flex-col items-center justify-center text-center relative">
                            <span class="text-2xl leading-none mb-1" x-text="tool.icon"></span>
                            <span class="font-display font-extrabold text-xs text-[#472b16] leading-tight line-clamp-1" x-text="tool.name.split(' ')[0] + (tool.name.split(' ')[1] ? ' ' + tool.name.split(' ')[1] : '')"></span>
                            <span class="text-[10px] font-bold text-amber-800/75 capitalize" x-text="tool.action_type"></span>

                            <span x-show="tool.is_shop_item"
                                  :class="(tool.user_level || 1) > 1 ? 'bg-amber-400 text-amber-950 border border-amber-600/30' : 'bg-white/90 text-gray-600 border border-gray-300'"
                                  class="absolute top-1.5 left-1.5 px-1.5 py-0.5 rounded-full text-[9px] font-black shadow-xs"
                                  x-text="`LV${tool.user_level || 1}`"></span>

                            <span x-show="selectedToolId === tool.id"
                                  class="absolute top-1.5 right-1.5 w-4 h-4 rounded-full bg-emerald-500 text-white text-[10px] font-black grid place-items-center shadow">
                                ✓
                            </span>
                        </button>
                    </template>
                </div>
            </div>

            {{-- STASIUN TENGAH (6 Kolom): ALAS MEJA KERJA (4 SLOT) & TOMBOL RAKIT --}}
            <div class="lg:col-span-6 station-mat">
                <div class="flex items-center justify-between gap-2 text-white">
                    <div class="flex items-center gap-2">
                        <h2 class="font-display font-extrabold text-lg leading-none drop-shadow-[0_2px_0_rgba(0,0,0,0.25)]">
                            🛠️ Meja Rakit Upcycle
                        </h2>
                        <span class="bg-white text-amber-900 text-xs font-extrabold px-2.5 py-0.5 rounded-full shadow-sm"
                              x-text="`${filledSlotsCount}/4`"></span>
                    </div>

                    <div class="flex items-center gap-2">
                        <template x-if="assemblyMessage">
                            <span class="text-[11px] font-extrabold px-2.5 py-0.5 rounded-full shadow truncate max-w-[230px]"
                                  :class="{
                                      'bg-emerald-600 text-white': assemblyStatus === 'success',
                                      'bg-rose-600 text-white': assemblyStatus === 'error',
                                      'bg-amber-950 text-amber-100': assemblyStatus === 'warning' || assemblyStatus === 'info'
                                  }"
                                  x-text="assemblyMessage"></span>
                        </template>

                        <button type="button"
                                @click="clearWorkbench()"
                                :disabled="filledSlotsCount === 0 || isCrafting"
                                class="text-xs font-extrabold bg-white/25 hover:bg-white/40 disabled:opacity-35 text-white px-3 py-1 rounded-full transition">
                            Kosongkan
                        </button>
                    </div>
                </div>

                {{-- 4 Slot Bahan Rakit --}}
                <div class="grid grid-cols-4 gap-2.5 flex-1 min-h-0 items-stretch my-0.5">
                    <template x-for="(slot, idx) in workbenchSlots" :key="idx">
                        <button type="button"
                                @click="slot && removeFromWorkbench(idx)"
                                :class="slot
                                    ? 'bg-[#fff9eb] border-solid border-white text-[#472b16] shadow-[0_5px_0_rgba(92,51,10,0.28)] cursor-pointer hover:-translate-y-0.5'
                                    : 'bg-[#7d4916]/25 border-dashed border-[#fff4dc]/75 text-[#fff4dc]/80 cursor-default'"
                                class="rounded-2xl border-3 p-2 flex flex-col items-center justify-center relative transition min-h-[78px]">
                            <span class="absolute top-1.5 left-2 text-[10px] font-extrabold opacity-65" x-text="`#${idx+1}`"></span>
                            <template x-if="slot">
                                <span class="absolute top-1 right-1.5 w-4 h-4 rounded-full bg-rose-100 text-rose-600 text-[10px] font-black grid place-items-center">✕</span>
                            </template>

                            <template x-if="slot">
                                <div class="text-center">
                                    <div class="text-3xl leading-none mb-1 drop-shadow-sm" x-text="slot.icon"></div>
                                    <span class="font-display font-extrabold text-[11px] leading-tight line-clamp-1 block" x-text="slot.name"></span>
                                </div>
                            </template>
                            <template x-if="!slot">
                                <span class="text-2xl font-black">+</span>
                            </template>
                        </button>
                    </template>
                </div>

                {{-- Baris Bawah Meja Kerja: Info Alat Terpilih + Tombol 3D RAKIT PRODUK --}}
                <div class="flex items-center justify-between gap-3 pt-0.5">
                    <div class="flex items-center gap-2 text-white text-xs font-extrabold drop-shadow-[0_1px_0_rgba(0,0,0,0.3)] truncate">
                        <template x-if="selectedTool">
                            <span class="bg-[#e2f1ff] text-sky-950 border-2 border-sky-300 px-3 py-1 rounded-full shadow-sm flex items-center gap-1.5">
                                <span x-text="selectedTool.icon"></span>
                                <span x-text="selectedTool.name"></span>
                                <span class="text-[10px] font-black px-1.5 py-0.5 rounded-full bg-sky-200 text-sky-900"
                                      x-text="`LV${selectedTool.user_level || 1} · ${(effectiveCraftDurationMs(selectedTool) / 1000).toFixed(1).replace('.', ',')}s`"></span>
                            </span>
                        </template>
                        <template x-if="!selectedTool">
                            <span>👈 Pilih perkakas di stasiun kiri</span>
                        </template>
                    </div>

                    <button type="button"
                            @click="executeCrafting()"
                            :disabled="!canAssemble || isCrafting"
                            class="btn-tactile relative overflow-hidden rounded-2xl px-6 py-2 font-display font-extrabold text-base tracking-wide min-w-[175px] disabled:opacity-55 disabled:cursor-not-allowed"
                            :class="canAssemble ? 'btn-green' : 'bg-[#cfc6b8] text-[#787065] border-2 border-[#e2dcd1] shadow-[0_4px_0_#948c7e]'">
                        <span x-show="isCrafting"
                              class="absolute inset-y-0 left-0 bg-white/35 transition-all duration-150"
                              :style="`width: ${craftProgress}%`"></span>
                        <span class="relative flex items-center justify-center gap-1.5">
                            <span x-show="!isCrafting">🔨 Rakit Produk!</span>
                            <span x-show="isCrafting" x-cloak x-text="`⚙️ Merakit ${craftProgress}%`"></span>
                        </span>
                    </button>
                </div>
            </div>

            {{-- STASIUN KANAN (3 Kolom): NAMPAN & 2 PIRING SAJI KERAMIK --}}
            <div class="lg:col-span-3 station-tray">
                <div class="flex items-center justify-between px-1">
                    <h2 class="font-display font-extrabold text-base text-[#5a3408] flex items-center gap-1">
                        <span>🍽️</span> Nampan Saji
                    </h2>
                    <span class="text-[10px] font-extrabold text-amber-950/75">Klik piring = Saji</span>
                </div>

                <div class="grid grid-cols-2 gap-2.5 flex-1 items-center py-1">
                    <template x-for="(plate, pIdx) in servingPlates" :key="pIdx">
                        <div class="h-full flex items-center justify-center">
                            <button type="button"
                                    @click="plate && clickPlateToServe(pIdx)"
                                    @contextmenu.prevent="plate && discardPlate(pIdx)"
                                    :class="plate ? 'has-item' : ''"
                                    class="ceramic-plate">
                                <template x-if="plate">
                                    <div class="text-center px-1">
                                        <span class="text-3xl sm:text-4xl block leading-none drop-shadow" x-text="plate.output_icon"></span>
                                        <span class="text-[10px] font-display font-extrabold text-emerald-800 bg-emerald-100 border border-emerald-300 px-2 py-0.5 rounded-full mt-1 inline-block line-clamp-1">
                                            🤝 Sajikan
                                        </span>
                                    </div>
                                </template>
                                <template x-if="!plate">
                                    <span class="text-xs font-extrabold text-amber-950/30">Kosong</span>
                                </template>
                            </button>
                        </div>
                    </template>
                </div>

                <div class="flex items-center justify-between text-[11px] font-extrabold text-amber-950/80 px-1 lg:hidden">
                    <span>🪙 Koin: <b x-text="playerCoins"></b></span>
                    <span>🌱 Eco: <b x-text="playerEcoPoints"></b></span>
                </div>
            </div>
        </div>

        {{-- BARIS LACI BAWAH: KERANJANG BAHAN SAMPAH TERPILAH (SDG 12 BASKETS) --}}
        <div class="max-w-6xl w-full mx-auto bg-gradient-to-b from-[#e4ad72] to-[#c68643] border-3 border-[#f5d0a3] rounded-3xl px-3.5 py-2 shadow-[0_6px_0_#7d4c1b,0_10px_20px_rgba(0,0,0,0.28)]">
            <div class="flex items-center justify-between gap-2 mb-1.5 px-1">
                <span class="font-display font-extrabold text-sm text-white drop-shadow-[0_2px_0_#7d4c1b] flex items-center gap-1.5">
                    <span>🧺</span> Keranjang Bahan Daur Ulang Terpilah
                </span>
                <span class="text-[11px] font-bold text-[#fff8e7] hidden sm:inline">
                    Klik bahan untuk menaruh ke Meja Rakit • Stok habis? Klik keranjang untuk <b>Restok Cepat (+3)</b>!
                </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
                <template x-for="item in inventory" :key="item.id">
                    <button type="button"
                            @click="moveToWorkbench(item)"
                            :disabled="isRestockingId === item.id"
                            :class="item.quantity <= 0 ? 'empty-stock' : ''"
                            class="basket-drawer">
                        <div class="w-10 h-10 rounded-xl bg-white border-2 border-amber-200/80 shadow-inner grid place-items-center text-2xl shrink-0"
                             :class="item.quantity <= 0 ? 'grayscale opacity-60' : ''"
                             x-text="item.icon"></div>

                        <div class="min-w-0 flex-1">
                            <span class="font-display font-extrabold text-xs text-[#472b16] block leading-tight truncate" x-text="item.name"></span>
                            <span class="inline-block text-[9px] font-extrabold px-1.5 py-0.2 rounded-full mt-0.5"
                                  :class="categoryBadgeClass(item.category)"
                                  x-text="item.category"></span>
                            <template x-if="item.quantity <= 0">
                                <span class="block text-[9px] font-black text-orange-700 mt-0.5">🔄 Restok · 10🪙</span>
                            </template>
                        </div>

                        <span class="font-display font-extrabold text-xs px-2.5 py-0.5 rounded-full shrink-0"
                              :class="item.quantity > 0
                                  ? 'bg-[#ffd03b] text-[#472b16] shadow-[0_2px_0_#c78800]'
                                  : 'bg-gray-400 text-white'"
                              x-text="item.quantity > 0 ? `x${item.quantity}` : 'Habis'"></span>
                    </button>
                </template>
            </div>
        </div>
    </section>

    {{-- ═══ FLOATING SPEED BONUS & REWARD TOASTS ═══ --}}
    <div x-show="speedBonusFloat" x-cloak data-testid="speed-bonus-floating"
         class="fixed top-24 left-1/2 z-50 pointer-events-none animate-speed-bonus">
        <div class="bg-gradient-to-r from-emerald-500 via-lime-500 to-amber-400 text-white px-6 py-2.5 rounded-full shadow-2xl border-3 border-white text-center">
            <div class="font-display font-extrabold text-xl drop-shadow" x-text="speedBonusFloat ? `⚡ ${speedBonusFloat.label}` : '+Speed Bonus!'"></div>
            <div class="text-xs font-black" x-text="speedBonusFloat ? `🪙 +${speedBonusFloat.bonus_coins} Koin · 🏆 +${speedBonusFloat.bonus_score} Skor` : ''"></div>
        </div>
    </div>

    <div x-show="rewardPopup" x-cloak x-transition data-testid="reward-popup"
         class="fixed top-16 right-6 z-50 bg-[#fff8e7] border-3 border-amber-400 text-[#472b16] rounded-2xl px-4 py-2.5 shadow-[0_6px_0_#b87d0e] flex items-center gap-3">
        <span class="text-3xl">🎉</span>
        <div>
            <span class="font-display font-extrabold text-sm block text-emerald-700">Pesanan Terlayani!</span>
            <span class="text-xs font-black" x-text="rewardPopup ? `🪙 +${rewardPopup.coins} Koin  🌱 +${rewardPopup.eco_points} Eco` : ''"></span>
        </div>
    </div>

    {{-- ═══════════════════════════════════════════════════════════════════════
         MODAL 3-TAB STUDIO HUB (RESEP, UPGRADE KEMAMPUAN, KAMPANYE SDG 12)
         Diadaptasi dari Referensi Gambar 3, 4, dan 5!
         ═══════════════════════════════════════════════════════════════════════ --}}
    <div x-show="showStudioHub" x-cloak
         class="fixed inset-0 z-50 bg-[#0d2d33]/70 backdrop-blur-sm grid place-items-center p-3 sm:p-5">
        <div @click.away="showStudioHub = false" class="hub-modal-card">

            {{-- Ribbon Header Biru Cerah + Koin + Tombol X Oranye --}}
            <div class="hub-header-ribbon">
                <div class="flex items-center gap-3">
                    <span class="text-2xl">🛠️</span>
                    <h3 class="font-display font-extrabold text-2xl text-white drop-shadow-[0_2px_0_rgba(0,0,0,0.28)] tracking-wide">
                        Buku Studio & Upgrade SDG 12
                    </h3>
                </div>

                <div class="flex items-center gap-3">
                    <div class="bg-[#fef08a] border-2 border-white text-[#472b16] px-3.5 py-1 rounded-full font-display font-extrabold text-sm shadow">
                        🪙 <span x-text="playerCoins"></span>
                    </div>
                    <button type="button"
                            @click="showStudioHub = false"
                            class="btn-tactile btn-orange w-9 h-9 rounded-full font-display font-black text-lg grid place-items-center">
                        ✕
                    </button>
                </div>
            </div>

            {{-- Body: Sidebar Tab Kiri + Area Kartu Kanan --}}
            <div class="grid grid-cols-1 md:grid-cols-12 flex-1 min-h-0 overflow-hidden">

                {{-- Sidebar Kiri (3 Tab persis Referensi Gambar 3-5) --}}
                <aside class="md:col-span-3 p-4 border-b md:border-b-0 md:border-r-2 border-amber-300/60 flex md:flex-col gap-2 justify-center md:justify-start bg-[#fffdf4]/70">
                    <button type="button"
                            @click="hubTab = 'recipes'"
                            :class="hubTab === 'recipes' ? 'active' : 'hover:bg-amber-100/70'"
                            class="hub-tab-btn">
                        📖 Resep Kreasi
                    </button>

                    <button type="button"
                            @click="hubTab = 'upgrades'"
                            :class="hubTab === 'upgrades' ? 'active' : 'hover:bg-amber-100/70'"
                            class="hub-tab-btn">
                        ⚡ Upgrade Studio
                    </button>

                    <button type="button"
                            @click="hubTab = 'campaign'"
                            :class="hubTab === 'campaign' ? 'active' : 'hover:bg-amber-100/70'"
                            class="hub-tab-btn">
                        📣 Kampanye SDG 12
                    </button>
                </aside>

                {{-- Konten Tab Kanan --}}
                <div class="md:col-span-9 p-5 overflow-y-auto space-y-4">

                    {{-- TAB 1: RESEP KREASI UPCYCLING (Seperti Gambar 3 "Unlock Food") --}}
                    <div x-show="hubTab === 'recipes'" class="space-y-3">
                        <div class="bg-emerald-200/80 text-emerald-950 text-xs font-extrabold text-center py-1.5 px-4 rounded-full max-w-md mx-auto">
                            🌿 Pelajari resep daur ulang untuk meraih lebih banyak Koin & Eco-Points!
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3.5">
                            <template x-for="r in recipes" :key="r.id">
                                <div class="bg-white rounded-2xl border-2 border-amber-200/90 p-4 shadow-[0_5px_0_rgba(217,154,38,0.2)] flex flex-col justify-between text-center">
                                    <div>
                                        <div class="w-16 h-16 mx-auto rounded-full bg-gradient-to-b from-amber-50 to-amber-100 border-2 border-dashed border-amber-300 grid place-items-center text-4xl mb-2 shadow-inner"
                                             x-text="r.output_icon"></div>
                                        <h4 class="font-display font-extrabold text-base text-[#472b16] leading-snug" x-text="r.name"></h4>

                                        {{-- Syarat Bahan & Alat --}}
                                        <div class="my-2.5 flex flex-wrap justify-center gap-1">
                                            <template x-for="ing in r.ingredients" :key="ing.id">
                                                <span class="text-[11px] font-bold bg-[#fff4d2] border border-amber-300 px-2 py-0.5 rounded-full">
                                                    <span x-text="ing.icon"></span> <span x-text="ing.name"></span>
                                                </span>
                                            </template>
                                            <template x-if="r.tool">
                                                <span class="text-[11px] font-bold bg-sky-100 border border-sky-300 text-sky-900 px-2 py-0.5 rounded-full">
                                                    <span x-text="r.tool.icon"></span> <span x-text="r.tool.name"></span>
                                                </span>
                                            </template>
                                        </div>

                                        <p class="text-[11px] text-gray-500 line-clamp-2 mb-2" x-text="r.description"></p>
                                    </div>

                                    <div class="pt-2 border-t border-amber-100 space-y-2">
                                        <div class="text-xs font-extrabold text-amber-800">
                                            Hasil Karya: 🪙 <span x-text="r.coin_reward"></span> · 🌱 <span x-text="r.eco_points"></span>
                                        </div>
                                        <button type="button"
                                                @click="quickLoadRecipe(r)"
                                                class="btn-tactile btn-gold w-full py-1.5 rounded-xl font-display font-extrabold text-xs">
                                            ⚡ Pasang ke Meja Kerja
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
    <div x-show="stageEnded" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-[#0d2d33]/80 backdrop-blur-sm p-4" data-testid="stage-score-recap">
        <div class="bg-[#fff8e7] rounded-[28px] shadow-[0_10px_0_#8c5818,0_24px_48px_rgba(0,0,0,0.45)] max-w-md w-full p-6 text-center space-y-4 border-4 border-[#ffd03b]">
            <div class="text-4xl tracking-widest">
                <template x-for="i in 3" :key="i">
                    <span x-text="stageRecap && i <= stageRecap.stars ? '⭐' : '☆'"></span>
                </template>
            </div>

            <div>
                <span class="text-xs font-extrabold uppercase tracking-wider bg-emerald-100 text-emerald-800 px-3 py-0.5 rounded-full">Sesi Studio Selesai!</span>
                <h3 class="font-display font-extrabold text-3xl text-[#472b16] mt-1">
                    Stage <span x-text="stageRecap ? stageRecap.stage_number : stageNumber"></span> Berakhir!
                </h3>
            </div>

            <div class="p-4 rounded-2xl bg-gradient-to-r from-emerald-500 to-teal-600 text-white shadow-inner">
                <span class="text-xs uppercase font-extrabold text-emerald-100 block">Total Skor Upcycle</span>
                <span class="font-display font-extrabold text-4xl" x-text="stageRecap ? stageRecap.total_score : 0">0</span>
            </div>

            <div class="grid grid-cols-2 gap-2.5 text-xs font-bold">
                <div class="p-3 bg-white rounded-2xl border-2 border-emerald-200">
                    <span class="text-gray-500 block">Pelanggan Puas</span>
                    <span class="font-display font-extrabold text-xl text-emerald-700" x-text="`✅ ${stageRecap ? stageRecap.orders_completed : stageOrdersCompleted}`"></span>
                </div>
                <div class="p-3 bg-white rounded-2xl border-2 border-rose-200">
                    <span class="text-gray-500 block">Pelanggan Pergi</span>
                    <span class="font-display font-extrabold text-xl text-rose-600" x-text="`😤 ${stageRecap ? stageRecap.orders_expired : stageOrdersExpired}`"></span>
                </div>
                <div class="p-3 bg-white rounded-2xl border-2 border-amber-200">
                    <span class="text-gray-500 block">Koin Diraih</span>
                    <span class="font-display font-extrabold text-xl text-amber-600" x-text="`🪙 +${stageRecap ? stageRecap.coins_earned : stageCoinsEarned}`"></span>
                </div>
                <div class="p-3 bg-white rounded-2xl border-2 border-teal-200">
                    <span class="text-gray-500 block">Dampak SDG 12</span>
                    <span class="font-display font-extrabold text-xl text-teal-700" x-text="`🌱 +${stageRecap ? stageRecap.eco_points_earned : stageEcoEarned}`"></span>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row gap-2.5 pt-2">
                <button type="button"
                        @click="restartStage(false)"
                        :disabled="isRestartingStage"
                        class="flex-1 btn-tactile btn-gold py-3 rounded-2xl font-display font-extrabold text-base">
                    🔄 Ulang Stage
                </button>
                <button type="button"
                        @click="restartStage(true)"
                        :disabled="isRestartingStage"
                        class="flex-1 btn-tactile btn-green py-3 rounded-2xl font-display font-extrabold text-base">
                    🚀 Stage Berikutnya →
                </button>
            </div>
            <a href="{{ route('game.lobby') }}" class="inline-block text-xs font-extrabold text-amber-900/70 hover:underline">
                🏠 Kembali ke Lobi Studio
            </a>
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

    {{-- ═══ MODAL UPCYCLING BLUEPRINT (PBI-019 / F-07) ═══ --}}
    <div x-show="showBlueprintModal && blueprintData" x-cloak style="z-index: 9999;" class="fixed inset-0 z-50 flex items-center justify-center bg-[#0d2d33]/80 backdrop-blur-sm p-4" data-testid="upcycling-blueprint-modal">
        <div @click.away="showBlueprintModal = false" class="bg-[#fff8e7] rounded-[28px] shadow-[0_10px_0_#1b6b52,0_24px_48px_rgba(0,0,0,0.45)] max-w-md w-full p-6 space-y-4 border-4 border-emerald-500">
            <div class="flex items-start justify-between gap-3">
                <div class="flex items-center gap-3">
                    <div class="w-14 h-14 rounded-2xl bg-emerald-100 border-2 border-emerald-400 flex items-center justify-center text-3xl shrink-0"
                         x-text="blueprintData ? blueprintData.output_icon : '📘'"></div>
                    <div>
                        <span class="text-[11px] font-extrabold uppercase tracking-wider bg-emerald-100 text-emerald-800 px-2.5 py-0.5 rounded-full">
                            📘 Upcycling Blueprint • Resep Baru!
                        </span>
                        <h3 class="font-display font-extrabold text-xl text-[#472b16] mt-1" x-text="blueprintData ? blueprintData.craft_name : ''"></h3>
                    </div>
                </div>
                <button type="button" @click="showBlueprintModal = false" class="text-gray-400 hover:text-gray-700 font-bold text-lg leading-none">✕</button>
            </div>

            <div class="space-y-3 text-left">
                {{-- 1. Nama Kerajinan --}}
                <div class="p-3 rounded-2xl bg-white border-2 border-emerald-200">
                    <span class="text-[11px] font-extrabold uppercase text-emerald-700 block">Nama Kerajinan</span>
                    <span class="font-bold text-sm text-gray-800" x-text="blueprintData ? blueprintData.craft_name : ''"></span>
                </div>

                {{-- 2. Bahan Dasar --}}
                <div class="p-3 rounded-2xl bg-white border-2 border-amber-200">
                    <span class="text-[11px] font-extrabold uppercase text-amber-700 block mb-1.5">Bahan Dasar</span>
                    <div class="flex flex-wrap gap-1.5">
                        <template x-for="(mat, idx) in (blueprintData ? blueprintData.base_materials : [])" :key="idx">
                            <span class="inline-flex items-center gap-1 text-xs font-bold bg-amber-50 text-amber-900 border border-amber-300 px-2.5 py-1 rounded-xl">
                                <span x-text="mat.icon"></span>
                                <span x-text="`${mat.name} (x${mat.quantity})`"></span>
                            </span>
                        </template>
                    </div>
                </div>

                {{-- 3. Estimasi Nilai Guna --}}
                <div class="p-3 rounded-2xl bg-white border-2 border-teal-200">
                    <span class="text-[11px] font-extrabold uppercase text-teal-700 block">Estimasi Nilai Guna</span>
                    <span class="font-bold text-sm text-teal-900" x-text="blueprintData ? blueprintData.estimated_utility_value : ''"></span>
                </div>

                {{-- 4. Fakta Unik Pemanfaatan Limbah --}}
                <div class="p-3.5 rounded-2xl bg-gradient-to-br from-emerald-50 to-teal-50 border-2 border-emerald-300">
                    <span class="text-[11px] font-extrabold uppercase text-emerald-800 block mb-1">💡 Fakta Unik Pemanfaatan Limbah</span>
                    <p class="text-xs text-emerald-950 leading-relaxed font-medium" x-text="blueprintData ? blueprintData.fun_fact : ''"></p>
                </div>
            </div>

            <button type="button"
                    @click="showBlueprintModal = false"
                    class="w-full btn-tactile btn-green py-3 rounded-2xl font-display font-extrabold text-base">
                Tutup & Lanjutkan Bermain 🚀
            </button>
        </div>
    </div>

    @include('game.partials.eco-trend-modal')

</div>
@endsection
