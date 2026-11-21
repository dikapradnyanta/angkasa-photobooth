<template>
  <div class="mobile-wrapper">
    <div class="mobile-shell">
    <!-- Ambient blobs -->
    <div class="blob blob-1"></div>
    <div class="blob blob-2"></div>

    <!-- Welcome Screen -->
    <div v-if="screen === 'welcome'" class="screen-center px-6 text-center">
      <!-- Badge Serasi dengan Kios -->
      <div class="inline-flex items-center gap-1.5 px-3.5 py-1.5 rounded-full bg-surface-container-low border border-surface-container-high/70 text-[11px] font-semibold text-secondary mb-6 shadow-xs">
        <span class="material-symbols-outlined text-[14px]">auto_awesome</span>
        <span>Studio Bilik Terhubung</span>
      </div>

      <h1 class="text-3xl font-light text-primary mb-2 tracking-tight leading-tight">
        Abadikan Momen Manismu di<br/>
        <span class="font-bold text-secondary">Angkasa Photobooth</span>
      </h1>
      <p class="text-xs text-on-surface-variant mb-6 leading-relaxed max-w-xs">
        Foto kamu dari bilik studio siap dihias! Buat kenangan tak terlupakan ✨
      </p>

      <!-- Session Card Serasi dengan Card Kios (Putih / Surface Container) -->
      <div class="w-full p-5 rounded-3xl bg-surface-container-lowest border border-surface-container-high/70 shadow-soft-sm text-left mb-6 space-y-3">
        <div class="flex items-center justify-between border-b border-surface-container-high/50 pb-2.5">
          <div class="flex items-center gap-2">
            <span class="w-2.5 h-2.5 rounded-full bg-emerald-500 animate-pulse"></span>
            <span class="text-[10px] font-bold uppercase tracking-widest text-emerald-700">Sesi Aktif</span>
          </div>
          <span class="text-[11px] font-mono font-bold text-primary">{{ sessionId }}</span>
        </div>

        <div class="space-y-2 text-xs">
          <div class="flex justify-between items-center">
            <span class="text-on-surface-variant">Format Paket:</span>
            <span class="font-bold text-primary">{{ sessionPackage }}</span>
          </div>
          <div class="flex justify-between items-center">
            <span class="text-on-surface-variant">Tema Terpilih:</span>
            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-secondary-fixed text-primary">
              {{ selectedTheme?.name || 'Hachiware Cat' }}
            </span>
          </div>
          <div class="flex justify-between items-center">
            <span class="text-on-surface-variant">Jumlah Foto:</span>
            <span v-if="photos.length" class="font-bold text-secondary">{{ photos.length }} Pose Siap Hias</span>
            <span v-else class="font-bold text-amber-600">Belum ada foto</span>
          </div>
        </div>
      </div>

      <button
        @click="screen = 'privacy'"
        :disabled="!photos.length"
        class="w-full py-4 rounded-full bg-primary-container text-on-primary font-bold text-xs shadow-soft-md hover:scale-102 transition-all flex items-center justify-center gap-2 cursor-pointer mb-3 disabled:opacity-40 disabled:cursor-not-allowed"
      >
        <span>Mulai Menghias Fotomu</span>
        <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
      </button>
      <p class="text-[10px] text-on-surface-variant">Dengan melanjutkan, kamu menyetujui kebijakan privasi kami</p>
    </div>

    <!-- Privacy Screen -->
    <div v-else-if="screen === 'privacy'" class="screen-scroll px-5 py-6">
      <button @click="screen = 'welcome'" class="btn-back mb-6">
        <span class="material-symbols-outlined text-[18px]">arrow_back</span>
        <span>Kembali</span>
      </button>

      <div class="text-center mb-6">
        <div class="icon-badge mx-auto mb-3">
          <span class="material-symbols-outlined text-[24px] text-secondary">privacy_tip</span>
        </div>
        <h2 class="text-xl font-bold text-primary mb-1">Kebijakan Privasi</h2>
        <p class="text-xs text-on-surface-variant">Baca sebelum melanjutkan</p>
      </div>

      <div class="glass-card p-5 mb-5 space-y-4 text-xs text-on-surface-variant leading-relaxed">
        <div class="flex items-start gap-3">
          <div class="w-8 h-8 rounded-xl bg-secondary-fixed/60 flex items-center justify-center flex-shrink-0 text-secondary mt-0.5">
            <span class="material-symbols-outlined text-[18px]">photo_camera</span>
          </div>
          <div>
            <h3 class="text-primary font-bold text-sm mb-0.5">Penggunaan Foto</h3>
            <p class="text-on-surface-variant leading-relaxed">Foto yang kamu ambil di booth ini hanya digunakan untuk keperluan cetak dan digital yang kamu minta. Kami tidak menyimpan foto kamu lebih dari 24 jam setelah sesi selesai.</p>
          </div>
        </div>

        <div class="flex items-start gap-3">
          <div class="w-8 h-8 rounded-xl bg-secondary-fixed/60 flex items-center justify-center flex-shrink-0 text-secondary mt-0.5">
            <span class="material-symbols-outlined text-[18px]">lock</span>
          </div>
          <div>
            <h3 class="text-primary font-bold text-sm mb-0.5">Keamanan Data</h3>
            <p class="text-on-surface-variant leading-relaxed">Semua data dan foto ditransmisikan melalui jaringan lokal yang aman dan tidak dikirimkan ke server eksternal.</p>
          </div>
        </div>

        <div class="flex items-start gap-3">
          <div class="w-8 h-8 rounded-xl bg-secondary-fixed/60 flex items-center justify-center flex-shrink-0 text-secondary mt-0.5">
            <span class="material-symbols-outlined text-[18px]">delete</span>
          </div>
          <div>
            <h3 class="text-primary font-bold text-sm mb-0.5">Penghapusan Data</h3>
            <p class="text-on-surface-variant leading-relaxed">Data sesi secara otomatis dihapus setelah 24 jam. Kamu bisa meminta penghapusan lebih awal dengan menghubungi operator booth.</p>
          </div>
        </div>

        <div class="flex items-start gap-3">
          <div class="w-8 h-8 rounded-xl bg-secondary-fixed/60 flex items-center justify-center flex-shrink-0 text-secondary mt-0.5">
            <span class="material-symbols-outlined text-[18px]">block</span>
          </div>
          <div>
            <h3 class="text-primary font-bold text-sm mb-0.5">Tidak Ada Iklan</h3>
            <p class="text-on-surface-variant leading-relaxed">Kami tidak menggunakan data kamu untuk keperluan iklan atau diserahkan kepada pihak ketiga manapun.</p>
          </div>
        </div>
      </div>

      <!-- Consent checkbox -->
      <label class="flex items-start gap-3 mb-6 cursor-pointer">
        <div
          @click="privacyAgreed = !privacyAgreed"
          class="w-5 h-5 rounded-md border-2 flex-shrink-0 flex items-center justify-center mt-0.5 transition-all"
          :class="privacyAgreed ? 'bg-secondary border-secondary' : 'border-outline-variant bg-surface-container-low'"
        >
          <span v-if="privacyAgreed" class="material-symbols-outlined text-white text-[14px]">check</span>
        </div>
        <span class="text-xs text-on-surface-variant leading-relaxed">Saya telah membaca dan menyetujui kebijakan privasi Angkasa Photobooth</span>
      </label>

      <button
        @click="goToEditor"
        class="btn-primary w-full"
        :class="!privacyAgreed ? 'opacity-40 cursor-not-allowed' : ''"
        :disabled="!privacyAgreed"
      >
        <span class="material-symbols-outlined text-[20px]">check_circle</span>
        <span>Setuju & Lanjutkan ke Editor</span>
      </button>
    </div>

    <!-- Editor / Hias Screen -->
    <div v-else-if="screen === 'editor'" class="flex flex-col h-full">

      <!-- Editor Header -->
      <div class="px-4 pt-4 pb-2 flex items-center justify-between flex-shrink-0">
        <div class="flex items-center gap-2">
          <div class="w-8 h-8 rounded-xl flex items-center justify-center bg-primary-container text-on-primary shadow-xs">
            <span class="material-symbols-outlined text-[16px]">auto_awesome</span>
          </div>
          <div>
            <span class="text-xs font-bold text-primary block leading-none">Hias Fotomu</span>
            <span class="text-[9px] text-on-surface-variant font-mono">{{ sessionId }}</span>
          </div>
        </div>
        <div class="flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-emerald-50 border border-emerald-200">
          <span class="dot-active"></span>
          <span class="text-[10px] text-emerald-700 font-bold">SESI AKTIF</span>
        </div>
      </div>

      <!-- Tab Bar Serasi Angkasa Light -->
      <div class="flex border-b border-surface-container-high/70 bg-surface-container-lowest/90 px-2 py-1 flex-shrink-0">
        <button
          v-for="tab in editorTabs"
          :key="tab.key"
          @click="activeTab = tab.key"
          class="flex-1 py-2 rounded-2xl flex flex-col items-center gap-0.5 transition-all text-xs cursor-pointer"
          :class="activeTab === tab.key ? 'bg-secondary-fixed text-primary font-bold shadow-xs' : 'text-on-surface-variant hover:text-primary'"
        >
          <span class="material-symbols-outlined text-[18px]">{{ tab.icon }}</span>
          <span class="text-[10px] font-bold">{{ tab.label }}</span>
        </button>
      </div>

      <!-- Main Editor Body -->
      <div class="flex-1 overflow-hidden flex flex-col min-h-0">
        <div class="flex-1 overflow-y-auto p-4">

          <div v-if="!photos.length" class="text-center py-10 px-4">
            <span class="material-symbols-outlined text-4xl text-on-surface-variant/50 block mb-2">photo_camera_off</span>
            <p class="text-xs font-semibold text-primary">Belum ada foto untuk sesi ini</p>
            <p class="text-[10px] text-on-surface-variant mt-1">Foto hasil jepretan booth akan muncul di sini.</p>
          </div>

          <div v-if="photos.length" class="flex justify-center mb-4">
            <!-- Hint banner saat mode place -->
            <div v-if="selectedStickerToPlace" class="absolute left-0 right-0 top-0 z-20 flex items-center justify-between gap-2 bg-secondary text-white text-[10px] font-bold px-4 py-2 shadow-sm">
              <span class="flex items-center gap-1.5">
                <span class="text-base">{{ selectedStickerToPlace }}</span>
                <span>Ketuk foto untuk tempel disana</span>
              </span>
              <button @click="selectedStickerToPlace = null" class="text-white/70 font-bold underline text-[10px]">Batal</button>
            </div>

            <div
              class="w-40 p-2.5 pb-4 rounded-2xl shadow-2xl relative transition-all duration-500 border"
              :style="{ backgroundColor: selectedFrame, borderColor: selectedTheme?.borderColor || 'rgba(255,255,255,0.1)' }"
              style="box-shadow: 0 0 30px rgba(168,85,247,0.25)"
            >
              <!-- Top Theme Ornaments -->
              <div v-if="selectedTheme?.stickers" class="flex justify-between items-center px-1 mb-1 text-xs">
                <span>{{ selectedTheme.stickers[0] }}</span>
                <span>{{ selectedTheme.stickers[1] }}</span>
              </div>

              <div class="space-y-1.5">
                <div
                  v-for="(photo, idx) in photos"
                  :key="idx"
                  class="w-full aspect-[4/3] rounded-lg overflow-hidden relative border border-white/20 select-none touch-none"
                  :class="selectedStickerToPlace ? 'cursor-crosshair ring-2 ring-secondary/60' : ''"
                  :style="{ filter: selectedFilter }"
                  @click="placeStickerOnPhoto($event, idx)"
                  @mousemove="onDragStickerMove($event, idx)"
                  @touchmove.prevent="onDragStickerMove($event, idx)"
                  @mouseup="stopDragSticker"
                  @touchend="stopDragSticker"
                >
                  <img :src="photo" class="w-full h-full object-cover pointer-events-none" />

                  <!-- Stickers — draggable -->
                  <div
                    v-for="(stk, si) in placedStickers.filter(s => s.photoIdx === idx)"
                    :key="stk.id"
                    class="absolute cursor-grab active:cursor-grabbing select-none"
                    :style="{ top: stk.y + '%', left: stk.x + '%', fontSize: stk.size + 'px', transform: 'translate(-50%,-50%) rotate(' + stk.rotation + 'deg)', zIndex: draggedStickerIdx === placedStickers.indexOf(stk) ? 50 : 10 }"
                    @mousedown.stop="startDragSticker($event, placedStickers.indexOf(stk))"
                    @touchstart.stop="startDragSticker($event, placedStickers.indexOf(stk))"
                    @dblclick.stop="removeSticker(placedStickers.indexOf(stk))"
                    title="Drag untuk pindah • 2x tap hapus"
                  >{{ stk.emoji }}</div>

                  <!-- Text overlay -->
                  <div
                    v-if="textOnPhoto && idx === textTargetPhoto"
                    class="absolute bottom-1 left-1 right-1 text-center text-[8px] font-bold rounded px-1 py-0.5 pointer-events-none"
                    :style="{ color: textColor, backgroundColor: textBg }"
                  >{{ textOnPhoto }}</div>
                </div>
              </div>

              <!-- Bottom Theme Ornaments -->
              <div v-if="selectedTheme?.stickers" class="flex justify-between items-center px-1 mt-1 text-xs">
                <span>{{ selectedTheme.stickers[2] }}</span>
                <span>{{ selectedTheme.stickers[3] }}</span>
              </div>

              <!-- Custom text on strip -->
              <div v-if="stripText" class="mt-1 text-center text-[8px] font-bold px-1 truncate"
                :class="isDarkFrame ? 'text-white/70' : 'text-gray-800/90'"
              >{{ stripText }}</div>

              <!-- Character Tag / Footer Brand -->
              <div class="mt-1 flex justify-between px-0.5 text-[8px] font-mono font-bold tracking-tight"
                :class="isDarkFrame ? 'text-white/60' : 'text-gray-900/80'"
              >
                <span>{{ selectedTheme?.tag || 'ANGKASA' }}</span>
                <span>2026</span>
              </div>
            </div>
          </div>

          <!-- Hint drag -->
          <p v-if="placedStickers.length > 0 && !selectedStickerToPlace" class="text-[9px] text-on-surface-variant text-center mb-2">
            👆 Drag stiker di foto untuk pindah • 2× tap untuk hapus
          </p>

          <!-- ====== TAB: STIKER ====== -->
          <div v-if="activeTab === 'stiker'">

            <!-- Mode indicator -->
            <div v-if="selectedStickerToPlace" class="flex items-center justify-between gap-2 bg-secondary/10 border border-secondary/30 rounded-2xl px-4 py-2.5 mb-3">
              <div class="flex items-center gap-2">
                <span class="text-2xl">{{ selectedStickerToPlace }}</span>
                <div>
                  <p class="text-[11px] font-bold text-secondary leading-none">Mode Tempel Aktif</p>
                  <p class="text-[9px] text-on-surface-variant mt-0.5">Ketuk bagian foto yang kamu inginkan</p>
                </div>
              </div>
              <button @click="selectedStickerToPlace = null" class="text-[10px] text-on-surface-variant font-bold px-2 py-1 rounded-full bg-surface-container">Batal</button>
            </div>

            <p v-else class="text-[10px] text-on-surface-variant text-center mb-3">Pilih stiker → Ketuk foto untuk posisi tepat</p>

            <!-- Category selector -->
            <div class="flex gap-2 mb-3 overflow-x-auto pb-1 no-scrollbar">
              <button
                v-for="cat in stickerCategories"
                :key="cat.name"
                @click="activeStickerCat = cat.name"
                class="flex-shrink-0 px-3.5 py-1.5 rounded-full text-[10px] font-bold transition-all"
                :class="activeStickerCat === cat.name ? 'bg-primary-container text-on-primary shadow-xs' : 'bg-surface-container text-on-surface-variant hover:bg-surface-container-high'"
              >{{ cat.name }}</button>
            </div>

            <div class="grid grid-cols-5 gap-2.5 mb-4">
              <button
                v-for="stk in currentStickerList"
                :key="stk"
                @click="selectStickerToPlace(stk)"
                class="aspect-square rounded-2xl flex items-center justify-center text-2xl transition-all active:scale-75 shadow-xs"
                :class="selectedStickerToPlace === stk
                  ? 'bg-secondary-fixed border-2 border-secondary scale-110 ring-2 ring-secondary/40'
                  : 'bg-surface-container-lowest border border-surface-container-high/80 hover:border-secondary hover:scale-105'"
              >{{ stk }}</button>
            </div>

            <!-- Random place button -->
            <button v-if="selectedStickerToPlace" @click="addStickerRandom(selectedStickerToPlace); selectedStickerToPlace = null"
              class="w-full py-2.5 rounded-2xl text-[11px] font-bold border border-dashed border-secondary/50 text-secondary bg-secondary-fixed/30 mb-3 flex items-center justify-center gap-1.5">
              <span class="material-symbols-outlined text-[16px]">shuffle</span>
              <span>Tempel Acak di Strip</span>
            </button>

            <!-- Placed stickers list -->
            <div v-if="placedStickers.length > 0" class="glass-card p-3">
              <div class="flex justify-between items-center mb-2">
                <span class="text-[10px] font-bold text-on-surface-variant uppercase tracking-wide">Terpasang ({{ placedStickers.length }})</span>
                <button @click="placedStickers = []" class="text-[10px] text-error font-bold">Hapus Semua</button>
              </div>
              <div class="flex flex-wrap gap-2 mb-1.5">
                <button
                  v-for="(stk, i) in placedStickers"
                  :key="stk.id"
                  @click="removeSticker(i)"
                  class="text-xl p-1.5 rounded-xl bg-surface-container border border-surface-container-high/80 cursor-pointer active:scale-75 relative group"
                  title="Ketuk untuk hapus"
                >
                  {{ stk.emoji }}
                  <span class="absolute -top-1 -right-1 w-4 h-4 rounded-full bg-error text-white text-[8px] flex items-center justify-center opacity-0 group-hover:opacity-100 transition-opacity">×</span>
                </button>
              </div>
              <p class="text-[9px] text-on-surface-variant/70">Ketuk stiker untuk hapus • Drag langsung di foto untuk pindah</p>
            </div>
          </div>

          <!-- ====== TAB: FRAME ====== -->
          <div v-if="activeTab === 'frame'">
            <!-- Template Karakter & Desain -->
            <div class="mb-4">
              <p class="text-[10px] text-on-surface-variant text-center mb-3">Pilih tema karakter & frame bawaan kios</p>
              <div class="grid grid-cols-2 gap-2 mb-3">
                <button
                  v-for="tpl in themeTemplates"
                  :key="tpl.id"
                  @click="applyTheme(tpl)"
                  class="p-2.5 rounded-2xl border transition-all text-left flex items-center gap-2.5 shadow-xs"
                  :class="selectedTheme?.id === tpl.id ? 'border-secondary bg-secondary-fixed/50 ring-2 ring-secondary/30' : 'border-surface-container-high bg-surface-container-lowest hover:border-secondary/40'"
                >
                  <div class="w-8 h-8 rounded-xl flex items-center justify-center text-sm flex-shrink-0 shadow-xs" :style="{ backgroundColor: tpl.bg }">
                    <span>{{ tpl.stickers[0] }}</span>
                  </div>
                  <div class="overflow-hidden">
                    <span class="text-xs font-bold text-primary block truncate">{{ tpl.name }}</span>
                    <span class="text-[9px] text-secondary font-semibold block truncate">{{ tpl.tag }}</span>
                  </div>
                </button>
              </div>
            </div>

            <p class="text-[10px] text-on-surface-variant text-center mb-3">Atau ganti warna dasar</p>
            <div class="grid grid-cols-4 gap-3 mb-4">
              <button
                v-for="f in frames"
                :key="f.hex"
                @click="selectedFrame = f.hex"
                class="flex flex-col items-center gap-1.5 group"
              >
                <div
                  class="w-full aspect-square rounded-2xl border-2 transition-all flex items-center justify-center shadow-xs"
                  :style="{ backgroundColor: f.hex }"
                  :class="selectedFrame === f.hex ? 'border-secondary scale-105 ring-2 ring-secondary/30' : 'border-surface-container-high'"
                >
                  <span v-if="selectedFrame === f.hex" class="material-symbols-outlined text-[20px]" :class="f.dark ? 'text-white' : 'text-gray-900'">check</span>
                </div>
                <span class="text-[9px] text-on-surface-variant text-center leading-tight font-medium">{{ f.name }}</span>
              </button>
            </div>

            <!-- Frame pattern selector -->
            <div class="glass-card p-4 mb-4">
              <h4 class="text-xs font-bold text-primary mb-3 uppercase tracking-wide">Tambahan Pola</h4>
              <div class="flex gap-2 flex-wrap">
                <button
                  v-for="pat in patterns"
                  :key="pat.name"
                  @click="selectedPattern = pat.name"
                  class="px-3 py-1.5 rounded-full text-[10px] font-semibold transition-all"
                  :class="selectedPattern === pat.name ? 'bg-primary-container text-on-primary' : 'bg-surface-container text-on-surface-variant hover:bg-surface-container-high'"
                >{{ pat.label }}</button>
              </div>
            </div>
          </div>

          <!-- ====== TAB: FILTER ====== -->
          <div v-if="activeTab === 'filter'">
            <p class="text-[10px] text-on-surface-variant text-center mb-4">Sentuh filter untuk pratinjau langsung</p>
            <div class="grid grid-cols-3 gap-3">
              <button
                v-for="f in filters"
                :key="f.name"
                @click="selectedFilter = f.value"
                class="flex flex-col items-center gap-1.5 group"
              >
                <div
                  class="w-full aspect-video rounded-xl overflow-hidden border-2 transition-all shadow-xs"
                  :class="selectedFilter === f.value ? 'border-secondary scale-105 ring-2 ring-secondary/30' : 'border-surface-container-high'"
                >
                  <img v-if="photos.length" :src="photos[0]" class="w-full h-full object-cover" :style="{ filter: f.value }" />
                  <div v-else class="w-full h-full flex items-center justify-center bg-surface-container">
                    <span class="material-symbols-outlined text-on-surface-variant/40">image</span>
                  </div>
                </div>
                <span class="text-[9px] font-bold text-primary">{{ f.name }}</span>
              </button>
            </div>
          </div>

          <!-- ====== TAB: TEKS ====== -->
          <div v-if="activeTab === 'teks'">
            <div class="space-y-4">
              <!-- Caption strip -->
              <div class="glass-card p-4">
                <h4 class="text-xs font-bold text-primary mb-2 flex items-center gap-1.5">
                  <span class="material-symbols-outlined text-[16px] text-secondary">edit_note</span>
                  <span>Teks di Bawah Strip</span>
                </h4>
                <input
                  v-model="stripText"
                  type="text" maxlength="28"
                  placeholder="cth: Best Day Ever ✨"
                  class="input-field mb-2"
                />
                <div class="flex gap-2 flex-wrap">
                  <button v-for="p in textPresets" :key="p" @click="stripText = p"
                    class="px-2.5 py-1 rounded-full bg-surface-container text-[10px] text-on-surface-variant hover:bg-secondary-fixed hover:text-primary transition-colors font-medium">
                    {{ p }}
                  </button>
                </div>
              </div>

              <!-- Text on photo -->
              <div class="glass-card p-4">
                <h4 class="text-xs font-bold text-primary mb-2 flex items-center gap-1.5">
                  <span class="material-symbols-outlined text-[16px] text-secondary">title</span>
                  <span>Teks di Atas Foto</span>
                </h4>
                <input
                  v-model="textOnPhoto"
                  type="text" maxlength="20"
                  placeholder="cth: Luv u 💕"
                  class="input-field mb-2"
                />
                <div class="flex items-center gap-3 mb-2">
                  <span class="text-[10px] text-on-surface-variant font-medium">Foto ke:</span>
                  <div class="flex gap-1.5">
                    <button v-for="n in photos.length" :key="n" @click="textTargetPhoto = n - 1"
                      class="w-7 h-7 rounded-full text-[10px] font-bold transition-all shadow-xs"
                      :class="textTargetPhoto === n-1 ? 'bg-primary-container text-on-primary' : 'bg-surface-container text-on-surface-variant hover:bg-surface-container-high'">
                      {{ n }}
                    </button>
                  </div>
                </div>
                <div class="flex items-center gap-3">
                  <span class="text-[10px] text-on-surface-variant font-medium">Warna:</span>
                  <div class="flex gap-1.5">
                    <button v-for="c in textColors" :key="c.val"
                      @click="textColor = c.val"
                      class="w-6 h-6 rounded-full border-2 transition-all shadow-xs"
                      :style="{ backgroundColor: c.val }"
                      :class="textColor === c.val ? 'border-primary scale-110' : 'border-surface-container-high'"
                    ></button>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- ====== TAB: GAMBAR ====== -->
          <div v-if="activeTab === 'gambar'">
            <p class="text-[10px] text-on-surface-variant text-center mb-4">Tambahkan ornamen grafis ke strip</p>
            <div class="grid grid-cols-3 gap-3">
              <button
                v-for="img in decorImages"
                :key="img.name"
                @click="addDecorImage(img)"
                class="glass-card p-3 flex flex-col items-center gap-2 active:scale-95 transition-all hover:border-secondary/50 shadow-xs"
              >
                <div class="text-3xl">{{ img.preview }}</div>
                <span class="text-[9px] text-on-surface-variant text-center font-medium">{{ img.name }}</span>
              </button>
            </div>
          </div>

        </div>

        <!-- Bottom Action Bar (sticky) -->
        <div class="flex-shrink-0 px-4 py-3 border-t border-surface-container-high/70 bg-surface-container-lowest/95 backdrop-blur-sm">
          <button @click="screen = 'preview'" class="btn-primary w-full">
            <span class="material-symbols-outlined text-[18px]">visibility</span>
            <span>Pratinjau Hasil Akhir</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Preview Screen -->
    <div v-else-if="screen === 'preview'" class="flex flex-col h-full">
      <div class="px-4 pt-4 pb-3 flex items-center gap-3 flex-shrink-0">
        <button @click="screen = 'editor'" class="btn-back">
          <span class="material-symbols-outlined text-[18px]">arrow_back</span>
        </button>
        <div>
          <h2 class="text-sm font-bold text-primary">Pratinjau Akhir</h2>
          <p class="text-[10px] text-on-surface-variant">Periksa sebelum cetak</p>
        </div>
      </div>

      <div class="flex-1 overflow-y-auto px-4 pb-4">
        <!-- Big preview strip -->
        <div class="flex justify-center mb-6">
          <div
            class="w-52 p-4 pb-6 rounded-3xl relative shadow-soft-xl"
            :style="{ backgroundColor: selectedFrame }"
          >
            <div class="space-y-2">
              <div
                v-for="(photo, idx) in photos"
                :key="idx"
                class="w-full aspect-[4/3] rounded-2xl overflow-hidden relative shadow-sm"
                :style="{ filter: selectedFilter }"
              >
                <img :src="photo" class="w-full h-full object-cover" />
                <div
                  v-for="stk in placedStickers.filter(s => s.photoIdx === idx)"
                  :key="stk.id"
                  class="absolute pointer-events-none"
                  :style="{ top: stk.y + '%', left: stk.x + '%', fontSize: (stk.size + 6) + 'px', transform: 'translate(-50%,-50%) rotate(' + stk.rotation + 'deg)' }"
                >{{ stk.emoji }}</div>
                <div v-if="textOnPhoto && idx === textTargetPhoto"
                  class="absolute bottom-1 left-1 right-1 text-center text-[9px] font-bold rounded px-1 py-0.5"
                  :style="{ color: textColor, backgroundColor: textBg }">{{ textOnPhoto }}</div>
              </div>
            </div>
            <div v-if="stripText" class="mt-3 text-center text-[10px] font-bold px-1 truncate"
              :class="isDarkFrame ? 'text-white/80' : 'text-gray-700'">{{ stripText }}</div>
            <div class="mt-2 flex justify-between px-1 text-[8px] font-mono"
              :class="isDarkFrame ? 'text-white/40' : 'text-gray-400'">
              <span>ANGKASA PHOTOBOOTH</span><span>2026</span>
            </div>
          </div>
        </div>

        <!-- Summary card -->
        <div class="glass-card p-4 mb-4">
          <h3 class="text-xs font-bold text-primary mb-3 flex items-center gap-1.5">
            <span class="material-symbols-outlined text-[16px] text-secondary">summarize</span>
            <span>Ringkasan Dekorasi</span>
          </h3>
          <div class="space-y-2.5 text-xs">
            <div class="flex justify-between items-center">
              <span class="text-on-surface-variant">Frame</span>
              <div class="flex items-center gap-2">
                <div class="w-3 h-3 rounded-full border border-surface-container-high shadow-xs" :style="{ backgroundColor: selectedFrame }"></div>
                <span class="font-semibold text-primary">{{ currentFrameName }}</span>
              </div>
            </div>
            <div class="flex justify-between items-center">
              <span class="text-on-surface-variant">Filter</span>
              <span class="font-semibold text-primary">{{ currentFilterName }}</span>
            </div>
            <div class="flex justify-between items-center">
              <span class="text-on-surface-variant">Stiker</span>
              <span class="font-semibold text-primary">{{ placedStickers.length }} stiker</span>
            </div>
            <div v-if="stripText" class="flex justify-between items-center">
              <span class="text-on-surface-variant">Teks</span>
              <span class="font-semibold text-secondary italic">"{{ stripText }}"</span>
            </div>
          </div>
        </div>

        <!-- Actions -->
        <div class="space-y-2">
          <button @click="startPayment" class="btn-primary w-full">
            <span class="material-symbols-outlined text-[18px]">payment</span>
            <span>Lanjut ke Pembayaran</span>
          </button>
          <button @click="screen = 'editor'" class="btn-secondary w-full">
            <span class="material-symbols-outlined text-[18px]">edit</span>
            <span>Edit Lagi</span>
          </button>
          <button @click="downloadStrip" class="btn-ghost w-full">
            <span class="material-symbols-outlined text-[18px]">download</span>
            <span>Simpan ke Galeri</span>
          </button>
        </div>
      </div>
    </div>

    <!-- Payment Screen -->
    <div v-else-if="screen === 'payment'" class="flex flex-col h-full">
      <div class="px-4 pt-4 pb-3 flex items-center gap-3 flex-shrink-0">
        <button @click="screen = 'preview'" class="btn-back">
          <span class="material-symbols-outlined text-[18px]">arrow_back</span>
        </button>
        <div>
          <h2 class="text-sm font-bold text-primary">Pembayaran</h2>
          <p class="text-[10px] text-on-surface-variant">Langkah terakhir</p>
        </div>
      </div>

      <div class="flex-1 overflow-y-auto px-4 pb-4">
        <!-- Invoice Card -->
        <div class="glass-card p-5 mb-5">
          <div class="flex items-center justify-between mb-4 pb-4 border-b border-surface-container-high/70">
            <div>
              <span class="text-[10px] text-on-surface-variant block">Nomor Sesi</span>
              <span class="text-xs font-mono font-bold text-primary">{{ sessionId }}</span>
            </div>
            <div class="text-right">
              <span class="text-[10px] text-on-surface-variant block">Status</span>
              <span class="text-xs font-bold text-amber-600">Menunggu Bayar</span>
            </div>
          </div>

          <div class="space-y-2 text-xs mb-4">
            <div class="flex justify-between items-center">
              <span class="text-on-surface-variant">{{ sessionPackage }}</span>
              <span class="font-semibold text-primary">{{ formatRupiah(paymentData?.amount_idr || 50000) }}</span>
            </div>
            <div class="flex justify-between items-center">
              <span class="text-on-surface-variant">Biaya Dekorasi Digital</span>
              <span class="text-emerald-700 font-semibold">Gratis</span>
            </div>
          </div>

          <div class="flex justify-between items-center pt-3 border-t border-surface-container-high/70">
            <span class="text-sm font-bold text-primary">Total</span>
            <span class="text-lg font-bold text-secondary">{{ formatRupiah(paymentData?.amount_idr || 50000) }}</span>
          </div>
        </div>

        <!-- QRIS Code -->
        <div class="glass-card p-5 mb-5 text-center">
          <div class="flex items-center justify-center gap-2 mb-4">
            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
            <span class="text-xs font-bold text-emerald-700">Scan QRIS ini untuk bayar</span>
          </div>
          <div class="p-3 bg-white rounded-2xl inline-block mb-3 shadow-soft-sm">
            <img
              v-if="paymentQrUrl"
              :src="paymentQrUrl"
              alt="QRIS"
              class="w-44 h-44"
            />
            <span v-else class="text-xs text-on-surface-variant">Menyiapkan tagihan…</span>
          </div>
          <p class="text-[10px] text-on-surface-variant">Gunakan GoPay, OVO, Dana, ShopeePay,<br/>atau Mobile Banking apa saja</p>

          <!-- Timer countdown -->
          <div class="flex items-center justify-center gap-2 mt-4 px-3 py-2 rounded-full bg-amber-50 border border-amber-200 w-fit mx-auto">
            <span class="material-symbols-outlined text-[16px] text-amber-600">timer</span>
            <span class="text-xs font-mono font-bold text-amber-700">{{ paymentTimer }}</span>
            <span class="text-xs text-amber-600">sisa waktu</span>
          </div>
        </div>

        <!-- Confirm Button (demo) -->
        <button
          @click="confirmPayment"
          class="w-full py-4 rounded-full font-bold text-sm text-white flex items-center justify-center gap-2 transition-all active:scale-95 shadow-soft-md"
          style="background: linear-gradient(135deg, #059669, #10b981)"
        >
          <span class="material-symbols-outlined text-[20px]">verified</span>
          <span>Konfirmasi Pembayaran Berhasil</span>
        </button>
        <p class="text-[10px] text-on-surface-variant/60 text-center mt-2">*Tombol ini untuk simulasi demo</p>
      </div>
    </div>

    <!-- Success Screen -->
    <div v-else-if="screen === 'success'" class="screen-center px-6 text-center">
      <!-- Confetti-like animation blobs -->
      <div class="success-blob-1"></div>
      <div class="success-blob-2"></div>

      <div class="text-6xl mb-3 relative z-10 animate-bounce">🎉</div>
      <div class="w-16 h-16 rounded-full bg-emerald-100 border border-emerald-300 flex items-center justify-center mx-auto mb-5 relative z-10">
        <span class="material-symbols-outlined text-emerald-600 text-[30px]">check_circle</span>
      </div>
      <h2 class="text-2xl font-bold text-primary mb-2 relative z-10">Pembayaran Lunas!</h2>
      <p class="text-sm text-on-surface-variant mb-6 relative z-10">Foto sedang dicetak di booth.<br/>Silakan ambil di baki printer 🖨️</p>

      <!-- Receipt -->
      <div class="glass-card p-5 mb-5 text-left w-full relative z-10">
        <div class="flex items-center gap-2 mb-4">
          <span class="material-symbols-outlined text-secondary text-[18px]">receipt_long</span>
          <span class="text-xs font-bold text-primary">Struk Pembayaran</span>
        </div>
        <div class="space-y-2.5 text-xs">
          <div class="flex justify-between items-center">
            <span class="text-on-surface-variant">ID Sesi</span>
            <span class="text-primary font-mono font-bold">{{ sessionId }}</span>
          </div>
          <div class="flex justify-between items-center">
            <span class="text-on-surface-variant">Paket</span>
            <span class="text-primary font-semibold">{{ sessionPackage }}</span>
          </div>
          <div class="flex justify-between items-center">
            <span class="text-on-surface-variant">Total Dibayar</span>
            <span class="text-emerald-700 font-bold">{{ formatRupiah(paymentData?.amount_idr || 50000) }}</span>
          </div>
          <div class="flex justify-between items-center">
            <span class="text-on-surface-variant">Waktu</span>
            <span class="text-primary">{{ currentTime }}</span>
          </div>
          <div class="flex justify-between items-center">
            <span class="text-on-surface-variant">Status</span>
            <span class="text-emerald-700 font-bold">LUNAS ✓</span>
          </div>
        </div>
      </div>

      <!-- Print progress -->
      <div class="glass-card p-4 mb-5 w-full relative z-10">
        <div class="flex justify-between items-center text-xs mb-2">
          <div class="flex items-center gap-2">
            <span class="material-symbols-outlined text-[16px] text-secondary animate-spin">sync</span>
            <span class="text-primary font-semibold">Sedang Mencetak...</span>
          </div>
          <span class="text-on-surface-variant font-mono">{{ printProgress }}%</span>
        </div>
        <div class="w-full h-2 rounded-full bg-surface-container overflow-hidden">
          <div
            class="h-full rounded-full transition-all duration-500"
            style="background: linear-gradient(90deg, #5854a6, #7c3aed, #a855f7)"
            :style="{ width: printProgress + '%' }"
          ></div>
        </div>
        <p v-if="printProgress >= 100" class="text-xs text-emerald-700 font-bold mt-2">✨ Cetak selesai! Ambil di baki printer.</p>
      </div>

      <div class="space-y-2 w-full relative z-10">
        <button @click="downloadStrip" class="btn-primary w-full">
          <span class="material-symbols-outlined text-[18px]">download</span>
          <span>Simpan Foto Digital</span>
        </button>
        <button @click="shareStrip" class="btn-secondary w-full">
          <span class="material-symbols-outlined text-[18px]">share</span>
          <span>Bagikan ke Media Sosial</span>
        </button>
        <button @click="screen = 'welcome'" class="btn-ghost w-full mt-2">
          <span>Sesi Baru</span>
        </button>
      </div>
    </div>

  </div>
  </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRoute } from 'vue-router'
