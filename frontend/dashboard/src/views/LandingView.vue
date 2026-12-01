<template>
  <div class="min-h-screen bg-surface flex flex-col justify-between">
    <Navbar />

    <!-- Main Content Container with Desktop Sizing -->
    <main class="pt-20 flex-1 flex flex-col justify-center">
      <Transition name="fade" mode="out-in">

        <!-- ================= 1. TAB: BERANDA (HERO VIEW) ================= -->
        <section
          v-if="activeLandingTab === 'beranda'"
          key="beranda"
          class="w-full border-b border-rule/70"
        >
          <div class="max-w-6xl mx-auto px-6 lg:px-12 py-14 lg:py-20 grid grid-cols-1 lg:grid-cols-[1.05fr_0.95fr] gap-12 lg:gap-16 items-center">
            <div>
              <h1 class="text-4xl lg:text-5xl xl:text-6xl font-semibold text-ink tracking-tight leading-[1.06]">
                Abadikan momen,
                <span class="block text-secondary">dekorasi sesukamu.</span>
              </h1>

              <p class="mt-5 text-base lg:text-lg text-muted max-w-md leading-relaxed">
                Foto studio dari booth, dihias dari ponsel, siap cetak 4R dalam satu sesi.
              </p>

              <div class="mt-8 flex flex-wrap items-center gap-3">
                <a
                  :href="boothUrl"
                  class="inline-flex items-center gap-2 px-6 py-3 rounded-full bg-primary-container text-on-primary text-sm font-semibold transition-colors hover:bg-ink"
                >
                  <span>Mulai sesi di booth</span>
                  <span class="material-symbols-outlined text-[18px]">arrow_forward</span>
                </a>

                <button
                  @click="switchTab('cara-kerja')"
                  class="inline-flex items-center px-6 py-3 rounded-full bg-surface-container-lowest text-ink text-sm font-semibold border border-rule hover:bg-surface-container-low transition-colors cursor-pointer"
                >
                  Lihat cara kerja
                </button>
              </div>

              <ul class="mt-10 flex flex-wrap gap-x-8 gap-y-3 text-sm text-muted">
                <li class="flex items-center gap-2">
                  <span class="material-symbols-outlined text-[18px] text-secondary">print</span>
                  <span>Cetak DNP 4R</span>
                </li>
                <li class="flex items-center gap-2">
                  <span class="material-symbols-outlined text-[18px] text-secondary">palette</span>
                  <span>Dekorasi stiker</span>
                </li>
                <li class="flex items-center gap-2">
                  <span class="material-symbols-outlined text-[18px] text-secondary">download</span>
                  <span>Unduh resolusi tinggi</span>
                </li>
              </ul>
            </div>

            <!-- Session ticket: what one session actually contains -->
            <div class="rounded-3xl border border-rule bg-surface-container-lowest shadow-card p-6 sm:p-8">
              <div class="flex items-baseline justify-between gap-4 border-b border-rule pb-4">
                <span class="text-sm font-semibold text-ink">Satu sesi</span>
                <span class="text-xs text-muted">sekitar 5 menit</span>
              </div>

              <ol class="mt-5 space-y-4">
                <li v-for="(step, idx) in steps" :key="step.title" class="flex gap-4">
                  <span class="mt-0.5 w-6 h-6 rounded-full border border-rule text-[11px] font-semibold text-muted flex items-center justify-center shrink-0">
                    {{ idx + 1 }}
                  </span>
                  <div>
                    <p class="text-sm font-semibold text-ink">{{ step.title }}</p>
                    <p class="text-xs text-muted mt-0.5 leading-relaxed">{{ step.highlight }}</p>
                  </div>
                </li>
              </ol>

              <div class="mt-6 pt-4 border-t border-rule flex items-center gap-4 text-xs text-muted">
                <span>3 pose</span>
                <span class="w-px h-3 bg-rule"></span>
                <span>2 strip</span>
                <span class="w-px h-3 bg-rule"></span>
                <span>cetak 4R</span>
              </div>
            </div>
          </div>
        </section>


        <!-- ================= 2. TAB: CARA KERJA (DEDICATED DESKTOP VIEW) ================= -->
        <section
          v-else-if="activeLandingTab === 'cara-kerja'"
          key="cara-kerja"
          class="w-full px-6 lg:px-12 py-12 flex flex-col justify-center min-h-[calc(100dvh-80px)]"
        >
          <div class="max-w-6xl mx-auto w-full">
            <div class="text-center max-w-2xl mx-auto mb-12">
              <h2 class="text-3xl lg:text-4xl font-light text-primary">Mudah, menyenangkan, dan instan</h2>
              <p class="text-xs lg:text-sm text-on-surface-variant mt-2 leading-relaxed">
                Nikmati 4 langkah sederhana dari mengambil pose terbaik sampai memegang hasil cetak fisik berkualitas studio.
              </p>
            </div>

            <!-- 4 Steps Sized for Desktop Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-12">
              <div
                v-for="(step, idx) in steps"
                :key="idx"
                class="p-6 rounded-3xl bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm hover:shadow-soft-lg hover:border-secondary transition-colors group flex flex-col justify-between"
              >
                <div>
                  <div class="w-12 h-12 rounded-2xl bg-secondary-fixed/50 text-secondary flex items-center justify-center font-bold text-lg mb-5 transition-transform">
                    <span class="material-symbols-outlined text-[24px]">{{ step.icon }}</span>
                  </div>
                  <span class="text-[11px] font-bold text-secondary block mb-1">Langkah 0{{ idx + 1 }}</span>
                  <h3 class="text-base font-bold text-primary mb-2">{{ step.title }}</h3>
                  <p class="text-xs text-on-surface-variant leading-relaxed">{{ step.desc }}</p>
                </div>

                <div class="mt-6 pt-4 border-t border-surface-container-high/40 flex items-center justify-between text-[11px] text-secondary font-semibold">
                  <span>{{ step.highlight }}</span>
                  <span class="material-symbols-outlined text-[16px]">check_circle</span>
                </div>
              </div>
            </div>

            <!-- Navigation Controls between Views -->
            <div class="flex items-center justify-between pt-6 border-t border-surface-container-high/60">
              <button
                @click="switchTab('beranda')"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-surface-container-low hover:bg-surface-container text-xs font-semibold text-primary transition-colors cursor-pointer whitespace-nowrap"
              >
                <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                <span>Kembali ke Beranda</span>
              </button>

              <button
                @click="switchTab('paket')"
                class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-primary-container text-on-primary text-xs font-bold shadow-soft-sm hover:shadow-soft-md transition-colors cursor-pointer whitespace-nowrap"
              >
                <span>Lihat Paket Foto & Harga</span>
                <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
              </button>
            </div>
          </div>
        </section>


        <!-- ================= 3. TAB: PAKET & HARGA (DEDICATED DESKTOP VIEW) ================= -->
        <section
          v-else-if="activeLandingTab === 'paket'"
          key="paket"
          class="w-full px-6 lg:px-12 py-12 flex flex-col justify-center min-h-[calc(100dvh-80px)]"
        >
          <div class="max-w-6xl mx-auto w-full">
            <div class="text-center max-w-2xl mx-auto mb-10">
              <h2 class="text-3xl lg:text-4xl font-light text-primary">Pilih paket foto favoritmu</h2>
              <p class="text-xs lg:text-sm text-on-surface-variant mt-2 leading-relaxed">
                Semua paket sudah termasuk cetak fisik kertas foto DNP anti-luntur dan tautan unduh resolusi tinggi.
              </p>
            </div>

            <div v-if="presetState === 'loading'" class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-12">
              <div v-for="i in 4" :key="i" class="h-80 rounded-3xl bg-surface-container-low"></div>
            </div>

            <div v-else-if="presetState === 'error'" class="p-10 rounded-3xl bg-surface-container-lowest border border-error/30 text-center mb-12">
              <span class="material-symbols-outlined text-4xl text-error mb-2">cloud_off</span>
              <h3 class="text-sm font-bold text-primary mb-1">Paket belum dapat dimuat</h3>
              <p class="text-xs text-on-surface-variant mb-4">{{ presetError }}</p>
              <button
                @click="loadPresets"
                class="px-5 py-2 rounded-full bg-primary-container text-on-primary text-xs font-bold cursor-pointer"
              >
                Coba Lagi
              </button>
            </div>

            <div v-else-if="presetState === 'empty' || !visiblePresets.length" class="p-10 rounded-3xl bg-surface-container-lowest border border-dashed border-surface-container-high text-center mb-12">
              <span class="material-symbols-outlined text-4xl text-outline mb-2">inbox</span>
              <h3 class="text-sm font-bold text-primary mb-1">Belum Ada Paket Tersedia</h3>
              <p class="text-xs text-on-surface-variant">Paket foto akan muncul setelah tersedia di server.</p>
            </div>

            <div v-else class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-12">
              <div
                v-for="item in visiblePresets"
                :key="item.id"
                class="rounded-3xl bg-surface-container-lowest border p-5 flex flex-col justify-between shadow-soft-sm hover:shadow-soft-lg transition-colors"
                :class="item.badge === 'Paling Populer' ? 'border-secondary/60 ring-2 ring-secondary/20 relative' : 'border-surface-container-high/70'"
              >
                <div>
                  <div class="flex items-center justify-between mb-3">
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-secondary-fixed text-on-secondary-fixed">
                      {{ item.badge }}
                    </span>
                    <span class="text-[11px] text-on-surface-variant font-medium">{{ item.poses }} Pose</span>
                  </div>

                  <div class="w-full h-32 rounded-2xl overflow-hidden mb-3.5 bg-surface-container flex items-center justify-center">
                    <img v-if="item.previewImage" :src="item.previewImage" :alt="item.name" class="w-full h-full object-cover" />
                    <span v-else class="material-symbols-outlined text-4xl text-secondary">photo_camera</span>
                  </div>

                  <h3 class="text-sm font-bold text-primary mb-1">{{ item.name }}</h3>
                  <p class="text-[11px] text-on-surface-variant mb-3 leading-relaxed line-clamp-2">{{ item.description }}</p>

                  <div class="mb-4">
                    <span class="text-xl font-bold text-primary">{{ formatRupiah(item.price) }}</span>
                    <span class="text-[11px] text-on-surface-variant"> / sesi</span>
                  </div>

                  <ul class="space-y-1.5 mb-5">
                    <li v-for="tag in item.tags" :key="tag" class="text-[11px] text-on-surface-variant flex items-center gap-2">
                      <span class="material-symbols-outlined text-secondary text-[14px]">check_circle</span>
                      <span>{{ tag }}</span>
                    </li>
                  </ul>
                </div>

                <a
                  :href="boothUrl"
                  class="w-full py-2.5 rounded-full text-center text-xs font-semibold transition-colors"
                  :class="item.badge === 'Paling Populer' ? 'bg-primary-container text-on-primary hover:shadow-soft-md' : 'bg-surface-container-low hover:bg-surface-container text-primary border border-surface-container-high/60'"
                >
                  Pilih di Kiosk
                </a>
              </div>
            </div>

            <!-- Navigation Controls -->
            <div class="flex items-center justify-between pt-6 border-t border-surface-container-high/60">
              <button
                @click="switchTab('cara-kerja')"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-surface-container-low hover:bg-surface-container text-xs font-semibold text-primary transition-colors cursor-pointer whitespace-nowrap"
              >
                <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                <span>Kembali ke Cara Kerja</span>
              </button>

              <button
                @click="switchTab('galeri')"
                class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-primary-container text-on-primary text-xs font-bold shadow-soft-sm hover:shadow-soft-md transition-colors cursor-pointer whitespace-nowrap"
              >
                <span>Lihat Galeri Kualitas Studio</span>
                <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
              </button>
            </div>
          </div>
        </section>


        <!-- ================= 4. TAB: GALERI & FITUR STUDIO ================= -->
        <section
          v-else-if="activeLandingTab === 'galeri'"
          key="galeri"
          class="w-full px-6 lg:px-12 py-12 flex flex-col justify-center min-h-[calc(100dvh-80px)]"
        >
          <div class="max-w-6xl mx-auto w-full">
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-12 items-center mb-10">
              <div>
                <h2 class="text-3xl lg:text-4xl font-light text-primary mb-6 leading-tight">
                  Teknologi photobooth berstandar profesional
                </h2>
                <div class="space-y-4">
                  <div class="flex items-start gap-4 p-4 rounded-2xl bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm">
                    <div class="w-10 h-10 rounded-xl bg-secondary-fixed/60 text-secondary flex items-center justify-center shrink-0">
                      <span class="material-symbols-outlined text-[20px]">camera</span>
                    </div>
                    <div>
                      <h4 class="text-sm font-bold text-primary">Kamera Studio Canon 4K</h4>
                      <p class="text-xs text-on-surface-variant mt-0.5">Sensor besar dengan ring light lembut menghasilkan warna kulit alami dan tajam.</p>
                    </div>
                  </div>

                  <div class="flex items-start gap-4 p-4 rounded-2xl bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm">
                    <div class="w-10 h-10 rounded-xl bg-primary-fixed/60 text-primary flex items-center justify-center shrink-0">
                      <span class="material-symbols-outlined text-[20px]">print</span>
                    </div>
                    <div>
                      <h4 class="text-sm font-bold text-primary">Printer Dye-Sublimation DNP Cepat</h4>
                      <p class="text-xs text-on-surface-variant mt-0.5">Cetak kering seketika dalam 12 detik, tahan air, tidak pudar hingga bertahun-tahun.</p>
                    </div>
                  </div>

                  <div class="flex items-start gap-4 p-4 rounded-2xl bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm">
                    <div class="w-10 h-10 rounded-xl bg-secondary-container/40 text-on-secondary-container flex items-center justify-center shrink-0">
                      <span class="material-symbols-outlined text-[20px]">cloud_sync</span>
                    </div>
                    <div>
                      <h4 class="text-sm font-bold text-primary">Live Webhook & Cloud Sync</h4>
                      <p class="text-xs text-on-surface-variant mt-0.5">QR instan menghubungkan smartphone untuk dekorasi stiker realtime dan unduhan file.</p>
                    </div>
                  </div>
                </div>
              </div>

              <!-- Spec sheet instead of stand-in photography -->
              <dl class="rounded-3xl border border-rule bg-surface-container-lowest shadow-card p-6 sm:p-8 text-sm">
                <div class="flex items-baseline justify-between gap-6 py-3 border-b border-rule">
                  <dt class="text-muted">Kamera</dt>
                  <dd class="text-ink font-medium text-right">Canon 4K · ring light</dd>
                </div>
                <div class="flex items-baseline justify-between gap-6 py-3 border-b border-rule">
                  <dt class="text-muted">Printer</dt>
                  <dd class="text-ink font-medium text-right">DNP dye-sublimation · 12 detik</dd>
                </div>
                <div class="flex items-baseline justify-between gap-6 py-3 border-b border-rule">
                  <dt class="text-muted">Hasil cetak</dt>
                  <dd class="text-ink font-medium text-right">4R · tahan air, anti-luntur</dd>
                </div>
                <div class="flex items-baseline justify-between gap-6 py-3">
                  <dt class="text-muted">Unduhan</dt>
                  <dd class="text-ink font-medium text-right">Resolusi tinggi via QR</dd>
                </div>
              </dl>
            </div>

            <!-- Navigation Controls -->
            <div class="flex items-center justify-between pt-6 border-t border-surface-container-high/60">
              <button
                @click="switchTab('paket')"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-surface-container-low hover:bg-surface-container text-xs font-semibold text-primary transition-colors cursor-pointer whitespace-nowrap"
              >
                <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                <span>Kembali ke Paket Foto</span>
              </button>

              <button
                @click="switchTab('faq')"
                class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-primary-container text-on-primary text-xs font-bold shadow-soft-sm hover:shadow-soft-md transition-colors cursor-pointer whitespace-nowrap"
              >
                <span>Lihat Tanya Jawab (FAQ)</span>
                <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
              </button>
            </div>
          </div>
        </section>


        <!-- ================= 5. TAB: FAQ (BANTUAN) ================= -->
        <section
          v-else-if="activeLandingTab === 'faq'"
          key="faq"
          class="w-full px-6 lg:px-12 py-12 flex flex-col justify-center min-h-[calc(100dvh-80px)]"
        >
          <div class="max-w-4xl mx-auto w-full">
            <div class="text-center mb-10">
              <h2 class="text-3xl lg:text-4xl font-light text-primary">Pertanyaan yang sering diajukan</h2>
            </div>

            <div class="space-y-3.5 mb-10">
              <div
                v-for="(faq, i) in faqs"
                :key="i"
                class="p-5 rounded-3xl bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm cursor-pointer transition-colors hover:border-secondary/60"
                @click="toggleFaq(i)"
              >
                <div class="flex items-center justify-between">
                  <h4 class="text-xs lg:text-sm font-bold text-primary">{{ faq.q }}</h4>
                  <span class="material-symbols-outlined text-secondary transition-transform duration-200" :class="{ 'rotate-180': activeFaq === i }">
                    expand_more
                  </span>
                </div>
                <p v-if="activeFaq === i" class="text-xs text-on-surface-variant mt-3 leading-relaxed border-t border-surface-container-high/40 pt-3">
                  {{ faq.a }}
                </p>
              </div>
            </div>

            <!-- Final CTA Card -->
            <div class="rounded-3xl bg-ink text-on-primary p-8 text-center shadow-card mb-8">
              <h3 class="text-xl lg:text-2xl font-semibold tracking-tight mb-2 text-on-primary">
                Siap abadikan momen spesialmu?
              </h3>
              <p class="text-sm text-on-primary/70 max-w-lg mx-auto mb-6 leading-relaxed">
                Kunjungi booth Angkasa di Grand Atrium atau coba layar photobooth langsung di browser.
              </p>
              <div class="flex flex-wrap items-center justify-center gap-3">
                <a
                  :href="boothUrl"
                  class="px-6 py-2.5 rounded-full bg-secondary text-on-secondary font-semibold text-xs hover:bg-secondary/90 transition-colors"
                >
                  Buka layar kiosk
                </a>
                <router-link
                  to="/admin/ringkasan"
                  class="px-6 py-2.5 rounded-full bg-on-primary/10 hover:bg-on-primary/20 text-on-primary font-semibold text-xs border border-on-primary/20 transition-colors"
                >
                  Dashboard admin
                </router-link>
              </div>
            </div>

            <!-- Navigation Controls -->
            <div class="flex items-center justify-between pt-6 border-t border-surface-container-high/60">
              <button
                @click="switchTab('galeri')"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-surface-container-low hover:bg-surface-container text-xs font-semibold text-primary transition-colors cursor-pointer whitespace-nowrap"
              >
                <span class="material-symbols-outlined text-[16px]">arrow_back</span>
                <span>Kembali ke Galeri</span>
              </button>

              <button
                @click="switchTab('beranda')"
                class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-surface-container hover:bg-surface-container-high text-primary text-xs font-semibold transition-colors cursor-pointer"
              >
                <span>Ke Beranda Awal</span>
                <span class="material-symbols-outlined text-[16px]">home</span>
              </button>
            </div>
          </div>
        </section>

      </Transition>
    </main>

    <Footer />
  </div>
