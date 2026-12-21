<template>
  <div
    class="h-[100dvh] w-full flex flex-col font-body relative"
    :class="screen === 'editor'
      ? 'bg-paper text-ink overflow-hidden'
      : 'bg-paper-2 text-ink overflow-y-auto overflow-x-hidden'"
  >
    <div v-if="!hasValidSession" class="flex-1 min-h-0 overflow-y-auto flex justify-center">
      <InvalidSessionState
        title="Tautan tidak valid"
        detail="Silakan pindai ulang kode QR yang tertera pada layar booth untuk melanjutkan sesi."
        class="w-full max-w-md"
      />
    </div>

    <template v-else>
      <WelcomeScreen
        v-if="screen === 'welcome'"
        :session-id="sessionId"
        :session-package="sessionPackage"
        :expires-at="sessionExpiresAt"
        :is-locked="isLocked"
        :photos="photos"
        :frame-geometry="frameGeometry"
        :frame-color="selectedFrame"
        :filter-css="selectedFilter"
        :layout="frameLayout"
        :is-loading="isLoading"
        @start="screen = 'editor'"
        @session-expired="sessionExpired = true"
      />

      <!-- ================= EDITOR ================= -->
      <div v-else-if="screen === 'editor'" class="flex flex-col h-full min-h-0 flex-1">
        <div v-if="isLocked" class="mx-4 mt-2 rounded-2xl bg-warning-bg border border-warning/20 px-3 py-2 text-[11px] font-semibold text-warning">
          Dekorasi dikunci. Minta admin booth untuk membuka kunci jika perlu revisi.
        </div>
        <header class="shrink-0 px-4 pt-3 pb-2 bg-paper border-b border-rule z-10 flex justify-between items-center">
          <button @click="screen = 'welcome'" class="w-9 h-9 rounded-full flex items-center justify-center text-muted hover:bg-paper-2 transition-colors" aria-label="Kembali">
            <span class="material-symbols-outlined text-[20px]">arrow_back</span>
          </button>
          <div class="text-center">
            <p class="text-[10px] uppercase tracking-[0.24em] text-muted font-semibold">Studio Kreatif</p>
            <p class="text-[12px] font-bold text-ink tracking-tight">Dekorasi Foto</p>
          </div>
          <button @click="screen = 'preview'" :disabled="isLocked" class="rounded-full bg-accent text-white px-4 py-2 text-[12px] font-bold disabled:opacity-40" aria-label="Lanjut ke pratinjau">
            Lanjut
          </button>
        </header>

        <div class="flex-1 min-h-0 flex flex-col relative bg-paper-2">
          <div class="shrink-0 px-4 pt-2 pb-1 flex justify-between items-end">
            <div>
              <p class="text-[10px] text-muted font-semibold tracking-[0.2em] uppercase">Canvas 4R</p>
              <p class="text-[12px] text-ink">2 strip · potong di tengah</p>
            </div>
            <button @click="clearAllStickers" class="text-[10px] font-bold text-error tracking-widest uppercase hover:opacity-80 flex items-center gap-1">
              <span class="material-symbols-outlined text-[14px]">delete_sweep</span>
              Hapus
            </button>
          </div>

          <div class="flex-1 min-h-0 overflow-y-auto flex items-start justify-center px-2 pb-3 pt-1">
            <div class="flex flex-col items-center gap-2">
              <!-- Kendali zoom -->
              <div class="w-full max-w-[340px] flex items-center justify-center gap-2">
                <button
                  type="button"
                  aria-label="Perkecil tampilan"
                  class="w-8 h-8 rounded-full border border-rule bg-white flex items-center justify-center text-muted disabled:opacity-40"
                  :disabled="zoom <= 0.1"
                  @click="zoomBy(-0.1)"
                ><span class="material-symbols-outlined text-[16px]">remove</span></button>
                <span class="text-[10px] font-bold text-muted tabular-nums w-10 text-center">{{ Math.round(zoom * 100) }}%</span>
                <button
                  type="button"
                  aria-label="Perbesar tampilan"
                  class="w-8 h-8 rounded-full border border-rule bg-white flex items-center justify-center text-muted disabled:opacity-40"
                  :disabled="zoom >= 2.5"
                  @click="zoomBy(0.1)"
                ><span class="material-symbols-outlined text-[16px]">add</span></button>
                <button
                  type="button"
                  aria-label="Reset tampilan"
                  class="w-8 h-8 rounded-full border border-rule bg-white flex items-center justify-center text-muted"
                  @click="resetZoom()"
                ><span class="material-symbols-outlined text-[16px]">center_focus_strong</span></button>
              </div>
              <div v-if="frameOptions.length > 1" class="w-full max-w-[340px] flex gap-2 overflow-x-auto pb-1">
                <button
                  v-for="option in frameOptions"
                  :key="option.asset_id"
                  type="button"
                  class="shrink-0 rounded-xl border p-1 transition-all"
                  :class="selectedFrameId === option.asset_id ? 'border-accent bg-paper' : 'border-rule bg-paper/70'"
                  @click="selectFrame(option.asset_id)"
                >
                  <div class="w-10 h-14 rounded-lg overflow-hidden bg-paper-2 border border-rule/60">
                    <img v-if="option.url || option.image_url" :src="option.url || option.image_url" :alt="option.name || 'Frame'" class="w-full h-full object-contain" loading="lazy" />
                  </div>
                  <p class="mt-1 w-10 truncate text-[8px] font-semibold text-muted">{{ option.name || 'Frame' }}</p>
                </button>
              </div>
              <div
                data-zoom-surface
                class="transition-transform duration-100"
                :style="zoomStyle"
                @touchstart="onZoomTouchStart"
                @touchmove="onZoomTouchMove"
                @touchend="onZoomTouchEnd"
                @touchcancel="onZoomTouchEnd"
              >
              <Print4RCanvas
                ref="canvasRef"
                :photos="photos"
                :frame-color="selectedFrame"
                :filter-css="selectedFilter"
                :decor-elements="decorElements"
                :strip-text="stripText"
                :layout="frameLayout"
                :frame-geometry="frameGeometry"
                :display-width="canvasDisplayWidth"
                :show-crop-guide="true"
                :is-interactive="true"
                :is-place-mode="isPlaceMode"
                :selected-element-id="selectedElementId"
                @select-element="selectedElementId = $event"
                @canvas-click="handleCanvasClick"
                @photo-click="startPhotoDrag"
                @drag-move="handlePhotoDragMove"
                @drag-end="stopPhotoDrag"
                @update-element="handleUpdateElement"
                @remove-sticker="removeDecorElement"
              />
              </div>
            </div>
          </div>

          <EditorDock
            :filters="filters"
            :selected-filter="selectedFilter"
            :selected-frame-id="selectedFrameId"
            :frame-options="frameOptions"
            :all-sticker-categories="allStickerCategories"
            :active-sticker-cat-id="activeStickerCatId"
            :current-category-obj="currentCategoryObj"
            :text-presets="textPresets"
            :selected-text-preset-id="selectedTextPresetId"
            :text-colors="textColors"
            :text-color="textColor"
            :caption-presets="captionPresets"
            :strip-text="stripText"
            :custom-text-input="customTextInput"
            :photos="photos"
            :can-save="!!(shareToken && sessionId)"
            :save-state="saveState"
            @update:selected-filter="selectedFilter = $event"
            @select-frame="selectFrame"
            @update:active-sticker-cat-id="activeStickerCatId = $event"
            @dragStartSticker="({ sticker, event }) => startStickerDrag(sticker, event)"
            @dragMoveSticker="moveStickerDrag"
            @dragEndSticker="finishStickerDrag"
            @dragCancelSticker="cancelStickerDrag"
            @pick-sticker="addSticker"
            @dragStartText="({ preset, event }) => startTextDrag(preset, event)"
            @dragMoveText="moveTextDrag"
            @dragEndText="finishTextDrag"
            @dragCancelText="cancelTextDrag"
            @select-text-preset="onSelectTextPreset"
            @update:text-color="textColor = $event"
            @update:strip-text="stripText = $event"
            @update:custom-text-input="customTextInput = $event"
            @add-text="addCustomText"
            @save="onSave"
            @finish="screen = 'preview'"
          />
        </div>
      </div>

      <!-- ================= PREVIEW ================= -->
      <div v-else-if="screen === 'preview'" class="flex flex-col h-full overflow-y-auto p-4 space-y-4">
        <header class="flex items-center justify-between shrink-0 pt-2">
          <button @click="screen = 'editor'" class="btn-back">
            <span class="material-symbols-outlined text-[20px]">arrow_back</span>
          </button>
          <h2 class="text-[16px] font-bold text-ink tracking-tight">Pratinjau Hasil</h2>
          <div class="w-10"></div>
        </header>

        <div class="flex-1 flex flex-col items-center justify-center">
          <Print4RCanvas
            :photos="photos"
            :frame-color="selectedFrame"
            :filter-css="selectedFilter"
            :decor-elements="decorElements"
            :strip-text="stripText"
            :layout="frameLayout"
            :frame-geometry="frameGeometry"
            :display-width="canvasDisplayWidth"
            :show-crop-guide="false"
            :is-interactive="false"
          />
          <p class="text-[12px] text-muted font-medium mt-4">Tampilan perkiraan hasil cetak</p>
        </div>

        <div class="shrink-0 space-y-3 pb-4">
          <button @click="sendToKiosk" :disabled="isLocked" class="btn-primary w-full">
            <span class="material-symbols-outlined text-[18px]">print</span>
            <span>{{ isLocked ? 'Dekorasi Terkunci' : 'Lanjut ke Pembayaran' }}</span>
          </button>
        </div>
      </div>

      <PaymentScreen
        v-else-if="screen === 'payment'"
        :qr-url="paymentQrUrl"
        :qr-payload="paymentQrPayload"
        :qr-urls="paymentQrUrls"
        :is-simulated-qris="isSimulatedQris"
        :amount="paymentData?.amount_idr || 0"
        :formatted-amount="paymentData?.formatted_amount"
        :is-paid="isPaid"
        :error="paymentError"
        @back="screen = 'preview'"
        @paid="screen = 'success'"
      />

      <PaymentSuccessScreen
        v-else-if="screen === 'success'"
        :amount="paymentData?.amount_idr || 0"
        :formatted-amount="paymentData?.formatted_amount"
        :is-locked="isLocked"
        :is-locking="isLocking"
        @finish="finishDecoration"
      />

      <!-- Ghost stiker yang diseret dari dock -->
      <div
        v-if="stickerDrag?.moved"
        class="fixed z-[90] pointer-events-none -translate-x-1/2 -translate-y-1/2"
        :style="{ left: stickerDrag.x + 'px', top: stickerDrag.y + 'px' }"
      >
        <img :src="stickerDrag.sticker.src" alt="" class="w-14 h-14 object-contain drop-shadow-md" />
      </div>

      <!-- Ghost preset teks yang sedang diseret dari dock -->
      <div
        v-if="textDrag?.moved"
        class="fixed z-[90] pointer-events-none -translate-x-1/2 -translate-y-1/2"
        :style="{ left: textDrag.x + 'px', top: textDrag.y + 'px' }"
      >
        <span class="inline-flex items-center justify-center" :style="previewBoxStyle(textDrag.preset.style)">
          <span :style="previewTextStyle(textDrag.preset.style)">{{ textDrag.preset.previewText }}</span>
        </span>
      </div>
    </template>
  </div>