import { clientApi } from '@/api/clientApi'
import { formatRupiah } from '@/composables/usePhotobooth'

const route = useRoute()

const sessionToken = computed(() => typeof route.query.share_token === 'string' ? route.query.share_token.trim() : '')
const sessionId = ref('')
const sessionPackage = ref(route.query.package || 'Paket Standard')
const paymentData = ref(null)
const paymentQrUrl = computed(() => {
  const value = paymentData.value?.qr_string || paymentData.value?.qr_url || paymentData.value?.invoice_ref
  if (!value) return ''
  return `https://api.qrserver.com/v1/create-qr-code/?size=200x200&data=${encodeURIComponent(value)}`
})

// Screen flow
const screen = ref('welcome') // welcome → privacy → editor → preview → payment → success
const privacyAgreed = ref(false)

function goToEditor() {
  if (privacyAgreed.value) screen.value = 'editor'
}

// Editor state
const activeTab = ref('stiker')
const editorTabs = [
  { key: 'stiker', label: 'Stiker', icon: 'mood' },
  { key: 'frame',  label: 'Frame',  icon: 'palette' },
  { key: 'filter', label: 'Filter', icon: 'auto_fix_high' },
  { key: 'teks',   label: 'Teks',   icon: 'title' },
  { key: 'gambar', label: 'Ornamen',icon: 'interests' },
]

