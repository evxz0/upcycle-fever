@include('partials.title-icon')
<section class="studio-room">
    <header class="studio-hud">
        <a class="pixel-btn" href="{{ route(!$trial && auth()->check() ? 'game.lobby' : 'home') }}" aria-label="Kembali">
            <svg aria-hidden="true"><use href="#back"/></svg>
            <span>{{ !$trial && auth()->check() ? 'Lobi' : 'Beranda' }}</span>
        </a>
        @if($trial)
            <a class="pixel-btn mint" href="{{ route('register') }}">Daftar</a>
            <div class="tutorial-tip" role="status">
                <strong x-text="`Langkah ${Math.min(trialStep, 4)}/4`"></strong>
                <span x-show="trialStep === 1">Ambil Botol Plastik dan Kain Perca.</span>
                <span x-show="trialStep === 2">Pilih Gunting Serbaguna.</span>
                <span x-show="trialStep === 3">Tekan Rakit Produk.</span>
                <span x-show="trialStep === 4">Sajikan pot gantung ke Budi!</span>
                <span x-show="completed">Pesanan selesai!</span>
            </div>
        @else
            <div class="stage-label">
                <span x-text="`Stage ${stageNumber}`"></span>
                <span title="Pesanan selesai" x-text="`✓ ${stageOrdersCompleted}`"></span>
            </div>
            <div class="game-timer" data-testid="stage-countdown-timer">
                <i class="sprite" data-icon="⏳"></i>
                <div class="timer-track">
                    <div :class="{'low-time': stageTimeRemaining <= 30}" :style="`width: ${stageTimePercent}%`"></div>
                </div>
                <time x-text="formattedStageTime"></time>
            </div>
        @endif
        <div class="balance">
            <i class="sprite" data-icon="🪙" aria-label="Koin"></i><span x-text="{{ $trial ? 'coins' : 'playerCoins' }}"></span>
            <i class="sprite" data-icon="🌱" aria-label="Eco"></i><span x-text="{{ $trial ? 'ecoPoints' : 'playerEcoPoints' }}"></span>
        </div>
        @unless($trial)
            <a class="pixel-btn" href="{{ route('inventory.warehouse') }}" aria-label="Gudang">
                <i class="sprite" data-icon="📦"></i><span>Gudang</span>
            </a>
        @endunless
        <button type="button" class="pixel-btn honey" aria-label="Upgrade"
                @click="{{ $trial ? "guideTab = 'upgrades'; \$refs.guide.showModal()" : "openHub('upgrades')" }}">
            <i class="sprite" data-icon="⬆️"></i><span>Upgrade</span>
        </button>
        <button type="button" class="pixel-btn" aria-label="Buku Resep"
                @click="{{ $trial ? "guideTab = 'recipes'; \$refs.guide.showModal()" : "openHub('recipes')" }}">
            <svg aria-hidden="true"><use href="#book"/></svg><span>Resep</span>
        </button>
    </header>
    @if($trial)
        <button type="button" class="order demo-order" @click="serveCustomer()" :disabled="!servingPlate">
            <span class="visitor"><span x-text="customer.name"></span></span>
            <span class="order-paper" :class="{suggested: servingPlate}">
                <span class="patience"><span style="height:100%"></span></span>
                <span class="request">
                    <span class="rewards">Pesanan Budi <i class="sprite" data-icon="🪙"></i>+60 <i class="sprite" data-icon="🌱"></i>+35</span>
                    <span class="product"><i class="sprite" data-icon="🪴"></i><span x-text="customer.recipe_name"></span></span>
                    <span class="formula">
                        <i class="sprite" data-icon="🧴"></i>Botol Plastik +
                        <i class="sprite" data-icon="🧵"></i>Kain Perca
                        <i class="sprite" data-icon="✂️" title="Gunting"></i>
                    </span>
                </span>
            </span>
        </button>
    @else
        <div class="events">
            <template x-if="activeBuff">
                <button class="pixel-btn mint" @click="openHub('campaign')" x-text="activeBuff.title"></button>
            </template>
            <template x-if="activeEcoTrend">
                <button class="pixel-btn mint" @click="showEcoTrendModal = true" data-testid="eco-trend-hud-pill"
                        :title="activeEcoTrend.title" x-text="`${formatTrendMultiplier(activeEcoTrend.multiplier)}x ${activeEcoTrend.target_material_category}`"></button>
            </template>
            <template x-if="specialCustomer">
                <button class="pixel-btn honey" @click="openQuizModal()" data-testid="special-customer-card"
                        :title="specialCustomer.dialog">Ikut Kuis!</button>
            </template>
        </div>
        <div class="queue" role="group" aria-label="Antrian Pelanggan Studio">
            <template x-for="(customer, slotIdx) in customerSlots" :key="slotIdx">
                <div class="queue-place">
                    <template x-if="slotFeedback[slotIdx]">
                        <span class="feedback" x-text="slotFeedback[slotIdx].text"></span>
                    </template>
                    <template x-if="customer">
                        <button type="button" class="order" :disabled="matchingPlateIndex(customer) === -1"
                                @click="serveToCustomer(matchingPlateIndex(customer), customer)">
                            <span class="visitor" :data-avatar="customer.customer_avatar"><span x-text="customer.customer_name"></span></span>
                            <span class="order-paper" :class="{suggested: matchingPlateIndex(customer) !== -1}">
                                <span class="patience" data-testid="patience-bar-vertical" role="progressbar" aria-label="Kesabaran"
                                      :aria-valuenow="patiencePercent(customer)" :title="`${Math.round(patiencePercent(customer))}%`">
                                    <span data-testid="patience-bar-fill" :class="{'low-time': patiencePercent(customer) <= 25, 'bg-green-500': patiencePercent(customer) > 50}"
                                          :style="`height: ${patiencePercent(customer)}%`"></span>
                                </span>
                                <span class="request">
                                    <span class="product"><i class="sprite" :data-icon="customer.recipe_icon"></i><span x-text="customer.recipe_name"></span></span>
                                    <span class="formula">
                                        <template x-for="ing in (customer.ingredients || recipeForCustomer(customer)?.ingredients || [])" :key="ing.id">
                                            <span :title="ing.name" :aria-label="ing.name">
                                                <i class="sprite" :data-icon="ing.icon"></i>
                                                <span x-show="(ing.quantity || ing.pivot?.quantity) > 1" x-text="`×${ing.quantity || ing.pivot?.quantity}`"></span>
                                            </span>
                                        </template>
                                        <template x-if="customer.tool || recipeForCustomer(customer)?.tool">
                                            <i class="sprite" :data-icon="(customer.tool || recipeForCustomer(customer).tool).icon"
                                               :title="(customer.tool || recipeForCustomer(customer).tool).name"></i>
                                        </template>
                                    </span>
                                    <span class="rewards">
                                        <i class="sprite" data-icon="🪙"></i>
                                        <span x-text="Math.round((customer.coin_reward || recipeForCustomer(customer)?.coin_reward || 50) * (isOrderEcoTrend(customer) ? activeEcoTrend.multiplier : 1))"></span>
                                        <template x-if="isOrderEcoTrend(customer)">
                                            <span data-testid="eco-trend-order-badge" x-text="`${activeEcoTrend.multiplier}x Eco`"></span>
                                        </template>
                                        <span x-show="matchingPlateIndex(customer) !== -1">Sajikan!</span>
                                        <span x-show="matchingPlateIndex(customer) === -1 && patiencePercent(customer) > 70">Bonus</span>
                                    </span>
                                </span>
                            </span>
                        </button>
                    </template>
                    <template x-if="!customer">
                        <span class="waiting" x-text="`Menunggu · ${nextSpawnCountdown} dtk`"></span>
                    </template>
                </div>
            </template>
        </div>
    @endif
</section>
@include('game.partials.counter')