</template>

<script setup>
import { ref, computed, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import Navbar from '@/components/Navbar.vue'
import Footer from '@/components/Footer.vue'
import {
  presets,
  presetState,
  presetError,
  loadPresets,
  formatRupiah,
  activeLandingTab
} from '@/composables/usePhotobooth'
import { appUrl, stripTrailingSlash } from '@/config/urls'

const route = useRoute()
const router = useRouter()
const boothUrl = stripTrailingSlash(import.meta.env.VITE_BOOTH_URL || appUrl('booth'))

const visiblePresets = computed(() => presets.value.filter(item => item.active))

onMounted(() => {
  if (route.query.tab) {
    activeLandingTab.value = route.query.tab
  }
  loadPresets()
})

watch(() => route.query.tab, (newTab) => {
  if (newTab) {
    activeLandingTab.value = newTab
  }
})

function switchTab(tabId) {
  activeLandingTab.value = tabId
  router.replace({ query: { tab: tabId } })
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

const steps = [
  { icon: 'touch_app', title: 'Pilih Paket & Pose', desc: 'Sentuh layar kiosk untuk memilih preset favorit dan bersiap untuk countdown pose kamera.', highlight: 'Preset Fleksibel' },
  { icon: 'qr_code_scanner', title: 'Pindai QR Ponsel', desc: 'Pindai barcode unik di layar booth untuk menyambungkan fotomu langsung ke smartphone.', highlight: 'Bebas Antre' },
  { icon: 'draw', title: 'Dekorasi Real-Time', desc: 'Tambahkan stiker lucu, frame unik, dan tanda tangan digital bebas dari genggamanmu.', highlight: 'Puluhan Aset Lucu' },
  { icon: 'payments', title: 'Bayar & Cetak Instan', desc: 'Selesaikan transaksi dengan QRIS, hasil cetak fisik keluar dalam 12 detik!', highlight: 'Cetak Cepat 12 Detik' }
]

const activeFaq = ref(0)
function toggleFaq(index) {
  activeFaq.value = activeFaq.value === index ? -1 : index
}

const faqs = [
  {
    q: 'Bagaimana cara menghubungkan ponsel ke photobooth?',
    a: 'Setelah sesi foto selesai di booth, layar kiosk akan menampilkan QR Code unik. Cukup gunakan kamera ponsel untuk memindai QR tersebut, dan kanvas fotomu akan langsung terbuka di browser ponselmu tanpa perlu mengunduh aplikasi tambahan.'
  },
  {
    q: 'Metode pembayaran apa saja yang didukung?',
    a: 'Kami menerima seluruh pembayaran digital berbasis QRIS (GoPay, OVO, Dana, ShopeePay, BCA, Mandiri, BRI, BNI) serta kartu debit/kredit di mesin booth.'
  },
  {
    q: 'Berapa lama hasil cetak fisik keluar?',
    a: 'Printer DNP Dye-Sublimation kami mencetak foto berkecepatan tinggi dalam waktu kurang lebih 12 detik per lembar cetakan dengan kualitas tahan luntur hingga bertahun-tahun.'
  },
  {
    q: 'Apakah saya mendapatkan file digital berkualitas HD?',
    a: 'Ya! Setelah sesi selesai, kamu dapat langsung mengunduh foto digital beresolusi penuh melalui tautan yang tersimpan di ponselmu.'
  }
]
</script>
