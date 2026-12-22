<template>
  <div class="min-h-screen flex flex-col justify-between bg-surface">
    <Navbar />

    <main class="flex-1">
      <Transition name="fade" mode="out-in">

        <!-- ================= 1. BERANDA (HERO) ================= -->
        <section
          v-if="activeLandingTab === 'beranda'"
          key="beranda"
          class="w-full max-w-[1440px] mx-auto px-lg lg:px-2xl py-2xl flex items-center"
        >
          <div class="w-full grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
            <!-- Left: headline, subcopy, CTA -->
            <div class="lg:col-span-4 flex flex-col items-start gap-6">
              <h1 class="text-display-mobile lg:text-display text-on-surface text-balance">
                Abaikan momen, <span class="text-secondary">dekorasi sesukamu.</span>
              </h1>
              <p class="text-lead text-on-surface-variant max-w-prose text-pretty">
                Foto studio dari booth, dihias dari ponsel, cetak 4R instan.
              </p>

              <div class="flex items-center gap-3 pt-1">
                <a
                  :href="boothUrl"
                  class="inline-flex items-center justify-center gap-2 min-h-12 px-6 py-2 rounded-full bg-primary-container text-on-primary-container shadow-[0_8px_24px_rgba(21,16,47,0.14)] hover:bg-primary active:scale-[0.98] transition-all duration-micro"
                >
                  <span class="text-sm font-medium">Mulai sesi di booth</span>
                </a>
                <button
                  type="button"
                  @click="switchTab('cara-kerja')"
                  aria-label="Lihat cara kerja"
                  class="inline-flex items-center justify-center w-12 h-12 rounded-full bg-surface-container-lowest border border-rule text-on-surface shadow-[0_4px_16px_rgba(21,16,47,0.06)] hover:bg-paper-2 active:scale-[0.98] transition-all duration-micro"
                >
                  <span class="material-symbols-outlined text-[20px]" aria-hidden="true">play_arrow</span>
                </button>
              </div>
            </div>

            <!-- Center: photostrip on a soft disc -->
            <div class="lg:col-span-5 flex items-center justify-center py-4">
              <div class="relative flex items-center justify-center w-[320px] h-[320px] sm:w-[400px] sm:h-[400px] rounded-full bg-surface-container-lowest shadow-[0_24px_64px_rgba(21,16,47,0.05)]">
                <figure class="relative z-10 w-52 sm:w-56 bg-surface-container-lowest border border-rule rounded-sm p-2 shadow-[0_28px_60px_rgba(21,16,47,0.16)]">
                  <div class="aspect-[2/3] rounded-2xs overflow-hidden bg-paper-2">
                    <img :src="imgStrip1" alt="Contoh hasil photostrip Angkasa Photobooth" class="w-full h-full object-cover" decoding="async" />
                  </div>
                </figure>
              </div>
            </div>

            <!-- Right: feature highlights -->
            <div class="lg:col-span-3 flex flex-col gap-10 lg:pl-6">
              <div v-for="feature in features" :key="feature.title" class="flex flex-col gap-1">
                <h2 class="text-title text-on-surface">{{ feature.title }}</h2>
                <p class="text-sm text-on-surface-variant">{{ feature.desc }}</p>
              </div>
            </div>
          </div>
        </section>


        <!-- ================= 2. CARA KERJA ================= -->
        <section
          v-else-if="activeLandingTab === 'cara-kerja'"
          key="cara-kerja"
          class="w-full max-w-[1440px] mx-auto px-lg lg:px-2xl py-xl flex flex-col gap-16"
        >
          <div class="max-w-2xl mx-auto text-center flex flex-col items-center gap-3">
            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-surface-container-lowest border border-rule text-on-surface-variant text-xs font-medium">
              Cara Kerja
            </span>
            <h1 class="text-display-mobile lg:text-display text-on-surface text-balance">
              Empat langkah mudah <span class="text-secondary">dalam satu sesi.</span>
            </h1>
          </div>

          <section aria-label="Empat langkah sesi" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-6 lg:gap-10 py-4">
            <article v-for="step in steps" :key="step.title" class="flex flex-col gap-4">
              <div class="aspect-[4/3] rounded-card overflow-hidden bg-paper-2 shadow-[0_8px_24px_rgba(21,16,47,0.06)]">
                <img :src="step.image" :alt="step.alt" class="w-full h-full object-cover" loading="lazy" decoding="async" />
              </div>
              <div class="flex flex-col gap-1">
                <span class="text-xs text-secondary font-semibold tabular-nums">{{ step.no }}</span>
                <h2 class="text-title text-on-surface">{{ step.title }}</h2>
                <p class="text-sm text-on-surface-variant text-pretty">{{ step.desc }}</p>
              </div>
            </article>
          </section>
        </section>


        <!-- ================= 3. PAKET & HARGA ================= -->
        <section
          v-else-if="activeLandingTab === 'paket'"
          key="paket"
          class="w-full max-w-[1440px] mx-auto px-lg lg:px-2xl py-xl flex flex-col gap-16"
        >
          <div class="max-w-2xl mx-auto text-center flex flex-col items-center gap-3">
            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-surface-container-lowest border border-rule text-on-surface-variant text-xs font-medium">
              Paket &amp; Harga
            </span>
            <h1 class="text-display-mobile lg:text-display text-on-surface text-balance">
              Skema harga transparan <span class="text-secondary">untuk setiap skala booth.</span>
            </h1>
          </div>

          <section class="grid grid-cols-1 md:grid-cols-3 gap-6">
            <article
              v-for="tier in pricingTiers"
              :key="tier.name"
              class="rounded-card p-10 flex flex-col gap-6 border border-rule"
              :class="tier.featured
                ? 'bg-surface-container-lowest md:py-16 shadow-[0_20px_50px_rgba(21,16,47,0.09)]'
                : 'bg-surface-container-lowest/80 shadow-[0_8px_24px_rgba(21,16,47,0.04)]'"
            >
              <div class="flex flex-col gap-3">
                <h2 class="text-title text-on-surface">{{ tier.name }}</h2>
                <div class="flex items-baseline gap-1">
                  <span class="text-[28px] font-bold leading-none tracking-[-0.02em] text-on-surface tabular-nums">{{ tier.price }}</span>
                  <span class="text-sm text-on-surface-variant">{{ tier.period }}</span>
                </div>
                <p class="text-sm text-on-surface-variant text-pretty">{{ tier.desc }}</p>
              </div>

              <router-link
                to="/admin/daftar"
                class="w-full inline-flex items-center justify-center min-h-12 px-6 py-2 rounded-full text-sm transition-colors duration-micro"
                :class="tier.featured
                  ? 'bg-primary-container text-on-primary-container shadow-[0_8px_24px_rgba(21,16,47,0.14)] hover:bg-primary'
                  : 'bg-surface-container-lowest border border-rule text-on-surface hover:bg-paper-2'"
              >
                {{ tier.cta }}
              </router-link>

              <div class="flex flex-col gap-2 pt-4 border-t border-rule">
                <span class="text-xs text-on-surface-variant uppercase tracking-wider">{{ tier.scope }}</span>
                <ul class="flex flex-col gap-2 text-sm text-on-surface-variant">
                  <li v-for="item in tier.features" :key="item.text" class="flex items-center gap-2">
                    <span class="material-symbols-outlined text-[16px]" aria-hidden="true">{{ item.icon }}</span>
                    <span>{{ item.text }}</span>
                  </li>
                </ul>
              </div>
            </article>
          </section>
        </section>


        <!-- ================= 4. GALERI ================= -->
        <section
          v-else-if="activeLandingTab === 'galeri'"
          key="galeri"
          class="w-full max-w-[1440px] mx-auto px-lg lg:px-2xl py-xl flex flex-col gap-10"
        >
          <GaleriShowcase />
        </section>


        <!-- ================= 5. FAQ ================= -->
        <section
          v-else-if="activeLandingTab === 'faq'"
          key="faq"
          class="w-full max-w-[920px] mx-auto px-lg py-xl flex flex-col gap-xl"
        >
          <div class="flex flex-col gap-3">
            <h1 class="text-display-mobile lg:text-display text-on-surface text-balance">
              Pertanyaan yang <span class="text-secondary">sering ditanyakan.</span>
            </h1>
            <p class="text-lead text-on-surface-variant text-pretty">
              Semua informasi tentang sesi foto, dekorasi di ponsel, pembayaran QRIS, dan masa simpan file cloud.
            </p>
          </div>

          <section class="flex flex-col gap-4">
            <details
              v-for="(faq, i) in faqs"
              :key="i"
              class="group bg-surface-container-lowest border border-rule rounded-card p-6 shadow-[0_4px_16px_rgba(42,37,69,0.04)]"
              :open="i === 0"
            >
              <summary class="flex items-center justify-between gap-4 cursor-pointer list-none text-title text-on-surface">
                <span>{{ faq.q }}</span>
                <span class="material-symbols-outlined text-[20px] text-secondary transition-transform duration-micro group-open:rotate-180" aria-hidden="true">expand_more</span>
              </summary>
              <p class="text-sm text-on-surface-variant mt-3 max-w-prose text-pretty">
                {{ faq.a }}
              </p>
            </details>
          </section>
        </section>

      </Transition>
    </main>

    <Footer />
  </div>