const photos = ref([])

function mapPhotoUrls(items) {
  if (!Array.isArray(items)) return []
  return items
    .map(item => typeof item === 'string' ? item : (item?.raw_photo_url || item?.url || item?.thumbnail_url || ''))
    .filter(Boolean)
}

async function loadSessionPhotos() {
  if (!sessionToken.value) return

  const response = await clientApi.getSession(sessionToken.value)
  const detail = response?.data || null
  sessionId.value = detail?.session_number
    ? `ANGKASA-${String(detail.session_number).padStart(4, '0')}`
    : detail?._id || sessionToken.value.slice(0, 8).toUpperCase()
  photos.value = mapPhotoUrls(detail?.photos)

  if (detail?.preset_snapshot?.name && !route.query.package) {
    sessionPackage.value = detail.preset_snapshot.name
  }
  if (detail?.decoration_data?.frameColor && !route.query.frameColor) {
    selectedFrame.value = detail.decoration_data.frameColor
  }
}

// ---- STIKER (Koleksi Emoticon Populer Lucu Sesuai Referensi) ----
const stickerCategories = [
  {
    name: 'Emoji Lucu',
    list: [
      '😂', '😍', '😎', '😭', '🤩',
      '😆', '😅', '⭐', '😇', '😘',
      '😋', '😝', '🤔', '😡', '😫',
      '🎉', '💖', '🔥', '🚀', '🎯'
    ]
  },
  {
    name: 'Emoji Kertas',
    list: [
      '🫨', '🫠', '😶‍🌫️', '😑', '🙄',
      '😤', '🤬', '😬', '🥴', '🤪',
      '😵‍💫', '🥵', '🤯', '🫡', '🤐',
      '🫢', '🫣', '🫥', '😶', '🥹',
      '😮‍💨', '🤥', '🫤', '😒', '🙃'
    ]
  },
  {
    name: 'Ekspresi Seru',
    list: ['🤣', '🥰', '🥳', '🥺', '😜', '🤤', '🤠', '🤭', '🤫', '🧐', '🤯', '🥵']
  },
  {
    name: 'Hati & Cinta',
    list: ['❤️', '💕', '💞', '💓', '💗', '💖', '💘', '💝', '💟', '💌', '🫶', '💋']
  },
  {
    name: 'Spesial & Pesta',
    list: ['✨', '🌟', '💫', '🎉', '🎊', '🎈', '🎀', '🌸', '👑', '💎', '🍿', '🍰']
  }
]
const activeStickerCat = ref('Emoji Lucu')
const currentStickerList = computed(() =>
  stickerCategories.find(c => c.name === activeStickerCat.value)?.list || []
)

