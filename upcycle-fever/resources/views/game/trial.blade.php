@extends('layouts.app')
@section('title', 'Tutorial Bengkel')

@push('styles')
    <link rel="stylesheet" href="{{ asset('title/studio.css') }}">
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
}" class="studio-viewport trial">
    @include('game.partials.studio', ['trial' => true])

    <dialog x-ref="guide" class="parchment trial-panel" aria-label="Panduan studio">
        <form method="dialog"><button class="pixel-btn square" aria-label="Tutup panduan">×</button></form>
        <h2>Panduan Studio</h2>
        <div class="guide-tabs">
            <button class="pixel-btn" :class="{honey: guideTab === 'recipes'}" @click="guideTab = 'recipes'">Resep</button>
            <button class="pixel-btn" :class="{honey: guideTab === 'upgrades'}" @click="guideTab = 'upgrades'">Upgrade</button>
        </div>
        <div x-show="guideTab === 'recipes'">
            <i class="sprite" data-icon="🪴"></i>
            <h3 x-text="customer.recipe_name"></h3>
            <p>Ambil satu botol plastik dan satu kain perca. Pilih Gunting Serbaguna, tekan Rakit Produk, lalu sajikan pot ke Budi.</p>
            <p>Botol bekas bisa jadi wadah tanaman. Gunakan potongan kain sebagai tali gantungnya.</p>
        </div>
        <div x-show="guideTab === 'upgrades'">
            <i class="sprite" data-icon="⬆️"></i>
            <h3>Kembangkan bengkelmu</h3>
            <p>Masuk dengan akun pemain untuk menyimpan koin, membuka resep, meningkatkan perkakas, dan mengikuti kampanye SDG 12.</p>
            <a class="pixel-btn mint" href="{{ route('register') }}">Daftar Gratis</a>
        </div>
    </dialog>
    <dialog x-effect="if (completed) $el.showModal()" @cancel.prevent class="parchment trial-panel" aria-labelledby="trial-result">
        <i class="sprite" data-icon="🪴"></i>
        <h2 id="trial-result">Pesanan pertama selesai!</h2>
        <p>Pot gantung Budi sudah jadi. Botol dan kain perca yang tadinya akan dibuang kini bisa dipakai lagi.</p>
        <div class="balance"><i class="sprite" data-icon="🪙"></i>+60 Koin <i class="sprite" data-icon="🌱"></i>+35 Eco</div>
        <p>Hadiah ini hanya untuk uji coba. Daftar untuk mulai menyimpan progres bengkelmu.</p>
        <a class="pixel-btn honey" href="{{ route('register') }}">Daftar Gratis</a>
        <a class="pixel-btn" href="{{ route('login') }}">Masuk</a>
        <a href="{{ route('home') }}">Kembali ke Beranda</a>
    </dialog>
</div>
@endsection
