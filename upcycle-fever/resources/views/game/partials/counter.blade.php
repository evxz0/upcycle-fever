<section class="studio-counter">
    <div class="station tools">
        <h2>Perkakas</h2>
        <div class="tool-list">
            <template x-for="tool in tools" :key="tool.id">
                <button type="button" class="tool" :aria-pressed="selectedToolId === tool.id" :title="tool.name"
                        @click="{{ $trial ? 'selectTool(tool.id)' : 'selectedToolId = tool.id' }}"
                        @if($trial) :class="{suggested: trialStep === 2 && tool.id === 1}" @endif>
                    <i class="sprite" :data-icon="tool.icon"></i>
                    <span>
                        <span x-text="tool.name"></span>
                        <small x-text="tool.action_type"></small>
                    </span>
                    <span x-show="tool.is_shop_item" x-text="`Lv${tool.user_level || 1}`"></span>
                </button>
            </template>
        </div>
    </div>

    <div class="station assembly" role="group" aria-label="Meja Kerja Perakitan">
        <div class="station-heading">
            <h2>Meja Rakit <small x-text="`${filledSlotsCount}/4`"></small></h2>
            <button type="button" :disabled="!filledSlotsCount || isCrafting"
                    @click="{{ $trial ? 'workbenchSlots.forEach((slot, i) => removeFromWorkbench(i))' : 'clearWorkbench()' }}">Kosongkan</button>
        </div>
        <div class="mat" role="group" aria-label="Slot bahan">
            <template x-for="(slot, idx) in workbenchSlots" :key="idx">
                <button type="button" class="slot" :disabled="!slot || isCrafting" @click="removeFromWorkbench(idx)"
                        :aria-label="slot ? `Kembalikan ${slot.name}` : `Slot ${idx+1} kosong`">
                    <template x-if="slot">
                        <span><i class="sprite" :data-icon="slot.icon"></i><span x-text="slot.short || slot.name"></span></span>
                    </template>
                    <span x-show="!slot">+</span>
                </button>
            </template>
        </div>
        <div class="assembly-controls">
            <div>
                <span x-text="selectedTool?.name || 'Pilih perkakas'"></span>
                @unless($trial)
                    <template x-if="selectedTool">
                        <small x-text="`Lv${selectedTool.user_level || 1} · ${(effectiveCraftDurationMs(selectedTool) / 1000).toFixed(1).replace('.', ',')} dtk`"></small>
                    </template>
                @endunless
            </div>
            <button type="button" class="pixel-btn honey" @click="executeCrafting()" :disabled="!canAssemble || isCrafting"
                    @if($trial) :class="{suggested: trialStep === 3 && canAssemble}" @endif>
                <i class="sprite" data-icon="🔨"></i>
                <span x-text="isCrafting ? `Merakit ${craftProgress}%` : 'Rakit Produk'"></span>
            </button>
        </div>
    </div>

    <div class="station serving">
        <h2>Piring Saji</h2>
        <div class="tray">
            <template x-for="(plate, pIdx) in {{ $trial ? '[servingPlate]' : 'servingPlates' }}" :key="pIdx">
                <button type="button" class="dish" :disabled="!plate"
                        @if($trial)
                            @click="serveCustomer()"
                        @else
                            @click="clickPlateToServe(pIdx)" @contextmenu.prevent="plate && discardPlate(pIdx)"
                        @endif
                        :title="plate?.name || 'Piring kosong'">
                    <template x-if="plate">
                        <span><i class="sprite" :data-icon="plate.output_icon || plate.icon"></i>Sajikan</span>
                    </template>
                    <span x-show="!plate">Kosong</span>
                </button>
            </template>
        </div>
        <small>{{ $trial ? 'Sajikan pesanan ke Budi' : 'Klik piring untuk menyajikan' }}</small>
    </div>

    <div class="station supply" role="group" aria-label="Inventaris Bahan Sampah Pemain">
        <div class="station-heading">
            <h2>Keranjang Bahan</h2>
            <small>Pilih bahan untuk merakit · Restok 10 koin</small>
        </div>
        <div class="supply-list">
            <template x-for="item in inventory" :key="item.id">
                <button type="button" class="material" @click="moveToWorkbench(item)" :title="`${item.name} · ${item.category}`"
                        @if($trial)
                            :class="{suggested: trialStep === 1 && [1,4].includes(item.id) && !workbenchSlots.some(slot => slot?.id === item.id)}"
                        @else
                            :disabled="isRestockingId === item.id"
                        @endif>
                    <i class="sprite" :data-icon="item.icon"></i>
                    <span><span x-text="item.short || item.name"></span><small x-text="item.category"></small></span>
                    <span class="quantity" :class="{empty: item.quantity <= 0}" x-text="item.quantity > 0 ? `×${item.quantity}` : 'Restok 10'"></span>
                </button>
            </template>
        </div>
    </div>
</section>
@php($message = $trial ? 'toastMessage' : 'assemblyMessage')
<div role="status" x-cloak x-show="{{ $message }}" class="studio-message" x-text="{{ $message }}"
     :class="{problem: ['error','warning'].includes({{ $trial ? 'toastType' : 'assemblyStatus' }})}"></div>