// ---- STIKER INTERAKTIF ----
const selectedStickerToPlace = ref(null)  // stiker yang dipilih, siap ditempel
const draggedStickerIdx = ref(null)        // stiker yang sedang di-drag

const placedStickers = ref([])

// Pilih stiker dari grid — masuk ke mode "tap-to-place"
function selectStickerToPlace(emoji) {
  selectedStickerToPlace.value = emoji
}

// Ketuk foto di preview → tempatkan stiker di posisi klik
function placeStickerOnPhoto(event, photoIdx) {
  if (!selectedStickerToPlace.value) return
  const rect = event.currentTarget.getBoundingClientRect()
  const x = ((event.clientX - rect.left) / rect.width) * 100
  const y = ((event.clientY - rect.top) / rect.height) * 100
  placedStickers.value.push({
    id: Date.now(),
    emoji: selectedStickerToPlace.value,
    photoIdx,
    x: Math.max(10, Math.min(90, x)),
    y: Math.max(10, Math.min(90, y)),
    size: 22,
    rotation: 0,
  })
  // Reset pilihan agar user bisa pilih lagi atau tempatkan lagi
}

// Drag stiker yang sudah dipasang untuk reposisi
function startDragSticker(event, idx) {
  event.stopPropagation()
  draggedStickerIdx.value = idx
}