</template>

<script setup>
import { computed, ref, onMounted, onUnmounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useMobileEditor } from '@/composables/useMobileEditor'
import { previewBoxStyle, previewTextStyle } from '@shared/composables/textStylePreview'
import { showToast } from '@/composables/usePhotobooth'
import Print4RCanvas from '@/components/Print4RCanvas.vue'
import EditorDock from '@/components/EditorDock.vue'
import WelcomeScreen from '@/components/WelcomeScreen.vue'
import PaymentScreen from '@/components/PaymentScreen.vue'
import PaymentSuccessScreen from '@/components/PaymentSuccessScreen.vue'
import InvalidSessionState from '@/components/InvalidSessionState.vue'

const route = useRoute()
const router = useRouter()

const {
  hasValidSession,
  sessionPackage,
  photos,
  frameOptions,
  selectedFrameId,
  frameGeometry,
  frameLayout,
  sessionExpiresAt,
  shareToken,
  sessionId,
  screen,
  isLocked,
  isLocking,
  decorElements,
  activeStickerCatId,
  allStickerCategories,
  currentCategoryObj,
  selectedTextPresetId,
  selectedElementId,
  isPlaceMode,
  startStickerDrag,
  moveStickerDrag,
  finishStickerDrag,
  cancelStickerDrag,
  stickerDrag,
  addSticker,
  handleCanvasClick,
  handleUpdateElement,
  removeDecorElement,
  clearAllStickers,
  stripText,
  customTextInput,
  textPresets,
  textColors,
  textColor,
  captionPresets,
  applyTextPreset,
  addTextAt,
  selectedFrame,
  filters,
  selectedFilter,
  saveCurrentDecoration,
  isLoading,
  paymentData,
  paymentQrUrl,
  paymentQrPayload,
  paymentQrUrls,
  isSimulatedQris,
  paymentError,
  isPaid,

  finishDecoration,
  sendToKiosk,
  selectFrame,
  startPhotoDrag,
  handlePhotoDragMove,
  stopPhotoDrag,
  zoomStyle,
  zoom,
  resetZoom,
  zoomBy,
  onTouchStart: onZoomTouchStart,
  onTouchMove: onZoomTouchMove,
  onTouchEnd: onZoomTouchEnd
} = useMobileEditor(route, router)

