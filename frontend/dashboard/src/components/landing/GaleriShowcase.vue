<template>
  <div class="flex flex-col gap-10">
    <div class="flex flex-col items-center text-center gap-4">
      <h1 class="text-display-mobile lg:text-display text-on-surface text-balance">
        Inspirasi <span class="text-secondary">photostrip &amp; frame.</span>
      </h1>

      <div role="tablist" aria-label="Filter acara" class="flex flex-wrap items-center justify-center gap-2">
        <button
          v-for="f in filters"
          :key="f.id"
          type="button"
          role="tab"
          :aria-selected="filter === f.id"
          class="min-h-10 px-4 py-1 rounded-full text-xs transition-colors duration-micro"
          :class="filter === f.id
            ? 'bg-primary-container text-on-primary-container'
            : 'bg-surface-container-lowest border border-rule text-on-surface-variant hover:bg-paper-2'"
          @click="setFilter(f.id)"
        >
          {{ f.label }}
        </button>
      </div>
    </div>

    <section aria-label="Galeri kartu photostrip" class="flex flex-col items-center gap-6">
      <div
        ref="stage"
        class="relative w-full h-[380px] sm:h-[440px] md:h-[480px] flex items-center justify-center overflow-hidden select-none cursor-grab active:cursor-grabbing"
        @wheel.prevent="onWheel"
        @pointerdown="onPointerDown"
        @pointermove="onPointerMove"
        @pointerup="onPointerUp"
        @pointercancel="onPointerUp"
      >
        <article
          v-for="card in cards"
          :key="card.title"
          class="absolute w-[250px] sm:w-[310px] md:w-[350px] h-[350px] sm:h-[420px] md:h-[460px] rounded-card overflow-hidden bg-paper-2 border border-rule/40 cursor-pointer transition-all duration-500 ease-out"
          :style="cardStyle(card)"
          @click="onCardClick(card)"
        >
          <img :src="card.img" :alt="card.title" class="w-full h-full object-cover" draggable="false" loading="lazy" decoding="async" />
        </article>
      </div>

      <div class="flex items-center justify-center gap-4">
        <button
          type="button"
          aria-label="Kartu sebelumnya"
          class="w-11 h-11 rounded-full bg-surface-container-lowest border border-rule text-on-surface hover:bg-paper-2 active:scale-95 flex items-center justify-center shadow-[0_4px_16px_rgba(42,37,69,0.04)] transition-all duration-micro disabled:opacity-40 disabled:cursor-not-allowed"
          :disabled="activeIndex <= 0"
          @click="step(-1)"
        >
          <span class="material-symbols-outlined text-[20px]" aria-hidden="true">arrow_back</span>
        </button>
        <div class="flex items-center gap-1" aria-label="Indikator kartu">
          <button
            v-for="(card, i) in visibleCards"
            :key="card.title"
            type="button"
            :aria-label="`Kartu ${i + 1}`"
            :aria-current="i === activeIndex ? 'true' : 'false'"
            class="transition-all duration-short"
            :class="i === activeIndex ? 'w-5 h-2 rounded-full bg-primary-container' : 'w-2 h-2 rounded-full bg-rule hover:bg-secondary/60'"
            @click="activeIndex = i"
          ></button>
        </div>
        <button
          type="button"
          aria-label="Kartu berikutnya"
          class="w-11 h-11 rounded-full bg-surface-container-lowest border border-rule text-on-surface hover:bg-paper-2 active:scale-95 flex items-center justify-center shadow-[0_4px_16px_rgba(42,37,69,0.04)] transition-all duration-micro disabled:opacity-40 disabled:cursor-not-allowed"
          :disabled="activeIndex >= visibleCards.length - 1"
          @click="step(1)"
        >
          <span class="material-symbols-outlined text-[20px]" aria-hidden="true">arrow_forward</span>
        </button>
      </div>
    </section>

    <!-- Lightbox -->
    <div
      v-if="lightboxCard"
      class="fixed inset-0 z-50 flex items-center justify-center p-6 bg-on-surface/50 backdrop-blur-xs"
      role="dialog"
      aria-modal="true"
      :aria-labelledby="'lightbox-title'"
      @click.self="lightboxCard = null"
      @keydown.esc="lightboxCard = null"
    >
      <div class="w-full max-w-2xl bg-surface-container-lowest border border-rule rounded-card p-4 shadow-[0_20px_50px_rgba(21,16,47,0.2)] flex flex-col gap-4">
        <div class="flex items-center justify-between px-1">
          <h3 id="lightbox-title" class="text-title text-on-surface">{{ lightboxCard.title }}</h3>
          <button
            type="button"
            aria-label="Tutup pratinjau"
            class="w-10 h-10 rounded-full hover:bg-paper-2 flex items-center justify-center text-on-surface-variant"
            @click="lightboxCard = null"
          >
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">close</span>
          </button>
        </div>
        <div class="rounded-card overflow-hidden bg-paper-2 aspect-[4/3]">
          <img :src="lightboxCard.img" :alt="lightboxCard.title" class="w-full h-full object-cover" decoding="async" />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'