</template>

<script setup>
import { onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import Navbar from '@/components/Navbar.vue'
import Footer from '@/components/Footer.vue'
import GaleriShowcase from '@/components/landing/GaleriShowcase.vue'
import { activeLandingTab } from '@/composables/usePhotobooth'
import { appUrl, stripTrailingSlash } from '@/config/urls'

import imgStep1Pose from '@/assets/landing/step-1-pose.jpg'
import imgStep2Qr from '@/assets/landing/step-2-qr.jpg'
import imgStep3Decor from '@/assets/landing/step-3-decor.jpg'
import imgStep4Print from '@/assets/landing/step-4-print.jpg'

const route = useRoute()
const router = useRouter()
const boothUrl = stripTrailingSlash(import.meta.env.VITE_BOOTH_URL || appUrl('booth'))

const features = [
  { title: 'Pilih Paket & Pose', desc: 'Strip klasik atau grid 2×2.' },
  { title: 'Dekorasi Real-Time', desc: 'Stiker & teks langsung dari ponsel.' },
  { title: 'Cetak Instan 4R', desc: 'QRIS otomatis, selesai 12 detik.' }
]

const steps = [
  {
    no: '01',
    title: 'Pilih & Berpose',
    desc: 'Sentuh layar kiosk, pilih Strip Klasik atau Grid 2×2, lalu ikuti hitungan kamera.',
    image: imgStep1Pose,
    alt: 'Dua orang berpose di bilik photobooth'
  },
  {
    no: '02',
    title: 'Pindai QR',
    desc: 'Sesi langsung terbuka di browser ponselmu tanpa perlu menginstal aplikasi.',
    image: imgStep2Qr,
    alt: 'Layar kiosk menampilkan kode QR untuk dipindai dari ponsel'
  },
  {
    no: '03',
    title: 'Hias di Ponsel',
    desc: 'Pilih warna frame, tempel stiker, dan tulis catatan singkat dari ponsel sendiri.',
    image: imgStep3Decor,
    alt: 'Memilih dan menghias foto langsung dari ponsel'
  },
  {
    no: '04',
    title: 'Bayar & Cetak',
    desc: 'Selesaikan pembayaran QRIS, ambil cetak 4R dari kiosk, dan unduh file HD.',
    image: imgStep4Print,
    alt: 'Hasil cetak photostrip yang siap dibawa pulang'
  }
]

const pricingTiers = [
  {
    name: 'Bayar Per Transaksi',
    price: '8%',
    period: '/ transaksi sukses',
    desc: 'Tanpa biaya bulanan. Cocok untuk event atau booth yang baru mulai.',
    cta: 'Daftar Gratis',
    scope: 'Semua fitur, 1 kiosk',
    featured: false,
    features: [
      { icon: 'photo_camera', text: 'Akses penuh kiosk & editor HP tamu' },
      { icon: 'qr_code_2', text: 'QRIS otomatis & cetak 4R instan' },
      { icon: 'palette', text: 'Unggah frame, stiker & branding sendiri' },
      { icon: 'analytics', text: 'Laporan omzet & riwayat sesi real-time' },
      { icon: 'print', text: 'Cetak ulang foto & ekspor rekap harian' }
    ]
  },
  {
    name: 'Langganan Studio',
    price: 'Rp 100.000',
    period: '/ bulan',
    desc: 'Tanpa komisi. Lebih hemat jika lebih dari 50 sesi per bulan.',
    cta: 'Pilih Langganan',
    scope: 'Semua fitur, 1 kiosk',
    featured: true,
    features: [
      { icon: 'photo_camera', text: 'Akses penuh kiosk & editor HP tamu' },
      { icon: 'qr_code_2', text: 'QRIS otomatis & cetak 4R instan' },
      { icon: 'palette', text: 'Unggah frame, stiker & branding sendiri' },
      { icon: 'analytics', text: 'Laporan omzet & riwayat sesi real-time' },
      { icon: 'print', text: 'Cetak ulang foto & ekspor rekap harian' }
    ]
  },
  {
    name: 'Mitra & Multi-Booth',
    price: 'Custom',
    period: '/ kesepakatan',
    desc: 'Dirancang untuk operator multi-lokasi atau agensi event dengan kebutuhan khusus.',
    cta: 'Konsultasi Tim Kami',
    scope: 'Untuk skala besar',
    featured: false,
    features: [
      { icon: 'storefront', text: 'Kelola banyak unit booth dalam satu akun' },
      { icon: 'account_balance', text: 'Skema pembayaran & penagihan khusus' },
      { icon: 'support_agent', text: 'Dukungan teknis prioritas setiap hari' }
    ]
  }
]

const faqs = [
  {
    q: 'Apakah saya perlu menginstal aplikasi untuk menghias foto?',
    a: 'Tidak perlu. Cukup pindai QR code di layar kiosk menggunakan kamera ponselmu, lalu editor dekorasi akan langsung terbuka di browser.'
  },
  {
    q: 'Berapa lama foto tersimpan di cloud?',
    a: 'Photostrip hasil akhir dan foto asli per pose tersimpan aman secara privat selama 24 jam sebelum dihapus otomatis oleh sistem.'
  },
  {
    q: 'Metode pembayaran apa saja yang didukung?',
    a: 'Pembayaran mendukung QRIS Midtrans (GoPay, OVO, DANA, ShopeePay, dan seluruh mobile banking) serta verifikasi otomatis dalam hitungan detik.'
  },
  {
    q: 'Bagaimana jika kertas printer habis saat mencetak?',
    a: 'Operator studio memantau sisa kertas DNP 4R secara real-time dan dapat melakukan cetak ulang tanpa biaya tambahan dari halaman Riwayat Sesi.'
  }
]

onMounted(() => {
  if (route.query.tab) {
    activeLandingTab.value = route.query.tab
  }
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
</script>