const canvasRef = ref(null)
const canvasDisplayWidth = ref(320)
const sessionExpired = ref(false)
const saveState = ref('idle')

// Seret preset teks dari dock ke kanvas (pola sama dengan kiosk booth).
const textDrag = ref(null)
// Click preset setelah drag selesai tidak boleh menambah teks kedua di tengah.
let suppressPresetClick = false

function startTextDrag(preset, event) {
  if (event.button > 0) return
  suppressPresetClick = false
  textDrag.value = {
    preset,
    x: event.clientX,
    y: event.clientY,
    startX: event.clientX,
    startY: event.clientY,
    moved: false
  }
  event.currentTarget?.setPointerCapture?.(event.pointerId)
  event.preventDefault()
}

function moveTextDrag(event) {
  const drag = textDrag.value
  if (!drag) return
  drag.x = event.clientX
  drag.y = event.clientY
  if (Math.hypot(drag.x - drag.startX, drag.y - drag.startY) > 8) drag.moved = true
}

function cancelTextDrag() {
  textDrag.value = null
  suppressPresetClick = true
}

function finishTextDrag(event) {
  const drag = textDrag.value
  if (!drag) return
  textDrag.value = null
  if (event?.currentTarget?.hasPointerCapture?.(event.pointerId)) {
    event.currentTarget.releasePointerCapture(event.pointerId)
  }
  if (!drag.moved) return
  suppressPresetClick = true

  const canvas = document.elementFromPoint(event.clientX, event.clientY)?.closest('[data-print-canvas]')
  if (!canvas) return
  const rect = canvas.getBoundingClientRect()
  addTextAt(drag.preset.previewText, {
    x: Math.max(5, Math.min(95, ((event.clientX - rect.left) / rect.width) * 100)),
    y: Math.max(5, Math.min(95, ((event.clientY - rect.top) / rect.height) * 100)),
  })
}