import imgWisuda from '@/assets/landing/wisuda.webp'
import imgWedding from '@/assets/landing/wedding.webp'
import imgEvent from '@/assets/landing/event.webp'
import imgStrip1 from '@/assets/landing/strip-1.webp'
import imgStrip2 from '@/assets/landing/strip-2.webp'
import imgPose1 from '@/assets/landing/pose-1.webp'

const filters = [
  { id: 'all', label: 'Semua' },
  { id: 'wisuda', label: 'Wisuda' },
  { id: 'wedding', label: 'Wedding' },
  { id: 'kampus', label: 'Kampus' }
]

const cards = [
  { category: 'wisuda', title: 'Strip Klasik Wisuda', img: imgWisuda },
  { category: 'wedding', title: 'Grid 2×2 Resepsi', img: imgWedding },
  { category: 'kampus', title: 'Wide Polaroid Event', img: imgEvent },
  { category: 'wisuda', title: 'Photostrip Pastel', img: imgStrip1 },
  { category: 'wedding', title: 'Kolase Studio', img: imgStrip2 },
  { category: 'kampus', title: 'Pose Kampus Seru', img: imgPose1 }
]

const filter = ref('all')
const activeIndex = ref(0)
const lightboxCard = ref(null)

const visibleCards = computed(() =>
  filter.value === 'all' ? cards : cards.filter((c) => c.category === filter.value)
)

const stage = ref(null)

function setFilter(id) {
  filter.value = id
  activeIndex.value = 0
}

function step(dir) {
  const next = Math.max(0, Math.min(visibleCards.value.length - 1, activeIndex.value + dir))
  if (next === activeIndex.value) return
  activeIndex.value = next
}

function cardStyle(card) {
  const diff = visibleCards.value.indexOf(card) - activeIndex.value
  if (diff === 0) return { transform: 'translateX(0) scale(1)', zIndex: '30', opacity: '1', boxShadow: '0 24px 60px rgba(21,16,47,0.18)' }
  if (diff === -1) return { transform: 'translateX(-62%) scale(0.84)', zIndex: '20', opacity: '0.96', boxShadow: '0 16px 40px rgba(21,16,47,0.12)' }
  if (diff === 1) return { transform: 'translateX(62%) scale(0.84)', zIndex: '20', opacity: '0.96', boxShadow: '0 16px 40px rgba(21,16,47,0.12)' }
  if (diff === -2) return { transform: 'translateX(-115%) scale(0.70)', zIndex: '10', opacity: '0.78', boxShadow: '0 10px 28px rgba(21,16,47,0.08)' }
  if (diff === 2) return { transform: 'translateX(115%) scale(0.70)', zIndex: '10', opacity: '0.78', boxShadow: '0 10px 28px rgba(21,16,47,0.08)' }
  return { transform: 'translateX(0) scale(0.6)', zIndex: '0', opacity: '0', pointerEvents: 'none' }
}

function onCardClick(card) {
  const idx = visibleCards.value.indexOf(card)
  if (idx === -1) return
  if (idx !== activeIndex.value) {
    activeIndex.value = idx
    return
  }
  lightboxCard.value = card
}

// Wheel + drag navigation, mirroring the Stitch prototype behaviour.
let wheelLocked = false
let dragStartX = null
let didDrag = false

function onWheel(event) {
  const delta = Math.abs(event.deltaX) > Math.abs(event.deltaY) ? event.deltaX : event.deltaY
  if (Math.abs(delta) < 8) return
  if (wheelLocked) return
  wheelLocked = true
  step(delta > 0 ? 1 : -1)
  setTimeout(() => { wheelLocked = false }, 240)
}

function onPointerDown(event) {
  dragStartX = event.clientX
  didDrag = false
}

function onPointerMove(event) {
  if (dragStartX === null) return
  if (Math.abs(event.clientX - dragStartX) > 36) {
    didDrag = true
    step(event.clientX - dragStartX < 0 ? 1 : -1)
    dragStartX = null
  }
}

function onPointerUp() {
  dragStartX = null
}
</script>
