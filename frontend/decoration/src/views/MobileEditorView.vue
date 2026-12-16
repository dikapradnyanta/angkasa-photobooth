<template>
  <div class="h-[100dvh] w-full flex flex-col font-body overflow-hidden relative" :class="screen === 'editor' ? 'bg-paper text-ink' : 'bg-paper-2 text-ink'">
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
        :session-package="sessionPackage"
        :photo-count="photos.length"
        :is-locked="isLocked"
        :photos="photos"
        :session-expires-at="sessionExpiresAt"
        :share-token="shareToken"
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
                    <img v-if="option.image_url" :src="option.image_url" :alt="option.name || 'Frame'" class="w-full h-full object-contain" loading="lazy" />
                  </div>
                  <p class="mt-1 w-10 truncate text-[8px] font-semibold text-muted">{{ option.name || 'Frame' }}</p>
                </button>
              </div>
              <Print4RCanvas
                ref="canvasRef"
                :photos="photos"
                :frame-color="selectedFrame?.color || '#ffffff'"
                :filter-css="selectedFilter"
                :decor-elements="decorElements"
                :strip-text="stripText"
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

          <EditorDock
            :filters="filters"
            :selected-filter="selectedFilter"
            :selected-frame-id="selectedFrameId"
            :frame-options="frameOptions"
            :all-sticker-categories="allStickerCategories"
            :active-sticker-cat-id="activeStickerCatId"
            :current-category-obj="currentCategoryObj"
            :selected-text-preset-id="selectedTextPresetId"
            :caption-presets="captionPresets"
            :custom-text-input="customTextInput"
            :can-save="!!(shareToken && sessionId)"
            :save-state="saveState"
            @update:selected-filter="selectedFilter = $event"
            @select-frame="selectFrame"
            @update:active-sticker-cat-id="activeStickerCatId = $event"
            @dragStartSticker="({ sticker, event }) => startStickerDrag(sticker, event)"
            @pick-sticker="addSticker"
            @select-text="(p) => { addCapCutText(p); selectedTextPresetId = p.id }"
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
            :frame-color="selectedFrame?.color || '#ffffff'"
            :filter-css="selectedFilter"
            :decor-elements="decorElements"
            :strip-text="stripText"
            :frame-geometry="frameGeometry"
            :display-width="280"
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
        :qr-data-url="paymentQrUrl"
        :qr-payload="paymentQrPayload"
        :qr-urls="paymentQrUrls"
        :is-simulated-qris="isSimulatedQris"
        :amount="paymentData?.amount_idr || 0"
        :formatted-amount="paymentData?.formatted_amount"
        :is-paid="isPaid"
        :payment-error="paymentError"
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
    </template>
  </div>
</template>

<script setup>
import { computed, ref, onMounted, onUnmounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useMobileEditor } from '@/composables/useMobileEditor'
import { buildTextStyle } from '@/composables/textStyles'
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
  addSticker,
  handleCanvasClick,
  handleUpdateElement,
  removeDecorElement,
  clearAllStickers,
  stripText,
  customTextInput,
  addCapCutText,
  selectedFrame,
  filters,
  selectedFilter,
  saveCurrentDecoration,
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
  stopPhotoDrag
} = useMobileEditor(route, router)

const captionPresets = [
  { id: 'none', label: 'Tanpa', value: '' },
  { id: 'sweet', label: 'Sweet', value: 'Sweet Moment' },
  { id: 'happy', label: 'Happy', value: 'Happy Day' },
  { id: 'love', label: 'Love', value: 'Love You' },
  { id: 'best', label: 'Best Day', value: 'Best Day Ever' }
]

const canvasRef = ref(null)
const canvasDisplayWidth = ref(320)
const sessionExpired = ref(false)
const saveState = ref('idle')

function addCustomText() {
  const val = (customTextInput.value || '').trim()
  if (!val) return
  addCapCutText({ id: 'custom-' + Date.now(), style: { ...buildTextStyle('bold'), fontSize: 24 }, content: val })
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