function onSelectTextPreset(id) {
  if (suppressPresetClick) {
    suppressPresetClick = false
    return
  }
  applyTextPreset(id)
}

function addCustomText() {
  const val = (customTextInput.value || '').trim()
  if (!val) return
  addTextAt(val, { x: 50, y: 48 })
  customTextInput.value = ''
}

async function onSave() {
  if (!shareToken.value) return
  saveState.value = 'saving'
  let ok = true
  try { await saveCurrentDecoration() } catch { ok = false }
  saveState.value = ok ? 'saved' : 'error'
  showToast(ok ? 'Desain tersimpan' : 'Gagal menyimpan', ok ? 'success' : 'error')
  if (ok) setTimeout(() => { if (saveState.value === 'saved') saveState.value = 'idle' }, 1600)
}

function syncCanvasWidth() {
  const w = window.innerWidth || 390
  canvasDisplayWidth.value = Math.max(280, Math.min(360, Math.floor(w - 32)))
}

onMounted(() => { syncCanvasWidth(); window.addEventListener('resize', syncCanvasWidth) })
onUnmounted(() => window.removeEventListener('resize', syncCanvasWidth))
</script>

<style scoped>
.btn-back {
  width: 40px; height: 40px;
  border-radius: 999px;
  border: 1px solid var(--rule, #d8d3e6);
  background: #fff;
  color: #5c5773;
  display: inline-flex; align-items: center; justify-content: center;
}
.btn-primary {
  border: none;
  border-radius: 999px;
  background: #5854a6;
  color: #fbf9ff;
  padding: 14px 20px;
  font-size: 13px;
  font-weight: 700;
  display: inline-flex; align-items: center; justify-content: center; gap: 8px;
  box-shadow: 0 8px 24px -16px rgba(88,84,166,0.55);
}
.btn-primary:disabled { opacity: 0.45; }
</style>