function onDragStickerMove(event, photoIdx) {
  if (draggedStickerIdx.value === null) return
  const rect = event.currentTarget.getBoundingClientRect()
  const clientX = event.touches ? event.touches[0].clientX : event.clientX
  const clientY = event.touches ? event.touches[0].clientY : event.clientY
  const x = ((clientX - rect.left) / rect.width) * 100
  const y = ((clientY - rect.top) / rect.height) * 100
  const stk = placedStickers.value[draggedStickerIdx.value]
  if (stk && stk.photoIdx === photoIdx) {
    stk.x = Math.max(5, Math.min(95, x))
    stk.y = Math.max(5, Math.min(95, y))
  }
}

function stopDragSticker() {
  draggedStickerIdx.value = null
}

function removeSticker(idx) {
  placedStickers.value.splice(idx, 1)
}

function addStickerRandom(emoji) {
  const photoIdx = Math.floor(Math.random() * photos.value.length)
  placedStickers.value.push({
    id: Date.now(),
    emoji,
    photoIdx,
    x: 15 + Math.random() * 70,
    y: 15 + Math.random() * 70,
    size: 20 + Math.floor(Math.random() * 8),
    rotation: -15 + Math.random() * 30,
  })
}

// ---- THEME TEMPLATES & FRAMES DARI KIOSK ----
const themeTemplates = [
  {
    id: 'T01',
    name: 'Hachiware Cat',
    category: 'Cute Character',
    bg: '#6ba3be',
    dark: false,
    borderColor: '#4d839e',
    tag: 'hachiware 🐾',
    stickers: ['🐱', '🎀', '✨', '🐾', '⭐', '🤍'],
    caption: 'Hachiware Blue Dream'
  },
  {
    id: 'T02',
    name: 'Sweet Ribbon Pink',
    category: 'Coquette Floral',
    bg: '#fce7f3',
    dark: false,
    borderColor: '#f472b6',
    tag: 'sweet ribbon 🎀',
    stickers: ['🎀', '🌸', '💖', '🩰', '🍰', '✨'],
    caption: 'Lovely Memories'
  },
  {
    id: 'T03',
    name: 'Y2K Cyber Chrome',
    category: 'Trendy Y2K',
    bg: '#1a102f',
    dark: true,
    borderColor: '#aba7ff',
    tag: 'CYBER★STAR',
    stickers: ['⭐', '💫', '🔥', '💿', '🛸', '✨'],
    caption: 'ANGKASA Y2K CLUB'
  },
  {
    id: 'T04',
    name: 'Daisy Meadow Mint',
    category: 'Pastel Garden',
    bg: '#d1fae5',
    dark: false,
    borderColor: '#34d399',
    tag: 'daisy spring 🌼',
    stickers: ['🌼', '🍀', '🌈', '🦋', '🌷', '✨'],
    caption: 'Sunny Sunshine'
  },
  {
    id: 'T05',
    name: 'Midnight Ethereal',
    category: 'Modern Dark',
    bg: '#0a0714',
    dark: true,
    borderColor: '#7c3aed',
    tag: 'ANGKASA STUDIO',
    stickers: ['✨', '🌙', '🌌', '💫', '💎', '🤍'],
    caption: 'Midnight Classic'
  },
  {
    id: 'T06',
    name: 'Classic White Clean',
    category: 'Minimal Clean',
    bg: '#ffffff',
    dark: false,
    borderColor: '#e2e2e4',
    tag: 'ANGKASA 2026',
    stickers: ['✨', '📸', '🎞️', '🖤', '⭐', '🤍'],
    caption: 'Timeless Monocle'
  }
]

