@extends('layouts.app')
@section('title', 'Mode Uji Coba (Trial) — Studio Upcycle')

@push('styles')
<style>
    .trial-viewport {
        height: 100dvh;
        width: 100vw;
        overflow: hidden;
        display: grid;
        grid-template-rows: minmax(225px, 42vh) 1fr;
        background: #1a6b72;
        position: relative;
        font-family: var(--f-body);
    }

    .studio-wall-trial {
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

    .wall-wing-l, .wall-wing-r {
        position: absolute;
        top: 0;
        bottom: 0;
        width: clamp(68px, 9vw, 145px);
        z-index: 2;
        pointer-events: none;
    }
    .wall-wing-l {
        left: 0;
        background:
            radial-gradient(circle at 30% 30%, rgba(255,255,255,0.18) 0 5px, transparent 6px) 0 0 / 28px 28px,
            linear-gradient(135deg, #62b6cb 0%, #4895ef 100%);
        clip-path: polygon(0 0, 100% 0, 72% 100%, 0 100%);
        border-right: 5px solid #3a7ca5;
    }
    .wall-wing-r {
        right: 0;
        background:
            radial-gradient(circle at 30% 30%, rgba(255,255,255,0.18) 0 5px, transparent 6px) 0 0 / 28px 28px,
            linear-gradient(225deg, #62b6cb 0%, #4895ef 100%);
        clip-path: polygon(0 0, 100% 0, 100% 100%, 28% 100%);
        border-left: 5px solid #3a7ca5;
    }

    .studio-floor-trial {
        height: 34px;
        background: repeating-linear-gradient(90deg, #5d8756 0px, #5d8756 46px, #52784b 46px, #52784b 49px);
        border-top: 4px solid #44663e;
        position: relative;
        z-index: 1;
    }

    @keyframes npcBob {
        0%, 100% { transform: translateY(0px); }
        50% { transform: translateY(-5px); }
    }
    .trial-npc {
        animation: npcBob 2.3s ease-in-out infinite;
        filter: drop-shadow(0 8px 8px rgba(0,0,0,0.3));
    }

    .trial-bubble {
        position: relative;
        background: linear-gradient(180deg, #fffef7 0%, #fff4d2 100%);
        border: 3px solid #d49a45;
        border-radius: 20px;
        padding: 9px 13px;
        box-shadow: 0 6px 0 rgba(92, 53, 15, 0.35), 0 10px 20px rgba(0,0,0,0.22);
        display: flex;
        align-items: stretch;
        gap: 10px;
        max-width: 340px;
    }
    .trial-bubble::before {
        content: "";
        position: absolute;
        left: -10px;
        bottom: 28px;
        width: 15px;
        height: 15px;
        background: #fff7dc;
        border-left: 3px solid #d49a45;
        border-bottom: 3px solid #d49a45;
        transform: rotate(45deg);
    }

    .trial-countertop {
        background: linear-gradient(180deg, #7bc4b2 0%, #56a897 14px, #3f7c85 14px, #32646d 100%);
        padding: clamp(8px, 1.3vh, 14px) clamp(10px, 1.8vw, 24px) clamp(10px, 1.5vh, 16px);
        display: grid;
        grid-template-rows: minmax(0, 1fr) auto;
        gap: clamp(8px, 1.3vh, 13px);
        position: relative;
        z-index: 15;
        box-shadow: inset 0 4px 0 rgba(255,255,255,0.38);
    }

    .ceramic-plate-trial {
        width: clamp(105px, 16vw, 155px);
        height: clamp(72px, 11vh, 102px);
        border-radius: 50% / 45%;
        background: radial-gradient(ellipse at 50% 38%, #ffffff 0%, #f4f1ea 62%, #ded8cc 100%);
        border: 3px solid #ffffff;
        box-shadow: inset 0 4px 8px rgba(0,0,0,0.08), inset 0 -5px 0 #cfc8b8, 0 6px 0 rgba(120, 74, 12, 0.32);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        transition: transform 0.15s cubic-bezier(.34,1.56,.64,1);
    }
    .ceramic-plate-trial.ready {
        cursor: pointer;
        border-color: #86efac;
        animation: npcBob 1.15s ease-in-out infinite;
    }

    @media (max-width: 900px), (max-height: 640px) {
        .trial-viewport {
            height: auto;
            min-height: 100dvh;
            overflow-y: auto;
            grid-template-rows: auto auto;
        }
        body {
            overflow-y: auto !important;
            height: auto !important;
        }
        .wall-wing-l, .wall-wing-r { display: none; }
    }
</style>
@endpush

@section('content')
<div x-data="{
    completed: false,
    trialStep: 1,
    isCrafting: false,
    craftProgress: 0,
    toastMessage: '',
    toastType: 'info',
    coins: 20,
    ecoPoints: 0,
    showGuideModal: false,
    guideTab: 'recipes',

    customer: {
        id: 'demo-1',
        name: 'Budi',
        role: 'Eco Enthusiast',
        avatar: '👨‍🌾',
        recipe_id: 1,
        recipe_name: 'Pot Gantung Tanaman Hias',
        recipe_icon: '🪴',
        dialog: 'Halo! Tolong buatkan Pot Gantung untuk kebun balkon saya ya!',
        patience: 100,
        status: 'waiting'
    },

    inventory: [
        { id: 1, name: 'Botol Plastik PET', short: 'Botol Plastik', category: 'Plastik', icon: '🧴', quantity: 2, eco_impact: 15 },
        { id: 4, name: 'Kain Perca Denim', short: 'Kain Perca', category: 'Tekstil', icon: '🧵', quantity: 2, eco_impact: 12 },
        { id: 2, name: 'Kardus Karton Bekas', short: 'Kardus Bekas', category: 'Kertas/Karton', icon: '📦', quantity: 1, eco_impact: 10 },
        { id: 3, name: 'Kaleng Aluminium', short: 'Kaleng Minuman', category: 'Logam', icon: '🥫', quantity: 0, eco_impact: 20 },
    ],

    tools: [
        { id: 1, name: 'Gunting Serbaguna', icon: '✂️', action_type: 'Memotong' },
        { id: 2, name: 'Lem Tembak Panas', icon: '🔫', action_type: 'Merekatkan' },
        { id: 3, name: 'Kuas Cat Warna', icon: '🖌️', action_type: 'Mewarnai' },
    ],

    selectedToolId: null,
    workbenchSlots: [null, null, null, null],
    servingPlate: null,

    get filledSlotsCount() {
        return this.workbenchSlots.filter(s => s !== null).length;
    },

    get selectedTool() {
        return this.tools.find(t => t.id === this.selectedToolId) || null;
    },

    get canAssemble() {
        return this.filledSlotsCount >= 1 && this.selectedToolId !== null && !this.servingPlate;
    },

    showNotification(msg, type = 'info') {
        this.toastMessage = msg;
        this.toastType = type;
        setTimeout(() => {
            if (this.toastMessage === msg) this.toastMessage = '';
        }, 3200);
    },

    init() {
        const savedData = sessionStorage.getItem('upcycle_trial_state');
        if (savedData) {
            try {
                const parsed = JSON.parse(savedData);
                if (parsed.completed) {
                    this.completed = true;
                    this.trialStep = 5;
                }
            } catch (e) {}
        }
    },

    saveTemporaryState() {
        sessionStorage.setItem('upcycle_trial_state', JSON.stringify({
            completed: this.completed,
            step: this.trialStep,
            customer_status: this.customer.status
        }));
    },

    moveToWorkbench(item) {
        if (this.isCrafting) return;
        if (item.quantity <= 0) {
            if (this.coins >= 10) {
                this.coins -= 10;
                item.quantity += 2;
                this.showNotification(`♻️ Restok ${item.short} +2 berhasil! (-10 Koin)`, 'success');
            } else {
                this.showNotification('Koin belum cukup untuk restok.', 'warning');
            }
            return;
        }

        const emptyIdx = this.workbenchSlots.findIndex(s => s === null);
        if (emptyIdx === -1) {
            this.showNotification('Meja Rakit penuh (maks 4 bahan)!', 'warning');
            return;
        }

        item.quantity--;
        this.workbenchSlots[emptyIdx] = { ...item };

        const hasBottle = this.workbenchSlots.some(s => s && s.id === 1);
        const hasFabric = this.workbenchSlots.some(s => s && s.id === 4);
        if (hasBottle && hasFabric && this.trialStep === 1) {
            this.trialStep = 2;
        }
    },

    removeFromWorkbench(index) {
        const item = this.workbenchSlots[index];
        if (!item || this.isCrafting) return;
        const inv = this.inventory.find(i => i.id === item.id);
        if (inv) inv.quantity++;
        this.workbenchSlots[index] = null;
    },

    selectTool(toolId) {
        if (this.isCrafting) return;
        this.selectedToolId = toolId;
        if (this.trialStep === 2 && toolId === 1) {
            this.trialStep = 3;
        }
    },

    executeCrafting() {
        if (!this.selectedToolId) {
            this.showNotification('Pilih Gunting Serbaguna di stasiun kiri dulu!', 'warning');
            return;
        }

        const matIds = this.workbenchSlots.filter(s => s !== null).map(s => s.id);
        const hasBottle = matIds.includes(1);
        const hasFabric = matIds.includes(4);

        if (!hasBottle || !hasFabric || this.selectedToolId !== 1 || matIds.length !== 2) {
            this.showNotification('Resep Pot Gantung butuh: 1x Botol Plastik + 1x Kain Perca + Gunting!', 'error');
            return;
        }

        this.isCrafting = true;
        this.craftProgress = 0;

        const interval = setInterval(() => {
            this.craftProgress += 25;
            if (this.craftProgress >= 100) {
                clearInterval(interval);
                this.isCrafting = false;
                this.servingPlate = {
                    id: 1,
                    name: 'Pot Gantung Tanaman Hias',
                    icon: '🪴',
                    eco_points: 35,
                    coins: 60
                };
                this.workbenchSlots = [null, null, null, null];
                this.trialStep = 4;
                this.showNotification('🎉 Pot Gantung selesai! Klik Piring Saji untuk menyerahkan ke Budi!', 'success');
            }
        }, 180);
    },

    serveCustomer() {
        if (!this.servingPlate) return;

        this.coins += 60;
        this.ecoPoints += 35;
        this.customer.status = 'served';
        this.servingPlate = null;
        this.trialStep = 5;
        this.completed = true;
        this.saveTemporaryState();

        fetch('{{ route('guest.trial.complete') }}', {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        });
    }
}" class="trial-viewport">

    {{-- ═══════════════════════════════════════════════════════════════════════
         ATAS: DINDING KAYU STUDIO, JENDELA TAMAN SDG 12, HUD & PELANGGAN DEMO
         ═══════════════════════════════════════════════════════════════════════ --}}
    <section class="studio-wall-trial">

        {{-- Dinding Perspektif Samping --}}
        <div class="wall-wing-l">
            <div class="mt-16 ml-3 w-12 bg-[#fff9e6] border-2 border-amber-700 rounded-lg p-1 rotate-[-6deg] shadow-md text-center">
                <span class="text-sm block">🌍</span>
                <span class="text-[8px] font-extrabold text-emerald-800 block">SDG 12.5</span>
            </div>
        </div>
        <div class="wall-wing-r flex flex-col items-end pr-3 pt-16">
            <div class="w-14 h-2 bg-slate-300 rounded-full border border-slate-500"></div>
            <div class="flex gap-1.5 pr-2 -mt-1 text-xl"><span>🪴</span><span>🧹</span></div>
        </div>

        {{-- TOP FLOATING HUD --}}
        <header class="absolute top-2.5 inset-x-3 sm:inset-x-5 z-30 flex items-center justify-between gap-2">
            {{-- Kiri: Kembali + Badge Trial --}}
            <div class="flex items-center gap-2">
                <a href="{{ route('home') }}"
                   class="btn-tactile bg-white text-[#472b16] border-3 border-[#d49a45] rounded-2xl px-3.5 py-1.5 shadow-[0_4px_0_#8c5818] font-display font-extrabold text-sm flex items-center gap-1">
                    <span>↩</span>
                    <span class="hidden sm:inline">Beranda</span>
                </a>

                <div class="bg-gradient-to-b from-[#ffab4a] to-[#e06d06] text-white border-2 border-[#ffe0b2] rounded-2xl px-3.5 py-1 shadow-[0_4px_0_#9e4800] flex items-center gap-2">
                    <span class="text-base">🎮</span>
                    <div class="leading-tight">
                        <b class="font-display text-sm block">Trial: Stage 1</b>
                    </div>
                    <a href="{{ route('register') }}" class="bg-white text-[#cc6506] text-xs font-extrabold px-2.5 py-0.5 rounded-full shadow-sm hover:scale-105 transition">
                        Daftar →
                    </a>
                </div>
            </div>

            {{-- Tengah: Progress Langkah Tutorial --}}
            <div class="hidden md:flex items-center gap-2.5 bg-[#fff8e7] border-3 border-[#ffe28a] rounded-full px-4 py-1.5 shadow-[0_5px_0_#b87d0e] max-w-lg flex-1">
                <span class="w-7 h-7 rounded-full bg-emerald-500 text-white font-display font-extrabold text-sm grid place-items-center shadow-[0_2px_0_#15803d] shrink-0"
                      x-text="trialStep <= 4 ? trialStep : '✓'"></span>
                <div class="min-w-0 flex-1">
                    <span class="text-[10px] font-black uppercase tracking-wider text-emerald-700 block leading-none"
                          x-text="`Petunjuk Studio · Langkah ${Math.min(trialStep, 4)} / 4`"></span>
                    <p class="text-xs font-extrabold text-[#472b16] truncate mt-0.5">
                        <span x-show="trialStep === 1">Klik <b>Botol Plastik</b> & <b>Kain Perca</b> di keranjang bawah!</span>
                        <span x-show="trialStep === 2">Pilih <b>Gunting Serbaguna (✂️)</b> di stasiun kiri!</span>
                        <span x-show="trialStep === 3">Tekan tombol hijau <b>🔨 Rakit Produk!</b></span>
                        <span x-show="trialStep === 4">Klik <b>Piring Saji</b> untuk menyerahkan ke Budi!</span>
                        <span x-show="trialStep >= 5">🎉 Selamat! Pesanan pertama berhasil disajikan!</span>
                    </p>
                </div>
            </div>

            {{-- Kanan: Koin, Preview Upgrade, & Info --}}
            <div class="flex items-center gap-2">
                <div class="bg-[#fff8e7] border-2 border-amber-300 text-[#472b16] px-3 py-1.5 rounded-2xl shadow-[0_4px_0_#b87d0e] font-display font-extrabold text-sm flex items-center gap-1">
                    <span>🪙</span>
                    <span x-text="coins">20</span>
                </div>

                <button type="button"
                        @click="guideTab = 'upgrades'; showGuideModal = true"
                        class="btn-tactile btn-gold rounded-2xl px-3 py-1.5 font-display font-extrabold text-xs hidden sm:flex items-center gap-1">
                    <span>⬆️</span> Upgrade
                </button>

                <button type="button"
                        @click="guideTab = 'recipes'; showGuideModal = true"
                        class="btn-tactile btn-cyan w-10 h-10 rounded-2xl font-display font-black text-lg grid place-items-center">
                    i
                </button>
            </div>
        </header>

        {{-- Jendela Taman Hijau SDG 12 --}}
        <div class="absolute inset-x-0 top-14 bottom-9 flex items-stretch justify-center gap-4 px-20 sm:px-32 pointer-events-none z-0">
            <div class="flex-1 max-w-xs rounded-2xl border-[6px] border-[#5c3214] bg-gradient-to-b from-[#7dd3fc] via-[#bae6fd] to-[#bbf7d0] relative overflow-hidden hidden sm:block">
                <div class="absolute top-3 left-6 w-12 h-4 bg-white/80 rounded-full"></div>
                <div class="absolute -bottom-4 -left-6 w-44 h-16 bg-[#4ade80] rounded-t-full"></div>
                <div class="absolute -bottom-5 right-0 w-48 h-20 bg-[#22c55e] rounded-t-full"></div>
                <div class="absolute bottom-4 left-8 text-2xl">🌳</div>
                <div class="absolute bottom-5 right-10 text-2xl">🏡</div>
            </div>

            <div class="w-28 rounded-t-2xl border-[6px] border-b-0 border-[#5c3214] bg-gradient-to-b from-[#93c5fd] to-[#dcfce7] relative overflow-hidden hidden md:block">
                <div class="absolute inset-x-0 bottom-0 h-3/5 bg-[#8c5227] border-t-4 border-[#5c3214] grid grid-cols-2 gap-0.5 p-1">
                    <div class="bg-[#a46334] rounded-sm"></div>
                    <div class="bg-[#a46334] rounded-sm"></div>
                </div>
            </div>

            <div class="flex-1 max-w-xs rounded-2xl border-[6px] border-[#5c3214] bg-gradient-to-b from-[#7dd3fc] via-[#bae6fd] to-[#bbf7d0] relative overflow-hidden hidden sm:block">
                <div class="absolute top-4 left-10 w-14 h-4 bg-white/80 rounded-full"></div>
                <div class="absolute -bottom-5 -left-4 w-48 h-20 bg-[#22c55e] rounded-t-full"></div>
                <div class="absolute -bottom-4 -right-6 w-44 h-16 bg-[#4ade80] rounded-t-full"></div>
                <div class="absolute bottom-4 left-8 text-2xl">🌻</div>
                <div class="absolute bottom-5 right-10 text-2xl">♻️</div>
            </div>
        </div>

        {{-- PELANGGAN TUTORIAL BERDIRI DI TENGAH DEPAN JENDELA --}}
        <div class="relative z-10 flex items-end justify-center gap-3 px-4 pt-12 sm:pt-0 mb-[-4px]">
            {{-- Karakter Budi --}}
            <div class="trial-npc flex flex-col items-center"
                 @click="servingPlate && serveCustomer()"
                 :class="servingPlate ? 'cursor-pointer' : ''">
                <div class="w-20 h-20 rounded-full bg-gradient-to-b from-[#fff5dc] to-[#ffd28a] border-4 border-white shadow-md grid place-items-center text-5xl relative z-10">
                    <span x-text="customer.avatar"></span>
                </div>
                <div class="-mt-3 w-16 h-9 rounded-t-2xl rounded-b-lg bg-gradient-to-b from-emerald-400 to-emerald-600 border-2 border-emerald-200 flex items-center justify-center pt-1 text-white font-display font-extrabold text-xs">
                    Budi
                </div>
            </div>

            {{-- Balon Pesanan Vertikal (Seperti Gambar Referensi 2!) --}}
            <div class="trial-bubble"
                 :class="servingPlate ? 'ring-4 ring-emerald-400 cursor-pointer' : ''"
                 @click="servingPlate && serveCustomer()">

                {{-- Bar Kesabaran Vertikal --}}
                <div class="flex flex-col items-center justify-between py-0.5">
                    <div class="w-3.5 h-24 rounded-full bg-amber-950/15 p-0.5 flex flex-col justify-end">
                        <div class="w-full h-full rounded-full bg-gradient-to-t from-emerald-600 to-lime-400"></div>
                    </div>
                    <span class="text-[9px] font-black text-emerald-700 mt-0.5">100%</span>
                </div>

                {{-- Isi Balon Pesanan --}}
                <div class="flex-1 space-y-1.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="bg-emerald-100 text-emerald-800 text-[10px] font-extrabold px-2 py-0.5 rounded-full" x-text="customer.role"></span>
                        <span class="text-[11px] font-black text-amber-700">🪙 +60 · 🌱 +35</span>
                    </div>

                    <div class="flex items-center gap-2">
                        <span class="text-3xl leading-none" x-text="customer.recipe_icon"></span>
                        <span class="font-display font-extrabold text-sm sm:text-base text-[#472b16] leading-tight" x-text="customer.recipe_name"></span>
                    </div>

                    <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                        <span class="text-[11px] font-extrabold bg-[#fff0cc] border border-[#f1d18a] px-2 py-0.5 rounded-full">🧴 Botol Plastik</span>
                        <span class="text-xs font-bold opacity-50">+</span>
                        <span class="text-[11px] font-extrabold bg-[#fff0cc] border border-[#f1d18a] px-2 py-0.5 rounded-full">🧵 Kain Perca</span>
                        <span class="text-[11px] font-extrabold bg-[#e2f1ff] border border-[#a9d1f5] text-sky-900 px-2 py-0.5 rounded-full">✂️ Memotong</span>
                    </div>
                </div>
            </div>
        </div>

        <div class="studio-floor-trial"></div>
    </section>

    {{-- ═══════════════════════════════════════════════════════════════════════
         BAWAH: COUNTERTOP MEJA STUDIO 3D & KERANJANG BAHAN DAUR ULANG
         ═══════════════════════════════════════════════════════════════════════ --}}
    <section class="trial-countertop">

        {{-- Petunjuk Mobile --}}
        <div class="md:hidden bg-[#fff8e7] border-2 border-amber-300 rounded-xl px-3 py-1.5 text-xs font-extrabold text-[#472b16] flex items-center gap-2">
            <span class="w-5 h-5 rounded-full bg-emerald-500 text-white grid place-items-center text-[11px]" x-text="Math.min(trialStep,4)"></span>
            <span x-show="trialStep === 1">Klik Botol Plastik & Kain Perca di bawah!</span>
            <span x-show="trialStep === 2">Pilih Gunting Serbaguna (✂️)!</span>
            <span x-show="trialStep === 3">Klik tombol 🔨 Rakit Produk!</span>
            <span x-show="trialStep >= 4">Klik Piring Saji untuk serahkan ke Budi!</span>
        </div>

        <div class="max-w-6xl w-full mx-auto grid grid-cols-1 lg:grid-cols-12 gap-3 min-h-0">

            {{-- STASIUN KIRI: RAK PERKAKAS --}}
            <div class="lg:col-span-3 bg-gradient-to-b from-[#ff7e47] to-[#e0531f] border-3 border-[#ffb088] rounded-3xl p-2.5 shadow-[0_7px_0_#9e3109] flex flex-col gap-2">
                <h2 class="font-display font-extrabold text-base text-white drop-shadow-[0_2px_0_rgba(0,0,0,0.25)] px-1">
                    🧰 Stasiun Perkakas
                </h2>
                <div class="grid grid-cols-3 lg:grid-cols-1 gap-2 flex-1">
                    <template x-for="tool in tools" :key="tool.id">
                        <button type="button"
                                @click="selectTool(tool.id)"
                                :class="selectedToolId === tool.id
                                    ? 'bg-[#eaffef] border-emerald-500 ring-3 ring-emerald-300/70'
                                    : (trialStep === 2 && tool.id === 1 ? 'bg-[#fff8e7] border-amber-300 ring-3 ring-yellow-300 animate-pulse' : 'bg-[#fff8e7] border-[#e4c89a]')"
                                class="btn-tactile rounded-2xl border-3 px-3 py-1.5 shadow-[0_4px_0_rgba(0,0,0,0.22)] flex items-center justify-between gap-2 text-left">
                            <div class="flex items-center gap-2">
                                <span class="text-2xl" x-text="tool.icon"></span>
                                <div>
                                    <b class="font-display text-xs sm:text-sm text-[#472b16] block leading-tight" x-text="tool.name"></b>
                                    <small class="text-[10px] font-bold text-amber-900/70" x-text="tool.action_type"></small>
                                </div>
                            </div>
                            <span class="w-5 h-5 rounded-full border-2 grid place-items-center text-xs font-black shrink-0"
                                  :class="selectedToolId === tool.id ? 'bg-emerald-500 border-emerald-700 text-white' : 'bg-white border-amber-300 text-transparent'">
                                ✓
                            </span>
                        </button>
                    </template>
                </div>
            </div>

            {{-- STASIUN TENGAH: ALAS MEJA RAKIT 4 SLOT --}}
            <div class="lg:col-span-6 bg-gradient-to-b from-[#f6b25b] to-[#e09132] border-3 border-[#ffd699] rounded-3xl p-3 shadow-[0_7px_0_#9c5b11] flex flex-col justify-between gap-2">
                <div class="flex items-center justify-between text-white">
                    <div class="flex items-center gap-2">
                        <h2 class="font-display font-extrabold text-lg leading-none drop-shadow-[0_2px_0_rgba(0,0,0,0.25)]">
                            🛠️ Meja Rakit Studio
                        </h2>
                        <span class="bg-white text-amber-900 text-xs font-extrabold px-2.5 py-0.5 rounded-full" x-text="`${filledSlotsCount}/4`"></span>
                    </div>

                    <div class="flex items-center gap-2">
                        <template x-if="toastMessage">
                            <span class="text-[11px] font-extrabold px-2.5 py-0.5 rounded-full shadow truncate max-w-[210px]"
                                  :class="toastType === 'error' ? 'bg-rose-600 text-white' : 'bg-emerald-600 text-white'"
                                  x-text="toastMessage"></span>
                        </template>
                        <button type="button"
                                @click="workbenchSlots.forEach((s, idx) => removeFromWorkbench(idx))"
                                :disabled="filledSlotsCount === 0"
                                class="text-xs font-extrabold bg-white/25 hover:bg-white/40 disabled:opacity-35 text-white px-3 py-1 rounded-full">
                            Kosongkan
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-4 gap-2.5 flex-1 items-stretch my-0.5">
                    <template x-for="(slot, idx) in workbenchSlots" :key="idx">
                        <button type="button"
                                @click="slot && removeFromWorkbench(idx)"
                                :class="slot
                                    ? 'bg-[#fff9eb] border-solid border-white text-[#472b16] shadow-[0_5px_0_rgba(92,51,10,0.28)] cursor-pointer'
                                    : 'bg-[#7d4916]/25 border-dashed border-[#fff4dc]/75 text-[#fff4dc]/80 cursor-default'"
                                class="rounded-2xl border-3 p-2 flex flex-col items-center justify-center relative min-h-[76px]">
                            <span class="absolute top-1.5 left-2 text-[10px] font-extrabold opacity-65" x-text="`#${idx+1}`"></span>
                            <template x-if="slot">
                                <div class="text-center">
                                    <div class="text-3xl leading-none mb-1" x-text="slot.icon"></div>
                                    <span class="font-display font-extrabold text-[11px] leading-tight block" x-text="slot.short"></span>
                                </div>
                            </template>
                            <template x-if="!slot">
                                <span class="text-2xl font-black">+</span>
                            </template>
                        </button>
                    </template>
                </div>

                <div class="flex items-center justify-between gap-3">
                    <div class="text-white text-xs font-extrabold truncate">
                        <template x-if="selectedTool">
                            <span class="bg-[#e2f1ff] text-sky-950 border-2 border-sky-300 px-3 py-1 rounded-full inline-flex items-center gap-1">
                                <span x-text="selectedTool.icon"></span>
                                <span x-text="selectedTool.name"></span>
                            </span>
                        </template>
                        <template x-if="!selectedTool">
                            <span>👈 Pilih perkakas di kiri</span>
                        </template>
                    </div>

                    <button type="button"
                            @click="executeCrafting()"
                            :disabled="!canAssemble || isCrafting"
                            class="btn-tactile relative overflow-hidden rounded-2xl px-6 py-2 font-display font-extrabold text-base min-w-[175px] disabled:opacity-55"
                            :class="canAssemble ? 'btn-green' : 'bg-[#cfc6b8] text-[#787065] border-2 border-[#e2dcd1] shadow-[0_4px_0_#948c7e]'">
                        <span x-show="isCrafting" class="absolute inset-y-0 left-0 bg-white/35 transition-all" :style="`width: ${craftProgress}%`"></span>
                        <span class="relative">
                            <span x-show="!isCrafting">🔨 Rakit Produk!</span>
                            <span x-show="isCrafting" x-cloak x-text="`⚙️ Merakit ${craftProgress}%`"></span>
                        </span>
                    </button>
                </div>
            </div>

            {{-- STASIUN KANAN: NAMPAN & PIRING KERAMIK --}}
            <div class="lg:col-span-3 bg-gradient-to-b from-[#ffd166] to-[#f4a62a] border-3 border-[#ffeaad] rounded-3xl p-3 shadow-[0_7px_0_#a86808] flex flex-col justify-between items-center">
                <div class="w-full flex items-center justify-between">
                    <h2 class="font-display font-extrabold text-base text-[#5a3408]">🍽️ Meja Saji</h2>
                    <span class="text-[10px] font-extrabold text-amber-950/75" x-text="servingPlate ? 'Klik untuk serahkan!' : 'Rakit dulu'"></span>
                </div>

                <div class="my-auto py-1">
                    <button type="button"
                            @click="servingPlate && serveCustomer()"
                            :class="servingPlate ? 'ready' : ''"
                            class="ceramic-plate-trial">
                        <template x-if="servingPlate">
                            <div class="text-center">
                                <span class="text-4xl block leading-none" x-text="servingPlate.icon"></span>
                                <span class="bg-emerald-500 text-white text-[10px] font-extrabold px-2.5 py-0.5 rounded-full mt-1 inline-block shadow">
                                    🤝 Sajikan ke Budi!
                                </span>
                            </div>
                        </template>
                        <template x-if="!servingPlate">
                            <span class="text-xs font-extrabold text-amber-950/30">Kosong</span>
                        </template>
                    </button>
                </div>

                <span class="text-[10px] font-extrabold text-amber-950/70">Target Demo: 1 Pelanggan</span>
            </div>
        </div>

        {{-- KERANJANG BAHAN DAUR ULANG BAWAH --}}
        <div class="max-w-6xl w-full mx-auto bg-gradient-to-b from-[#e4ad72] to-[#c68643] border-3 border-[#f5d0a3] rounded-3xl px-3.5 py-2 shadow-[0_6px_0_#7d4c1b]">
            <div class="flex items-center justify-between mb-1.5 px-1">
                <span class="font-display font-extrabold text-sm text-white drop-shadow-[0_2px_0_#7d4c1b]">
                    🧺 Keranjang Bahan Sampah Terpilah
                </span>
                <span class="text-[11px] font-bold text-[#fff8e7] hidden sm:inline">
                    Klik bahan untuk menaruh ke Meja Rakit • Habis? Klik untuk Restok (10 Koin)
                </span>
            </div>

            <div class="grid grid-cols-2 lg:grid-cols-4 gap-2.5">
                <template x-for="item in inventory" :key="item.id">
                    <button type="button"
                            @click="moveToWorkbench(item)"
                            :class="item.quantity > 0
                                ? (trialStep === 1 && (item.id === 1 || item.id === 4) ? 'bg-[#fff9ea] border-emerald-400 ring-3 ring-emerald-300/70' : 'bg-[#fff9ea] border-[#e0be82]')
                                : 'bg-gray-200 border-dashed border-gray-400'"
                            class="btn-tactile rounded-2xl border-3 p-2 shadow-[0_5px_0_#8c6223] flex items-center justify-between gap-2.5 text-left">
                        <div class="w-10 h-10 rounded-xl bg-white border border-amber-200 grid place-items-center text-2xl shrink-0"
                             :class="item.quantity <= 0 ? 'grayscale opacity-50' : ''"
                             x-text="item.icon"></div>

                        <div class="min-w-0 flex-1">
                            <b class="font-display text-xs sm:text-sm text-[#472b16] block truncate" x-text="item.short"></b>
                            <small class="text-[10px] font-bold text-amber-900/70 block" x-text="item.category"></small>
                            <template x-if="item.quantity <= 0">
                                <span class="text-[9px] font-black text-orange-700 block">🔄 Restok · 10🪙</span>
                            </template>
                        </div>

                        <span class="font-display font-extrabold text-xs px-2.5 py-0.5 rounded-full"
                              :class="item.quantity > 0 ? 'bg-[#ffd03b] text-[#472b16] shadow-[0_2px_0_#c78800]' : 'bg-gray-400 text-white'"
                              x-text="item.quantity > 0 ? `x${item.quantity}` : 'Habis'"></span>
                    </button>
                </template>
            </div>
        </div>
    </section>

    {{-- MODAL PREVIEW BUKU RESEP & UPGRADE STUDIO (UNTUK TAMU) --}}
    <div x-show="showGuideModal" x-cloak class="fixed inset-0 z-50 bg-[#0d2d33]/75 backdrop-blur-sm grid place-items-center p-4">
        <div @click.away="showGuideModal = false" class="bg-[#fff8e7] border-4 border-[#38bdf8] rounded-[28px] shadow-[0_12px_0_#0369a1] max-w-2xl w-full overflow-hidden">
            <div class="bg-gradient-to-r from-[#0284c7] to-[#22d3ee] px-5 py-3 flex items-center justify-between border-b-4 border-pink-400">
                <h3 class="font-display font-extrabold text-xl text-white">📖 Panduan Studio & Fitur Akun Penuh</h3>
                <button type="button" @click="showGuideModal = false" class="btn-tactile btn-orange w-8 h-8 rounded-full font-display font-black">✕</button>
            </div>

            <div class="p-5 space-y-4">
                <div class="flex gap-2 justify-center">
                    <button type="button" @click="guideTab = 'recipes'" :class="guideTab === 'recipes' ? 'btn-cyan' : 'bg-amber-100 text-amber-900'" class="px-4 py-1.5 rounded-full font-display font-extrabold text-sm">
                        📖 Resep Demo
                    </button>
                    <button type="button" @click="guideTab = 'upgrades'" :class="guideTab === 'upgrades' ? 'btn-cyan' : 'bg-amber-100 text-amber-900'" class="px-4 py-1.5 rounded-full font-display font-extrabold text-sm">
                        ⚡ Preview Upgrade Studio
                    </button>
                </div>

                <div x-show="guideTab === 'recipes'" class="bg-white rounded-2xl border-2 border-amber-200 p-4 flex items-center gap-4">
                    <div class="w-16 h-16 rounded-full bg-amber-50 border-2 border-dashed border-amber-300 grid place-items-center text-4xl shrink-0">🪴</div>
                    <div>
                        <h4 class="font-display font-extrabold text-base text-[#472b16]">Pot Gantung Tanaman Hias</h4>
                        <p class="text-xs font-bold text-emerald-700">Bahan: 🧴 Botol Plastik PET + 🧵 Kain Perca • Alat: ✂️ Gunting Serbaguna</p>
                        <p class="text-xs text-gray-500 mt-1">Mendaur ulang botol PET menjadi pot mandiri menghemat hingga 70% energi dibanding memproduksi plastik baru (SDG 12.5).</p>
                    </div>
                </div>

                <div x-show="guideTab === 'upgrades'" x-cloak class="bg-white rounded-2xl border-2 border-amber-200 p-4 text-center space-y-3">
                    <div class="text-4xl">🚀</div>
                    <h4 class="font-display font-extrabold text-lg text-[#472b16]">Buka Seluruh Resep, Upgrade LV1–LV3 & Kampanye SDG 12!</h4>
                    <p class="text-xs text-gray-600 max-w-md mx-auto">Daftar akun pemain gratis untuk menyimpan Koin, meningkatkan kecepatan meja studio, membuka pesanan dinamis AI, dan mengelola Gudang Pemilahan Sampah!</p>
                    <a href="{{ route('register') }}" class="inline-block btn-tactile btn-green px-6 py-2.5 rounded-full font-display font-extrabold text-sm">
                        ✨ Daftar Akun Pemain Gratis
                    </a>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL STAGE TRIAL COMPLETED --}}
    <div x-show="completed" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-[#0d2d33]/80 backdrop-blur-sm p-4">
        <div class="bg-[#fff8e7] rounded-[28px] shadow-[0_10px_0_#8c5818,0_24px_48px_rgba(0,0,0,0.45)] max-w-md w-full p-6 text-center space-y-4 border-4 border-[#ffd03b]">
            <div class="text-4xl tracking-widest">⭐⭐⭐</div>
            <div>
                <span class="text-xs font-extrabold uppercase tracking-wider bg-emerald-100 text-emerald-800 px-3 py-0.5 rounded-full">Babak Uji Coba Selesai!</span>
                <h3 class="font-display font-extrabold text-3xl text-[#472b16] mt-1">Hebat, Eco-Crafter!</h3>
                <p class="text-xs font-bold text-amber-900/75 mt-1">Kamu berhasil mengubah limbah plastik & kain perca menjadi karya bernilai tinggi!</p>
            </div>

            <div class="grid grid-cols-2 gap-3 p-3 bg-white rounded-2xl border-2 border-amber-200">
                <div>
                    <span class="text-[10px] font-bold text-gray-400 block">Simulasi Koin</span>
                    <span class="font-display font-extrabold text-lg text-amber-600">🪙 +60 Koin</span>
                </div>
                <div>
                    <span class="text-[10px] font-bold text-gray-400 block">Dampak SDG 12</span>
                    <span class="font-display font-extrabold text-lg text-emerald-600">🌱 +35 Eco</span>
                </div>
            </div>

            <div class="bg-emerald-50 border-2 border-emerald-200 rounded-2xl p-3 text-left text-xs">
                <b class="text-emerald-800 block">💡 Fakta SDG 12 Target 12.5:</b>
                <span class="text-emerald-950/80">Upcycling memperpanjang siklus hidup material dan menekan timbulan limbah di TPA secara nyata.</span>
            </div>

            <div class="space-y-2.5 pt-1">
                <a href="{{ route('register') }}" class="w-full block btn-tactile btn-green py-3 rounded-2xl font-display font-extrabold text-base">
                    ✨ Daftar Gratis & Buka Semua Stage!
                </a>
                <a href="{{ route('login') }}" class="w-full block btn-tactile btn-gold py-2.5 rounded-2xl font-display font-extrabold text-sm">
                    Sudah Punya Akun? Masuk
                </a>
                <a href="{{ route('home') }}" class="text-xs font-extrabold text-amber-900/60 hover:underline block pt-1">
                    Kembali ke Beranda
                </a>
            </div>
        </div>
    </div>

</div>
@endsection
