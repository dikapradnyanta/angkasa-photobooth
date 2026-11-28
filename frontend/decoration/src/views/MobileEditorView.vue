<template>
  <div class="mobile-wrapper">
    <!-- State 0: Invalid / Missing Session (Halaman Khusus jika belum ada token / kode sesi) -->
    <InvalidSessionState
      v-if="!hasValidSession"
      @start-demo="handleStartDemo"
      @session-resolved="handleSessionResolved"
    />

    <div v-else class="mobile-shell">
      <!-- Ambient light blobs -->
      <div class="blob blob-1"></div>
      <div class="blob blob-2"></div>

      <!-- Header Timer Sesi Kadaluarsa (Sinkron Backend expires_at) -->
      <SessionExpiryTimer
        :session-id="sessionId"
        :expires-at="sessionExpiresAt"
        @session-expired="handleSessionExpired"
      />

      <!-- ================= SCREEN 1: WELCOME ================= -->
      <div v-if="screen === 'welcome'" class="screen-center px-6 text-center">
        <div class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-surface-container-low border border-surface-container-high/70 text-[11px] font-semibold text-secondary mb-5 shadow-xs">
          <span class="material-symbols-outlined text-[14px]">auto_awesome</span>
          <span>Studio Bilik Terhubung</span>
        </div>

        <h1 class="text-3xl font-light text-primary mb-2 tracking-tight leading-tight">
          Angkasa<br/><span class="font-bold text-secondary">Photobooth</span>
        </h1>
        <p class="text-xs text-on-surface-variant mb-6 leading-relaxed">
          Kreasikan fotomu dengan stiker kartun lucu & gaya cetak 4R simetris
        </p>

        <!-- Session Card -->
        <div class="w-full p-5 rounded-3xl bg-surface-container-lowest border border-surface-container-high/70 shadow-soft-sm text-left mb-6 space-y-3">
          <div class="flex items-center justify-between border-b border-surface-container-high/50 pb-2.5">
            <div class="flex items-center gap-2">
              <span class="w-2.5 h-2.5 rounded-full bg-success"></span>
              <span class="text-[11px] font-bold text-success">Sesi Aktif</span>
            </div>
            <span class="text-[11px] font-bold text-primary">{{ sessionId }}</span>
          </div>
          <div class="space-y-2 text-xs">
            <div class="flex justify-between items-center">
              <span class="text-on-surface-variant">Paket</span>
              <span class="font-bold text-primary">{{ sessionPackage }}</span>
            </div>
            <div class="flex justify-between items-center">
              <span class="text-on-surface-variant">Layout Cetak</span>
              <span class="font-bold text-secondary">4R (2 Strip Potong 2)</span>
            </div>
            <div class="flex justify-between items-center">
              <span class="text-on-surface-variant">Foto Pose</span>
              <span class="font-bold text-primary">{{ photos.length }} Foto</span>
            </div>
          </div>
        </div>

        <button @click="screen = 'editor'" :disabled="isLocked" class="btn-primary w-full mb-3">
          <span class="material-symbols-outlined text-[20px]">brush</span>
          <span>{{ isLocked ? 'Dekorasi Terkunci' : 'Mulai Menghias 4R' }}</span>
        </button>
        <p class="text-[11px] text-on-surface-variant">Hasil dekorasi otomatis tersinkron ke mesin cetak booth</p>
      </div>

      <!-- ================= SCREEN 2: EDITOR / HIAS ================= -->
      <div v-else-if="screen === 'editor'" class="flex flex-col h-full min-h-0 flex-1">
        <div v-if="isLocked" class="mx-4 mt-2 rounded-2xl bg-warning-container border border-warning-container px-3 py-2 text-[11px] font-semibold text-on-warning-container">
          Dekorasi dikunci. Minta admin booth untuk membuka kembali.
        </div>

        <!-- Editor Top Subheader -->
        <div class="px-4 pt-3 pb-2 flex items-center justify-between flex-shrink-0 bg-surface/95">
          <div class="flex items-center gap-2">
            <div class="w-8 h-8 rounded-xl flex items-center justify-center bg-primary-container text-on-primary shadow-xs">
              <span class="material-symbols-outlined text-[16px]">photo_prints</span>
            </div>
            <div>
              <h2 class="text-xs font-bold text-primary block leading-none">Layout Cetak 4R</h2>
              <span class="text-[11px] text-on-surface-variant">2 Strip Simetris</span>
            </div>
          </div>

          <!-- Guide toggle button -->
          <button
            @click="showCropGuide = !showCropGuide"
            class="px-2.5 py-1 rounded-full text-[11px] font-bold border transition-colors flex items-center gap-1"
            :class="showCropGuide ? 'bg-secondary-fixed text-primary border-secondary/30' : 'bg-surface-container text-on-surface-variant border-surface-container-high'"
          >
            <span class="material-symbols-outlined text-[14px]" aria-hidden="true">content_cut</span>
            <span>Garis Potong</span>
          </button>
        </div>

        <!-- Tab Bar (Hanya 4 Tab Terstruktur: Stiker, Teks CapCut, Frame, Filter) -->
        <div class="flex border-b border-surface-container-high/70 bg-surface-container-lowest/90 px-2 py-1 flex-shrink-0">
          <button
            v-for="tab in editorTabs"
            :key="tab.key"
            @click="activeTab = tab.key"
            class="flex-1 py-2 rounded-2xl flex flex-col items-center gap-0.5 transition-colors"
            :class="activeTab === tab.key ? 'bg-secondary-fixed text-primary font-bold shadow-xs' : 'text-on-surface-variant hover:text-primary'"
          >
            <span class="material-symbols-outlined text-[16px]">{{ tab.icon }}</span>
            <span class="text-[11px] font-bold">{{ tab.label }}</span>
          </button>
        </div>

        <!-- Main Editor Body -->
        <div class="flex-1 overflow-hidden flex flex-col min-h-0">
          <div class="flex-1 overflow-y-auto p-3">

            <!-- Banner Notifikasi Saat Mode Tempel Teks Aktif -->
            <div v-if="selectedTextToPlace" class="mb-2 bg-secondary text-on-primary text-[11px] font-bold px-3 py-2 rounded-xl flex items-center justify-between shadow-xs animate-fade">
              <div class="flex items-center gap-2">
                <span class="material-symbols-outlined text-[16px]">title</span>
                <span>Ketuk area kanvas di bawah untuk menempel teks!</span>
              </div>
              <button @click="clearPendingDecoration" class="relative underline text-[11px] opacity-80 hover:opacity-100">
                Batal
                <span class="absolute -inset-x-3 -inset-y-4" aria-hidden="true"></span>
              </button>
            </div>

            <!-- Ghost stiker saat ditarik dari panel -->
            <div
              v-if="stickerDrag?.moved"
              class="fixed z-[9999] w-12 h-12 pointer-events-none rounded-xl bg-surface-container-lowest/80 border border-secondary shadow-soft-md flex items-center justify-center"
              :style="{ left: stickerDrag.x + 'px', top: stickerDrag.y + 'px', transform: 'translate(-50%, -50%)' }"
            >
              <img :src="stickerDrag.sticker.src" class="w-full h-full object-contain p-1" />
            </div>

            <div v-if="frameOptions.length > 1" class="mb-2 flex gap-2 overflow-x-auto pb-1">
              <button
                v-for="option in frameOptions"
                :key="option.asset_id"
                type="button"
                @click="selectFrame(option)"
                class="flex shrink-0 items-center gap-2 rounded-2xl border px-3 py-2 text-left transition-colors"
                :class="selectedFrameId === option.asset_id ? 'border-secondary bg-secondary-fixed/20' : 'border-surface-container-high'"
              >
                <img :src="option.url" :alt="option.name" class="h-9 w-7 rounded-lg object-cover" />
                <span class="text-[11px] font-bold text-primary">{{ option.name }}</span>
              </button>
            </div>

            <!-- Single Source of Truth 4R Canvas: mengikuti layout frame aktif -->
            <div class="w-full overflow-x-auto">
              <Print4RCanvas
                :photos="photos"
                :frame-color="selectedFrame"
                :filter-css="selectedFilter"
                :decor-elements="decorElements"
                :strip-text="stripText"
                :layout="frameLayout"
                :frame-geometry="frameGeometry"
                :display-width="310"
                :show-crop-guide="showCropGuide"
                :is-interactive="true"
                :is-place-mode="Boolean(selectedTextToPlace)"
                :selected-element-id="selectedElementId"
                @canvas-click="handleCanvasClick"
                @select-element="selectedElementId = $event"
                @update-element="handleUpdateElement"
                @remove-sticker="removeDecorElement"
              />
            </div>

            <p class="text-[11px] text-on-surface-variant text-center my-2">
              Tarik stiker ke kanvas (atau ketuk untuk menempatkan di tengah). Pilih stiker untuk memindah, mengubah ukuran, memutar, atau menghapus.
            </p>

            <!-- ====== TAB 1: STIKER (MAKSIMAL 3 KATEGORI CUSTOM NON-EMOJI) ====== -->
            <div v-if="activeTab === 'stiker'" class="space-y-3">
              <!-- 3 Kategori Utama Stiker Card -->
              <div class="grid grid-cols-3 gap-1.5">
                <button
                  v-for="cat in allStickerCategories"
                  :key="cat.id"
                  @click="activeStickerCatId = cat.id"
                  class="py-2.5 px-2 rounded-2xl border text-center transition-colors flex flex-col items-center gap-1"
                  :class="activeStickerCatId === cat.id ? 'bg-primary-container text-on-primary border-primary-container shadow-soft-sm' : 'bg-surface-container-lowest border-surface-container-high/80 text-on-surface-variant hover:border-secondary'"
                >
                  <span class="material-symbols-outlined text-[18px]">{{ cat.icon }}</span>
                  <span class="text-[11px] font-bold leading-tight line-clamp-1">{{ cat.name }}</span>
                </button>
              </div>

              <!-- Grid Stiker Custom SVG -->
              <div class="p-3 rounded-2xl bg-surface-container-lowest border border-surface-container-high/70 shadow-soft-xs">
                <div class="flex items-center justify-between mb-2">
                  <span class="text-[11px] font-bold text-primary">{{ currentCategoryObj?.name }}</span>
                  <span class="text-[11px] text-on-surface-variant">Tarik ke kanvas atau ketuk</span>
                </div>

                <div class="grid grid-cols-4 gap-2 max-h-48 overflow-y-auto p-1">
                  <button
                    v-for="stk in currentCategoryObj?.stickers"
                    :key="stk.id"
                    type="button"
                    :title="stk.name"
                    class="aspect-square rounded-xl p-2 bg-surface-container-low hover:bg-secondary-fixed/50 border border-surface-container-high transition-colors active:scale-95 flex items-center justify-center relative group touch-none"
                    @pointerdown="startStickerDrag(stk, $event)"
                    @pointermove.prevent="moveStickerDrag($event)"
                    @pointerup="finishStickerDrag($event)"
                    @pointercancel="stickerDrag = null"
                  >
                    <img
                      :src="stk.src"
                      :alt="stk.name"
                      width="64"
                      height="64"
                      loading="lazy"
                      decoding="async"
                      class="w-full h-full object-contain pointer-events-none drop-shadow-xs"
                    />
                  </button>
                </div>
                <p v-if="!currentCategoryObj?.stickers?.length" class="text-[11px] text-center text-on-surface-variant py-4">
                  Belum ada stiker dari dashboard untuk akun ini.
                </p>
              </div>

              <!-- Placed Stickers List / Quick Management -->
              <div v-if="placedStickersList.length > 0" class="glass-card p-3">
                <div class="flex justify-between items-center mb-2">
                  <span class="text-[11px] font-bold text-on-surface-variant">
                    Stiker Terpasang ({{ placedStickersList.length }})
                  </span>
                  <button @click="clearAllStickers" class="relative text-[11px] text-error font-bold hover:underline">
                    Hapus Semua
                    <span class="absolute -inset-x-3 -inset-y-4" aria-hidden="true"></span>
                  </button>
                </div>
                <div class="flex flex-wrap gap-2">
                  <div
                    v-for="stk in placedStickersList"
                    :key="stk.id"
                    class="flex items-center gap-1.5 px-2 py-1 rounded-xl bg-surface-container border border-surface-container-high"
                  >
                    <img :src="stk.src" alt="" width="20" height="20" class="w-5 h-5 object-contain" />
                    <button
                      @click="removeDecorElement(stk.id)"
                      aria-label="Hapus stiker"
                      class="relative text-error font-bold text-xs ml-1 hover:scale-110"
                    >
                      <span class="material-symbols-outlined text-[16px]" aria-hidden="true">close</span>
                      <span class="absolute -inset-4" aria-hidden="true"></span>
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <!-- ====== TAB 2: TEKS (PRESET GAYA CAPCUT) ====== -->
            <div v-if="activeTab === 'teks'" class="space-y-3">
              <!-- Caption Bawah Strip 4R -->
              <div class="glass-card p-3.5 space-y-2">
                <h3 class="text-xs font-bold text-primary flex items-center gap-1.5">
                  <span class="material-symbols-outlined text-[16px] text-secondary">label</span>
                  <label for="strip-text">Teks Footer Strip</label>
                </h3>
                <input
                  id="strip-text"
                  v-model="stripText"
                  type="text"
                  maxlength="26"
                  placeholder="cth: ANGKASA Y2K MEMORIES"
                  class="input-field"
                />
              </div>

              <!-- Teks di Atas Foto dengan CapCut Presets -->
              <div class="glass-card p-3.5 space-y-3">
                <div class="flex items-center justify-between">
                  <h3 class="text-xs font-bold text-primary flex items-center gap-1.5">
                    <span class="material-symbols-outlined text-[16px] text-secondary">title</span>
                    <span>Teks di Atas Foto</span>
                  </h3>
                  <span class="text-[11px] text-on-surface-variant font-medium">Gaya CapCut</span>
                </div>

                <div class="flex gap-2">
                  <input
                    v-model="customTextInput"
                    type="text"
                    maxlength="20"
                    placeholder="Tulis kata mutiara/caption..."
                    class="input-field flex-1"
                  />
                  <button
                    @click="addCapCutText"
                    :disabled="!customTextInput.trim()"
                    class="px-4 py-2 rounded-xl bg-primary-container text-on-primary text-xs font-bold disabled:opacity-40"
                  >
                    Tempel
                  </button>
                </div>

                <!-- CapCut Style Presets Button Selection -->
                <div>
                  <span class="text-[11px] font-bold text-on-surface-variant block mb-1.5">
                    Pilih Gaya Teks:
                  </span>
                  <div class="grid grid-cols-2 gap-2">
                    <button
                      v-for="preset in TEXT_PRESETS"
                      :key="preset.id"
                      @click="selectedTextPresetId = preset.id"
                      class="p-2.5 rounded-xl border text-center transition-colors flex flex-col items-center justify-center gap-1"
                      :class="selectedTextPresetId === preset.id ? 'border-secondary bg-secondary-fixed/50 ring-2 ring-secondary' : 'border-surface-container-high bg-surface-container-low hover:border-secondary'"
                    >
                      <span class="text-xs" :style="preset.style">{{ preset.name }}</span>
                      <span class="text-[11px] text-on-surface-variant font-bold">{{ preset.label }}</span>
                    </button>
                  </div>
                </div>

              </div>
            </div>

            <!-- ====== TAB 3: FILTER ====== -->
            <div v-if="activeTab === 'filter'" class="space-y-3">
              <p class="text-[11px] text-on-surface-variant text-center">Sentuh filter untuk pratinjau langsung ke seluruh pose</p>
              <div class="grid grid-cols-3 gap-2.5">
                <button
                  v-for="f in filters"
                  :key="f.name"
                  @click="selectedFilter = f.value"
                  class="flex flex-col items-center gap-1 group"
                >
                  <div
                    class="w-full aspect-video rounded-xl overflow-hidden border-2 transition-colors"
                    :class="selectedFilter === f.value ? 'border-secondary scale-105 ring-2 ring-secondary/40' : 'border-surface-container-high'"
                  >
                    <img
                      :src="photos[0]"
                      alt=""
                      width="640"
                      height="480"
                      loading="lazy"
                      decoding="async"
                      class="w-full h-full object-cover"
                      :style="{ filter: f.value }"
                    />
                  </div>
                  <span class="text-[11px] font-semibold text-on-surface-variant">{{ f.name }}</span>
                </button>
              </div>
            </div>

          </div>

          <!-- Bottom Sticky Action Bar -->
          <div class="flex-shrink-0 px-4 py-3 border-t border-surface-container-high/70 bg-surface-container-lowest/95 backdrop-blur-sm">
            <button @click="screen = 'preview'" :disabled="isLocked" class="btn-primary w-full">
              <span class="material-symbols-outlined text-[18px]">visibility</span>
              <span>Pratinjau Hasil Cetak 4R</span>
            </button>
          </div>
        </div>
      </div>

      <!-- ================= SCREEN 3: PREVIEW & SELESAI ================= -->
      <div v-else-if="screen === 'preview'" class="flex flex-col h-full overflow-y-auto p-4 space-y-4">
        <div class="flex items-center gap-3">
          <button @click="screen = 'editor'" class="btn-back">
            <span class="material-symbols-outlined text-[18px]">arrow_back</span>
            <span>Edit Lagi</span>
          </button>
          <div>
            <h2 class="text-sm font-bold text-primary">Pratinjau Cetak 4R</h2>
            <p class="text-[11px] text-on-surface-variant">Siap dicetak simetris pada 1 lembar 4R</p>
          </div>
        </div>

        <!-- Canvas 4R Full Ready -->
        <div class="w-full overflow-x-auto">
          <Print4RCanvas
            :photos="photos"
            :frame-color="selectedFrame"
            :filter-css="selectedFilter"
            :decor-elements="decorElements"
            :strip-text="stripText"
            :layout="frameLayout"
            :frame-geometry="frameGeometry"
            :display-width="320"
            :show-crop-guide="true"
          />
        </div>

        <div class="glass-card p-4 space-y-2 text-xs">
          <div class="flex justify-between">
            <span class="text-on-surface-variant">ID Sesi</span>
            <span class="font-bold text-primary">{{ sessionId }}</span>
          </div>
          <div class="flex justify-between">
            <span class="text-on-surface-variant">Total Ornamen/Stiker</span>
            <span class="font-bold text-secondary">{{ placedStickersList.length }} Aset</span>
          </div>
          <div class="flex justify-between">
            <span class="text-on-surface-variant">Ukuran Kertas Fisik</span>
            <span class="font-bold text-primary">DNP DS-RX1 (4x6" / 4R)</span>
          </div>
        </div>

        <button @click="sendToKiosk" :disabled="isLocked" class="btn-primary w-full">
          <span class="material-symbols-outlined text-[18px]">qr_code_2</span>
          <span>Lanjut ke Pembayaran QRIS</span>
        </button>
      </div>

      <!-- ================= SCREEN 4: PEMBAYARAN QRIS ================= -->
      <div v-else-if="screen === 'payment'" class="flex flex-col h-full overflow-y-auto p-4 space-y-4">
        <div class="flex items-center gap-3">
          <button @click="screen = 'preview'" class="btn-back">
            <span class="material-symbols-outlined text-[18px]">arrow_back</span>
            <span>Edit Lagi</span>
          </button>
          <div>
            <h2 class="text-sm font-bold text-primary">Pembayaran QRIS</h2>
            <p class="text-[11px] text-on-surface-variant">Pindai QR untuk membayar cetakan fotomu</p>
          </div>
        </div>

        <div class="glass-card p-5 flex flex-col items-center space-y-3 text-center">
          <div class="p-4 bg-surface-container-lowest rounded-2xl border border-surface-container-high">
            <img v-if="paymentQrUrl" :src="paymentQrUrl" alt="QRIS Angkasa" class="w-56 h-56" />
            <span v-else class="text-xs text-on-surface-variant block w-56 h-56">Menyiapkan tagihan…</span>
          </div>
          <div v-if="paymentQrUrls.length || isSimulatedQris" class="w-full text-left">
            <span class="block text-[11px] font-bold" :class="isSimulatedQris ? 'text-on-warning-container' : 'text-on-surface-variant'">
              {{ isSimulatedQris ? 'Payload QRIS simulasi (lokal)' : 'URL QR Midtrans' }}
            </span>
            <template v-if="paymentQrUrls.length">
              <div v-for="item in paymentQrUrls" :key="item.name" class="mt-1">
                <span class="block text-[10px] font-bold text-secondary">{{ item.name }}</span>
                <code class="block break-all rounded-lg bg-surface-container px-2 py-1 text-[11px] text-primary">{{ item.url }}</code>
              </div>
            </template>
            <code v-else class="block break-all rounded-lg bg-surface-container px-2 py-1 text-[11px] text-primary">{{ paymentQrPayload }}</code>
            <button @click="copyQrisPayload" class="relative mt-1 rounded-lg bg-secondary px-2 py-1 text-[11px] font-bold text-on-primary">
              {{ isSimulatedQris ? 'Salin Kode QRIS' : 'Salin URL QR' }}
              <span class="absolute -inset-x-1 -inset-y-2" aria-hidden="true"></span>
            </button>
          </div>
          <div class="text-lg font-bold text-primary">
            {{ paymentData?.formatted_amount || formatRupiah(paymentData?.amount_idr || 0) }}
          </div>
          <span
            class="px-3 py-1 rounded-full text-[11px] font-bold"
            :class="isPaid ? 'bg-success-container text-on-success-container' : 'bg-surface-container text-on-surface-variant'"
          >
            {{ isPaid ? 'Lunas' : 'Menunggu pembayaran' }}
          </span>
          <p v-if="paymentError" class="text-[11px] font-semibold text-on-error-container">{{ paymentError }}</p>
        </div>

        <button v-if="isPaid" @click="screen = 'success'" class="btn-primary w-full">
          <span>Selesai</span>
        </button>
      </div>

      <!-- ================= SCREEN 5: SUCCESS ================= -->
      <div v-else-if="screen === 'success'" class="screen-center px-6 text-center">
        <div class="w-16 h-16 rounded-full bg-success-container border border-success flex items-center justify-center mx-auto mb-4 text-success shadow-soft-sm">
          <span class="material-symbols-outlined text-[32px]">check_circle</span>
        </div>
        <h2 class="text-2xl font-bold text-primary mb-1">Dekorasi Tersinkron!</h2>
        <p class="text-xs text-on-surface-variant max-w-xs mb-6">
          File cetak 4R dengan 2 strip identik sedang diproses oleh bilik foto. Silakan ambil hasil cetakan di baki printer.
        </p>
        <p v-if="isLocked" class="text-[11px] font-bold text-on-warning-container mb-4">
          Dekorasi dikunci. Minta admin booth untuk membuka kembali.
        </p>
        <p v-if="paymentError" class="text-[11px] font-semibold text-on-error-container mb-4">{{ paymentError }}</p>

        <button @click="finishDecoration" :disabled="isLocked || isLocking" class="btn-secondary w-full">
          <span>{{ isLocking ? 'Mengunci...' : isLocked ? 'Dekorasi Terkunci' : 'Selesai' }}</span>
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { useRoute } from 'vue-router'
import { STICKER_CATEGORIES } from '@/composables/stickerAssets'
import { TEXT_PRESETS } from '@/composables/textPresets'
import { migrateDecorationElements } from '@/composables/useFrameSlots'
import { formatRupiah, showToast } from '@/composables/usePhotobooth'
import { qrDataUrl, simulatedQrisPayload } from '@shared/composables/qrImage'
import clientApi from '@/api/clientApi'
import Print4RCanvas from '@/components/Print4RCanvas.vue'
import InvalidSessionState from '@/components/InvalidSessionState.vue'
import SessionExpiryTimer from '@/components/SessionExpiryTimer.vue'

const route = useRoute()

// 1. Session verification & Token handling
const rawSessionQuery = computed(() => route.query.session || '')
const shareToken = computed(() => route.query.share_token || rawSessionQuery.value || route.query.token || '')
const hasValidSession = ref(Boolean(shareToken.value || route.query.token))
const sessionId = ref(route.query.session || 'ANGKASA-SESSION')
const sessionPackage = computed(() => route.query.package || 'Single Wide Polaroid Frame')
const frameGeometry = ref(null)
const frameOptions = ref([])
const selectedFrameId = ref('')
const exclusiveStickers = ref([])
const frameLayout = computed(() => {
  const geometryLayout = frameGeometry.value?.canvas?.layout || frameGeometry.value?.layout
  if (geometryLayout === 'full_4r' || geometryLayout === 'sheet') return 'sheet'
  if (geometryLayout === 'strip_2x6' || geometryLayout === 'single') return 'single'
  return route.query.frameLayout === 'sheet' ? 'sheet' : 'single'
})
const sessionExpiresAt = ref(null)

function handleStartDemo(demoCode) {
  sessionId.value = demoCode
  hasValidSession.value = true
}

function handleSessionResolved(resolvedCode) {
  sessionId.value = resolvedCode
  hasValidSession.value = true
}

function handleSessionExpired() {
  alert('Waktu sesi dekorasi Anda telah berakhir! Hubungi operator bilik foto.')
}

// 2. Navigation screens
const screen = ref('welcome') // welcome, editor, preview, payment, success
const showCropGuide = ref(true)

const paymentData = ref(null)
const paymentQrUrl = ref('')
const paymentQrPayload = computed(() => {
  const data = paymentData.value
  if (!data) return ''
  return data.qr_string || simulatedQrisPayload(data.order_id || data.invoice_ref, data.amount_idr)
})
const paymentQrUrls = computed(() => [
  { name: 'generate-qr-code', url: paymentData.value?.qr_url },
  { name: 'generate-qr-code-v2', url: paymentData.value?.qr_url_v2 }
].filter((item) => item.url))
const isSimulatedQris = computed(() => Boolean(paymentData.value && !paymentData.value.qr_url && !paymentData.value.qr_url_v2))
const paymentError = ref('')
const isPaid = ref(false)
const isLocked = ref(false)
const isLocking = ref(false)
const decorationSaved = ref(false)
const paymentPollingTimer = ref(null)
const PAYMENT_POLL_BASE_MS = 10000
const PAYMENT_POLL_MAX_MS = 30000
let paymentPollErrors = 0

// 3. Editor Tabs
const activeTab = ref('stiker')
const editorTabs = [
  { key: 'stiker', label: 'Stiker', icon: 'sentiment_very_satisfied' },
  { key: 'teks',   label: 'Teks',   icon: 'title' },
  { key: 'filter', label: 'Filter', icon: 'auto_fix_high' },
]

// 4. Photos (fetched from kiosk session API)
const photos = ref([])

// 5. Single Source of Truth Decoration State (Ternormalisasi % terhadap kanvas)
const decorElements = ref([])
const activeStickerCatId = ref('expressions')
const allStickerCategories = computed(() => [
  ...STICKER_CATEGORIES,
  {
    id: 'exclusive',
    name: 'Stiker Eksklusif',
    icon: 'auto_awesome',
    stickers: exclusiveStickers.value,
  },
])
const currentCategoryObj = computed(() =>
  allStickerCategories.value.find(c => c.id === activeStickerCatId.value) || allStickerCategories.value[0]
)

const placedStickersList = computed(() =>
  decorElements.value.filter(el => el.type === 'sticker')
)

const selectedTextToPlace = ref(null)
const selectedElementId = ref('')
const stickerDrag = ref(null)

function clearPendingDecoration() {
  selectedTextToPlace.value = null
}

const clampPercent = value => Math.max(5, Math.min(95, value))

function canvasPoint(event) {
  const rect = event.currentTarget.getBoundingClientRect()
  return {
    x: clampPercent(((event.clientX - rect.left) / rect.width) * 100),
    y: clampPercent(((event.clientY - rect.top) / rect.height) * 100)
  }
}

function addSticker(sticker, point) {
  const id = 'stk_' + Date.now() + Math.random().toString(36).substr(2, 4)
  decorElements.value.push({
    id,
    type: 'sticker',
    src: sticker.src,
    name: sticker.name,
    ...point,
    scale: 1,
    rotation: 0,
    zIndex: 50 + decorElements.value.length
  })
  selectedElementId.value = id
  clearPendingDecoration()
}

function handleCanvasClick({ event }) {
  if (!selectedTextToPlace.value) return

  decorElements.value.push({
    id: 'txt_' + Date.now(),
    type: 'text',
    content: selectedTextToPlace.value.content,
    ...canvasPoint(event),
    rotation: 0,
    fontSize: 13,
    style: { ...selectedTextToPlace.value.style },
    zIndex: 50 + decorElements.value.length
  })
  clearPendingDecoration()
}

function handleUpdateElement({ id, patch }) {
  const targetEl = decorElements.value.find(el => el.id === id)
  if (targetEl) Object.assign(targetEl, patch)
}

function startStickerDrag(sticker, event) {
  if (isLocked.value || event.button > 0) return
  stickerDrag.value = {
    sticker,
    x: event.clientX,
    y: event.clientY,
    startX: event.clientX,
    startY: event.clientY,
    moved: false
  }
  event.currentTarget?.setPointerCapture?.(event.pointerId)
  event.preventDefault()
}

function moveStickerDrag(event) {
  const drag = stickerDrag.value
  if (!drag) return
  drag.x = event.clientX
  drag.y = event.clientY
  if (Math.hypot(drag.x - drag.startX, drag.y - drag.startY) > 8) drag.moved = true
}

function finishStickerDrag(event) {
  const drag = stickerDrag.value
  if (!drag) return
  stickerDrag.value = null
  if (event?.currentTarget?.hasPointerCapture?.(event.pointerId)) {
    event.currentTarget.releasePointerCapture(event.pointerId)
  }

  let point = { x: 50, y: 50 }
  if (drag.moved) {
    const canvas = document.elementFromPoint(event.clientX, event.clientY)?.closest('[data-print-canvas]')
    if (!canvas) return
    const rect = canvas.getBoundingClientRect()
    point = {
      x: clampPercent(((event.clientX - rect.left) / rect.width) * 100),
      y: clampPercent(((event.clientY - rect.top) / rect.height) * 100)
    }
  }
  addSticker(drag.sticker, point)
}

function removeDecorElement(id) {
  const idx = decorElements.value.findIndex(el => el.id === id)
  if (idx !== -1) decorElements.value.splice(idx, 1)
  if (selectedElementId.value === id) selectedElementId.value = ''
}

function clearAllStickers() {
  decorElements.value = decorElements.value.filter(el => el.type !== 'sticker')
  selectedElementId.value = ''
}

// 6. Teks & CapCut Presets
const stripText = ref('')
const customTextInput = ref('')
const selectedTextPresetId = ref('bold_outline')

function addCapCutText() {
  if (!customTextInput.value.trim()) return
  const preset = TEXT_PRESETS.find(p => p.id === selectedTextPresetId.value) || TEXT_PRESETS[0]

  selectedTextToPlace.value = {
    content: customTextInput.value.trim(),
    style: { ...preset.style }
  }
  selectedElementId.value = ''
  customTextInput.value = ''
}

// 7. Filters (frame mengikuti preset aktif dari dashboard)
const selectedFrame = '#f9f9fb'

const filters = [
  { name: 'Normal', value: 'none' },
  { name: 'Vivid', value: 'saturate(1.8) contrast(1.1)' },
  { name: 'Vintage', value: 'sepia(0.5) contrast(1.1) brightness(0.95)' },
  { name: 'B&W', value: 'grayscale(1) contrast(1.2)' },
  { name: 'Dreamy', value: 'brightness(1.08) saturate(1.3) contrast(0.9)' },
  { name: 'Moody', value: 'brightness(0.85) contrast(1.3) saturate(0.8)' },
]
const selectedFilter = ref('none')

async function persistFrameChoice() {
  if (!shareToken.value || !selectedFrameId.value) return
  try {
    const current = await clientApi.getDecoration(shareToken.value)
    await clientApi.saveDecoration(shareToken.value, {
      ...(current?.data?.decoration_data || {}),
      frame_asset_id: selectedFrameId.value
    })
  } catch (e) {
    console.warn('Could not sync frame choice:', e)
  }
}

async function selectFrame(option) {
  selectedFrameId.value = option.asset_id
  frameGeometry.value = option
  await persistFrameChoice()
}

async function saveCurrentDecoration() {
  if (!shareToken.value) throw new Error('Sesi tidak ditemukan.')
  await clientApi.saveDecoration(shareToken.value, {
    decor_elements: decorElements.value,
    strip_text: stripText.value,
    filter: selectedFilter.value,
    frame_asset_id: selectedFrameId.value || undefined
  })
  decorationSaved.value = true
}

async function sendToKiosk() {
  if (isLocked.value) return
  try {
    await saveCurrentDecoration()
  } catch (e) {
    console.warn('Could not sync decoration:', e)
    showToast(e?.message || 'Gagal menyimpan dekorasi. Coba lagi.', 'error')
    return
  }
  screen.value = 'payment'
}

async function finishDecoration() {
  if (isLocked.value || isLocking.value) return
  isLocking.value = true
  paymentError.value = ''
  try {
    if (!decorationSaved.value) await saveCurrentDecoration()
    await clientApi.lockDecoration(shareToken.value)
    isLocked.value = true
    showToast('Dekorasi dikunci. Minta admin booth untuk membuka kembali.', 'success', 5000)
  } catch (e) {
    paymentError.value = e?.message || 'Gagal mengunci dekorasi. Coba lagi.'
    showToast(paymentError.value, 'error')
  } finally {
    isLocking.value = false
  }
}

function startPaymentPolling() {
  if (paymentPollingTimer.value) {
    clearInterval(paymentPollingTimer.value)
  }
  const delay = Math.min(PAYMENT_POLL_BASE_MS + paymentPollErrors * PAYMENT_POLL_BASE_MS, PAYMENT_POLL_MAX_MS)
  paymentPollingTimer.value = setInterval(pollPaymentStatus, delay)
}

async function pollPaymentStatus() {
  if (!shareToken.value || isPaid.value) return
  try {
    const response = await clientApi.paymentStatus(shareToken.value)
    paymentPollErrors = 0
    if (response?.data?.is_paid === true || response?.data?.status === 'PAID') {
      isPaid.value = true
      if (paymentPollingTimer.value) {
        clearInterval(paymentPollingTimer.value)
        paymentPollingTimer.value = null
      }
    } else if (paymentPollingTimer.value) {
      startPaymentPolling()
    }
  } catch (e) {
    console.warn('Gagal memeriksa status pembayaran:', e)
    paymentPollErrors += 1
    if (paymentPollingTimer.value) {
      startPaymentPolling()
    }
  }
}

watch([() => paymentData.value?.qr_url, paymentQrPayload], async ([url, payload]) => {
  paymentQrUrl.value = url || (payload ? await qrDataUrl(payload, 224) : '')
}, { immediate: true })

async function copyQrisPayload() {
  const text = paymentQrUrls.value.length
    ? paymentQrUrls.value.map((item) => item.url).join('\n')
    : paymentQrPayload.value
  if (!text) return
  try {
    await navigator.clipboard.writeText(text)
    showToast(isSimulatedQris.value ? 'Kode QRIS disalin.' : 'URL QR Midtrans disalin.', 'success')
  } catch (e) {
    showToast('Gagal menyalin QRIS.', 'error')
  }
}

watch(screen, async (value) => {
  if (paymentPollingTimer.value) {
    clearInterval(paymentPollingTimer.value)
    paymentPollingTimer.value = null
  }
  paymentPollErrors = 0
  if (value !== 'payment') return

  paymentError.value = ''
  if (!shareToken.value) {
    paymentError.value = 'Sesi tidak ditemukan.'
    return
  }

  if (!paymentData.value) {
    try {
      const response = await clientApi.charge(shareToken.value, 'QRIS')
      paymentData.value = response?.data || null
    } catch (e) {
      paymentError.value = e?.message || 'Gagal membuat tagihan QRIS.'
      showToast(paymentError.value, 'error')
    }
  }

  await pollPaymentStatus()
  if (!isPaid.value) {
    startPaymentPolling()
  }
})

// Anti zoom & mobile gesture prevention
let lastTouchEnd = 0
const handleTouchStart = (e) => {
  if (e.touches && e.touches.length > 1) e.preventDefault()
}
const handleTouchMove = (e) => {
  if (e.touches && e.touches.length > 1) e.preventDefault()
}
const handleTouchEnd = (e) => {
  const now = Date.now()
  if (now - lastTouchEnd <= 300) e.preventDefault()
  lastTouchEnd = now
}
const preventGesture = (e) => {
  e.preventDefault()
}

onMounted(async () => {
  window.addEventListener('touchstart', handleTouchStart, { passive: false })
  window.addEventListener('touchmove', handleTouchMove, { passive: false })
  window.addEventListener('touchend', handleTouchEnd, { passive: false })
  window.addEventListener('gesturestart', preventGesture, { passive: false })
  window.addEventListener('gesturechange', preventGesture, { passive: false })
  window.addEventListener('gestureend', preventGesture, { passive: false })

  let loadedClientPhotos = false

  if (shareToken.value) {
    try {
      const sessionRes = await clientApi.getSession(shareToken.value)
      const data = sessionRes?.data || {}
      const options = data.preset_snapshot?.frame_options || []
      if (options.length) {
        frameOptions.value = options
        selectedFrameId.value = data.preset_snapshot?.selected_frame_id || options[0].asset_id
        frameGeometry.value = options.find(option => option.asset_id === selectedFrameId.value) || options[0]
      } else if (data.preset_snapshot?.frame_geometry) {
        frameGeometry.value = data.preset_snapshot.frame_geometry
        selectedFrameId.value = frameGeometry.value.asset_id || ''
      }
      exclusiveStickers.value = (data.preset_snapshot?.stickers || []).map((sticker) => ({
        id: sticker.id,
        name: sticker.name,
        src: sticker.src,
      }))
      const clientPhotos = (data.photos || [])
        .map((photo) => typeof photo === 'string' ? photo : (photo.url || photo.thumbnail_url || ''))
        .filter(Boolean)
      if (clientPhotos.length) {
        photos.value = clientPhotos
        loadedClientPhotos = true
      }
      if (data.share_link_expires_at || data.expires_at) {
        sessionExpiresAt.value = data.share_link_expires_at || data.expires_at
      }
      if (data.decoration_locked) isLocked.value = true
    } catch (e) {
      console.warn('Could not fetch client session:', e)
    }

    try {
      const decorRes = await clientApi.getDecoration(shareToken.value)
      const decorationData = decorRes?.data?.decoration_data || {}
      const frameId = decorationData.frame_asset_id
      if (frameId && frameOptions.value.some(option => option.asset_id === frameId)) {
        selectedFrameId.value = frameId
        frameGeometry.value = frameOptions.value.find(option => option.asset_id === frameId)
      }
      const elements = decorationData.decor_elements || []
      decorElements.value = migrateDecorationElements(elements, photos.value.length, frameGeometry.value)
      stripText.value = decorationData.strip_text || ''
    } catch (e) {
      console.warn('Could not fetch decoration:', e)
    }
  }

  if (sessionId.value && !loadedClientPhotos) {
    try {
      const res = await fetch(`/api/session/${sessionId.value}`)
      if (res.ok) {
        const data = await res.json()
        if (data.photos && data.photos.length > 0) {
          photos.value = data.photos
        }
        if (data.expires_at) {
          sessionExpiresAt.value = data.expires_at
        }
      }
    } catch (e) {
      console.warn('Could not fetch session photos from API:', e)
    }
  }
})

onUnmounted(() => {
  if (paymentPollingTimer.value) clearInterval(paymentPollingTimer.value)
  window.removeEventListener('touchstart', handleTouchStart)
  window.removeEventListener('touchmove', handleTouchMove)
  window.removeEventListener('touchend', handleTouchEnd)
  window.removeEventListener('gesturestart', preventGesture)
  window.removeEventListener('gesturechange', preventGesture)
  window.removeEventListener('gestureend', preventGesture)
})
</script>

<style scoped>
* {
  -webkit-tap-highlight-color: transparent;
  box-sizing: border-box;
  touch-action: pan-x pan-y;
}

.mobile-wrapper {
  min-height: 100svh;
  min-height: 100vh;
  width: 100%;
  background: #f9f9fb;
  display: flex;
  justify-content: center;
  align-items: stretch;
  touch-action: pan-y;
  user-select: none;
  -webkit-user-select: none;
}

.mobile-shell {
  min-height: 100svh;
  min-height: 100vh;
  width: 100%;
  max-width: 480px;
  background: #f9f9fb;
  display: flex;
  flex-direction: column;
  position: relative;
  overflow-x: hidden;
  font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
  touch-action: pan-y;
}

.blob {
  position: absolute;
  border-radius: 50%;
  pointer-events: none;
  filter: blur(80px);
  z-index: 0;
}
.blob-1 {
  @apply bg-secondary-container/35;
  width: 280px; height: 280px;
  top: -80px; left: -80px;
}
.blob-2 {
  @apply bg-primary-fixed/45;
  width: 240px; height: 240px;
  bottom: 60px; right: -60px;
}

.screen-center {
  flex: 1;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  position: relative;
  z-index: 1;
}

.glass-card {
  @apply bg-white border border-black/[0.08];
  border-radius: 20px;
  width: 100%;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
}

.btn-primary {
  display: flex; align-items: center; justify-content: center; gap: 8px;
  padding: 13px 20px;
  border-radius: 9999px;
  @apply text-white bg-primary-container;
  font-weight: 700; font-size: 13px;
  border: none; cursor: pointer;
  transition: all 0.15s;
  box-shadow: 0 4px 15px rgba(42, 37, 69, 0.25);
}
.btn-primary:active { transform: scale(0.97); }
.btn-primary:disabled, .btn-secondary:disabled { opacity: 0.5; cursor: not-allowed; }

.btn-secondary {
  display: flex; align-items: center; justify-content: center; gap: 8px;
  padding: 12px 20px;
  border-radius: 9999px;
  @apply text-on-surface bg-secondary-fixed border border-black/[0.06];
  font-weight: 600; font-size: 13px;
  cursor: pointer; transition: all 0.15s;
}

.btn-back {
  display: flex; align-items: center; gap: 6px;
  padding: 6px 12px;
  border-radius: 9999px;
  @apply text-on-surface bg-surface-container border border-black/[0.06];
  font-size: 11px; font-weight: 600;
  cursor: pointer;
}

.input-field {
  @apply w-full bg-surface-container-low border border-surface-container-highest text-on-surface;
  @apply focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-secondary;
  padding: 10px 14px;
  border-radius: 14px;
  font-size: 12px;
  min-height: 44px;
  transition: border-color 0.2s;
}
.input-field:focus { @apply border-secondary; }
</style>