const initialThemeId = route.query.themeId || 'T01'
const matchedTheme = themeTemplates.find(t => t.id === initialThemeId) || themeTemplates[0]
const selectedTheme = ref(matchedTheme)

// ---- FRAME ----
const frames = [
  { name: 'Cosmos', hex: '#0a0714', dark: true },
  { name: 'Midnight', hex: '#0f172a', dark: true },
  { name: 'Deep Purple', hex: '#1e1040', dark: true },
  { name: 'Rose Dark', hex: '#1a0a12', dark: true },
  { name: 'Putih', hex: '#ffffff', dark: false },
  { name: 'Lavender', hex: '#f1ebff', dark: false },
  { name: 'Blush Pink', hex: '#fce7f3', dark: false },
  { name: 'Sky Blue', hex: '#e0f2fe', dark: false },
  { name: 'Mint', hex: '#d1fae5', dark: false },
  { name: 'Cream', hex: '#fef3c7', dark: false },
  { name: 'Peach', hex: '#ffedd5', dark: false },
  { name: 'Lilac', hex: '#ede9fe', dark: false },
]
const selectedFrame = ref(route.query.frameColor || matchedTheme.bg || '#0a0714')
const isDarkFrame = computed(() => selectedTheme.value?.dark ?? (frames.find(f => f.hex === selectedFrame.value)?.dark ?? true))
const currentFrameName = computed(() => selectedTheme.value?.name || frames.find(f => f.hex === selectedFrame.value)?.name || 'Custom')

