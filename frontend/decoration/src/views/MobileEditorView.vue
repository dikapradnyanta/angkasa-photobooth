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
            <CopyField
              v-if="paymentQrUrls.length"
              :value="paymentQrUrls[0].url"
            />
            <CopyField
              v-if="isSimulatedQris"
              :value="paymentQrPayload"
              class="mt-2"
            />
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
import { useRoute, useRouter } from 'vue-router'
import { TEXT_PRESETS } from '@/composables/textPresets'
import { formatRupiah } from '@/composables/usePhotobooth'
import { useMobileEditor } from '@/composables/useMobileEditor'
import Print4RCanvas from '@/components/Print4RCanvas.vue'
import InvalidSessionState from '@/components/InvalidSessionState.vue'
import SessionExpiryTimer from '@/components/SessionExpiryTimer.vue'
import CopyField from '@shared/components/CopyField.vue'

const route = useRoute()
const router = useRouter()

const {
  hasValidSession,
  sessionId,
  sessionPackage,
  frameGeometry,
  frameOptions,
  selectedFrameId,
  frameLayout,
  sessionExpiresAt,
  handleStartDemo,
  handleSessionResolved,
  handleSessionExpired,
  screen,
  showCropGuide,
  activeTab,
  editorTabs,
  photos,
  decorElements,
  activeStickerCatId,
  allStickerCategories,
  currentCategoryObj,
  placedStickersList,
  selectedTextToPlace,
  selectedElementId,
  stickerDrag,
  clearPendingDecoration,
  handleCanvasClick,
  handleUpdateElement,
  startStickerDrag,
  moveStickerDrag,
  finishStickerDrag,
  removeDecorElement,
  clearAllStickers,
  stripText,
  customTextInput,
  selectedTextPresetId,
  addCapCutText,
  selectedFrame,
  filters,
  selectedFilter,
  selectFrame,
  sendToKiosk,
  paymentData,
  paymentQrUrl,
  paymentQrPayload,
  paymentQrUrls,
  isSimulatedQris,
  paymentError,
  isPaid,
  isLocked,
  isLocking,
  finishDecoration
} = useMobileEditor(route, router)
</script>



<style scoped src="../styles/mobile-editor.css"></style>