function applyTheme(tpl) {
  selectedTheme.value = tpl
  selectedFrame.value = tpl.bg
}

const patterns = [
  { name: 'none', label: 'Polos' },
  { name: 'dots', label: 'Titik-titik' },
  { name: 'lines', label: 'Garis' },
  { name: 'stars', label: 'Bintang' },
]
const selectedPattern = ref('none')

// ---- FILTER ----
const filters = [
  { name: 'Normal',    value: 'none' },
  { name: 'Vivid',     value: 'saturate(1.9) contrast(1.1)' },
  { name: 'Vintage',   value: 'sepia(0.55) contrast(1.1) brightness(0.9)' },
  { name: 'Cool',      value: 'hue-rotate(30deg) saturate(1.3)' },
  { name: 'Warm',      value: 'sepia(0.3) saturate(1.5) brightness(1.05)' },
  { name: 'B&W',       value: 'grayscale(1) contrast(1.25)' },
  { name: 'Dreamy',    value: 'brightness(1.1) contrast(0.85) saturate(1.4) blur(0.4px)' },
  { name: 'Moody',     value: 'brightness(0.82) contrast(1.35) saturate(0.75)' },
  { name: 'Cinematic', value: 'contrast(1.2) saturate(0.65) brightness(0.88) sepia(0.18)' },
]
const selectedFilter = ref('none')
const currentFilterName = computed(() => filters.find(f => f.value === selectedFilter.value)?.name || 'Custom')

// ---- TEKS ----
const stripText = ref('')
const textOnPhoto = ref('')
const textTargetPhoto = ref(0)
const textColor = ref('#ffffff')
const textBg = ref('rgba(0,0,0,0.45)')
const textColors = [
  { val: '#ffffff' }, { val: '#fbbf24' }, { val: '#f472b6' },
  { val: '#34d399' }, { val: '#60a5fa' }, { val: '#000000' },
]
const textPresets = ['Wisuda 2026 🎓', 'Best Friends ✨', 'Love You 💖', 'Weekend Vibes 🌈', 'Family Day 👨‍👩‍👧']

// ---- ORNAMEN/GAMBAR ----
const decorImages = [
  { name: 'Bunga Sakura', preview: '🌸' },
  { name: 'Bintang Jatuh', preview: '🌠' },
  { name: 'Mahkota', preview: '👑' },
  { name: 'Hati Melayang', preview: '💝' },
  { name: 'Balon', preview: '🎈' },
  { name: 'Kembang Api', preview: '🎆' },
  { name: 'Pita', preview: '🎀' },
  { name: 'Berlian', preview: '💎' },
  { name: 'Pelangi', preview: '🌈' },
]
function addDecorImage(img) {
  addSticker(img.preview)
}

// ---- PAYMENT ----
const paymentSeconds = ref(5 * 60)
const paymentTimer = computed(() => {
  const m = Math.floor(paymentSeconds.value / 60)
  const s = paymentSeconds.value % 60
  return `${String(m).padStart(2, '0')}:${String(s).padStart(2, '0')}`
})
let paymentInterval = null

const printProgress = ref(0)
let printInterval = null

const currentTime = ref(new Date().toLocaleString('id-ID'))

async function startPayment() {
  if (!sessionToken.value) {
    alert('Sesi tidak ditemukan. Buka kembali tautan dari kiosk.')
    return
  }

  try {
    await clientApi.saveDecoration(sessionToken.value, {
      themeId: selectedTheme.value?.id,
      frameColor: selectedFrame.value,
      filter: selectedFilter.value,
      text: textOnPhoto.value,
      pattern: selectedPattern.value,
      stickers: placedStickers.value,
      photos: photos.value
    })

    const response = await clientApi.charge(sessionToken.value, 'QRIS')
    paymentData.value = response?.data || null
    paymentSeconds.value = 5 * 60
    screen.value = 'payment'
  } catch (e) {
    console.warn('Failed to start payment:', e)
    alert(e?.message || 'Gagal membuat tagihan. Coba lagi.')
  }
}

async function confirmPayment() {
  if (!sessionToken.value) {
    alert('Sesi tidak ditemukan. Buka kembali tautan dari kiosk.')
    return
  }

  try {
    await clientApi.confirmPayment(sessionToken.value)
  } catch (e) {
    console.warn('Failed to confirm payment:', e)
    alert(e?.message || 'Gagal mengonfirmasi pembayaran.')
    return
  }

  screen.value = 'success'
  printProgress.value = 10
  printInterval = setInterval(() => {
    if (printProgress.value < 100) {
      printProgress.value = Math.min(100, printProgress.value + 15)
    } else {
      clearInterval(printInterval)
    }
  }, 500)
}

function downloadStrip() {
  if (!photos.value.length) return
  const link = document.createElement('a')
  link.href = photos.value[0]
  link.download = `angkasa-${sessionId.value}-${Date.now()}.jpg`
  link.click()
}

function shareStrip() {
  if (navigator.share) {
    navigator.share({
      title: 'Foto dari Angkasa Photobooth',
      text: 'Lihat hasil fotonya! 📸✨',
      url: window.location.href,
    }).catch(() => {})
  } else {
    navigator.clipboard?.writeText(window.location.href)
    alert('Link disalin! Bagikan ke temanmu.')
  }
}

// Prevent double tap to zoom & pinch zoom on mobile browser (iOS / Android)
let lastTouchEnd = 0
const handleTouchStart = (e) => {
  if (e.touches && e.touches.length > 1) {
    e.preventDefault()
  }
}
const handleTouchMove = (e) => {
  if (e.touches && e.touches.length > 1) {
    e.preventDefault()
  }
}
const handleTouchEnd = (e) => {
  const now = Date.now()
  if (now - lastTouchEnd <= 300) {
    e.preventDefault()
  }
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

  try {
    await loadSessionPhotos()
  } catch (e) {
    console.warn('Could not fetch session photos from API:', e)
  }

  paymentInterval = setInterval(() => {
    if (paymentSeconds.value > 0) paymentSeconds.value--
  }, 1000)
})
onUnmounted(() => {
  window.removeEventListener('touchstart', handleTouchStart)
  window.removeEventListener('touchmove', handleTouchMove)
  window.removeEventListener('touchend', handleTouchEnd)
  window.removeEventListener('gesturestart', preventGesture)
  window.removeEventListener('gesturechange', preventGesture)
  window.removeEventListener('gestureend', preventGesture)
  clearInterval(paymentInterval)
  clearInterval(printInterval)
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

@media (max-width: 640px) {
  .mobile-shell {
    max-width: 100%;
    width: 100%;
  }
}

.blob {
  position: absolute;
  border-radius: 50%;
  pointer-events: none;
  filter: blur(80px);
  z-index: 0;
}
.blob-1 {
  width: 280px; height: 280px;
  background: rgba(171, 167, 255, 0.35);
  top: -80px; left: -80px;
}
.blob-2 {
  width: 240px; height: 240px;
  background: rgba(230, 222, 255, 0.45);
  bottom: 60px; right: -60px;
}
.success-blob-1 {
  position: absolute; width: 200px; height: 200px; border-radius: 50%;
  background: rgba(16, 185, 129, 0.15); filter: blur(60px);
  top: -40px; right: -40px; pointer-events: none;
}
.success-blob-2 {
  position: absolute; width: 180px; height: 180px; border-radius: 50%;
  background: rgba(168, 85, 247, 0.15); filter: blur(60px);
  bottom: 80px; left: -40px; pointer-events: none;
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
.screen-scroll {
  flex: 1;
  overflow-y: auto;
  position: relative;
  z-index: 1;
}

.glass-card {
  background: #ffffff;
  border: 1px solid rgba(0, 0, 0, 0.08);
  border-radius: 24px;
  width: 100%;
  box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
}

.dot-active {
  display: inline-block;
  width: 7px; height: 7px;
  border-radius: 50%;
  background: #10b981;
  animation: pulse 2s ease infinite;
}
@keyframes pulse {
  0%, 100% { opacity: 1; transform: scale(1); }
  50% { opacity: 0.7; transform: scale(1.2); }
}

.icon-badge {
  width: 56px; height: 56px;
  border-radius: 20px;
  background: rgba(88, 84, 166, 0.15);
  border: 1px solid rgba(88, 84, 166, 0.25);
  display: flex; align-items: center; justify-content: center;
}

.btn-primary {
  display: flex; align-items: center; justify-content: center; gap: 8px;
  padding: 14px 20px;
  border-radius: 9999px;
  font-weight: 700; font-size: 13px;
  color: #ffffff;
  background: #2a2545;
  border: none; cursor: pointer;
  transition: all 0.15s;
  box-shadow: 0 4px 15px rgba(42, 37, 69, 0.25);
}
.btn-primary:active { transform: scale(0.97); }

.btn-secondary {
  display: flex; align-items: center; justify-content: center; gap: 8px;
  padding: 12px 20px;
  border-radius: 9999px;
  font-weight: 600; font-size: 13px;
  color: #1a1c1d;
  background: #e3dfff;
  border: 1px solid rgba(0,0,0,0.06);
  cursor: pointer; transition: all 0.15s;
}
.btn-secondary:active { transform: scale(0.97); }

.btn-ghost {
  display: flex; align-items: center; justify-content: center; gap: 8px;
  padding: 10px 20px;
  border-radius: 9999px;
  font-weight: 600; font-size: 12px;
  color: #79767e;
  background: transparent; border: none;
  cursor: pointer; transition: all 0.15s;
}

.btn-back {
  display: flex; align-items: center; gap: 6px;
  padding: 8px 14px;
  border-radius: 9999px;
  font-size: 12px; font-weight: 600;
  color: #1a1c1d;
  background: #eeeef0;
  border: 1px solid rgba(0,0,0,0.06);
  cursor: pointer;
}

.input-field {
  width: 100%;
  padding: 12px 16px;
  border-radius: 16px;
  background: #f3f3f5;
  border: 1px solid #e2e2e4;
  color: #1a1c1d;
  font-size: 13px;
  outline: none;
  transition: border-color 0.2s;
}
.input-field:focus { border-color: #5854a6; }
.input-field::placeholder { color: #79767e; }

.no-scrollbar::-webkit-scrollbar { display: none; }
.no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }
</style>
