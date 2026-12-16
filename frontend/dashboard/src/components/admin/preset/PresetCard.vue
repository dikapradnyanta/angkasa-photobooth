<template>
  <article
    class="adm-card p-lg shadow-soft-lg flex flex-col justify-between gap-lg"
    @click="$emit('close-menu')"
  >
    <div class="flex flex-col gap-md">
      <div class="flex items-center justify-between gap-sm">
        <span class="w-11 h-11 rounded-full bg-surface-container-low border border-rule text-secondary flex items-center justify-center overflow-hidden shrink-0">
          <img
            v-if="item.thumbnail"
            :src="item.thumbnail"
            :alt="item.name"
            loading="lazy"
            decoding="async"
            class="w-full h-full object-cover"
          />
          <span v-else class="material-symbols-outlined text-[20px]" aria-hidden="true">{{ icon }}</span>
        </span>
        <span
          class="inline-flex items-center gap-2xs px-sm py-2xs rounded-full text-xs shrink-0"
          :class="item.active
            ? 'bg-success-container text-on-success-container'
            : 'bg-surface-container border border-rule text-on-surface-variant'"
        >
          <span
            v-if="item.active"
            class="w-1.5 h-1.5 rounded-full bg-success shrink-0"
            aria-hidden="true"
          ></span>
          {{ item.active ? 'Aktif' : 'Nonaktif' }}
        </span>
      </div>

      <div class="flex flex-col gap-2xs">
        <div class="flex items-center gap-xs adm-meta">
          <span class="font-medium text-on-surface">{{ item.category || 'Photostrip' }}</span>
          <span>·</span>
          <span>{{ item.poses }} Pose</span>
        </div>
        <h3 class="adm-title line-clamp-1">{{ item.name }}</h3>
        <p class="adm-meta line-clamp-2">
          {{ item.description || 'Paket preset photobooth dengan tata letak cetak dan frame khusus.' }}
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-xs">
        <span class="px-sm py-2xs rounded-sm bg-surface-container-low border border-rule adm-meta">{{ item.poses }} Foto</span>
        <span class="px-sm py-2xs rounded-sm bg-surface-container-low border border-rule adm-meta">{{ item.prints }} Cetak</span>
      </div>
    </div>

    <div class="pt-md border-t border-rule flex items-center justify-between gap-md">
      <div class="flex flex-col">
        <span class="adm-title tabular-nums block leading-tight whitespace-nowrap">{{ formatRupiah(item.price) }}</span>
        <span class="adm-meta">per sesi</span>
      </div>
      <div class="flex items-center gap-xs">
        <button
          type="button"
          @click="$emit('edit', item)"
          class="inline-flex items-center justify-center gap-2xs min-h-10 px-md py-xs rounded-md bg-primary-container text-on-primary-container hover:bg-primary text-xs font-medium transition-colors duration-micro flex-1"
        >
          <span class="material-symbols-outlined text-[16px]" aria-hidden="true">edit</span>
          Ubah Preset
        </button>
        <div class="relative">
          <button
            type="button"
            @click.stop="$emit('toggle-menu', item.id)"
            class="inline-flex items-center justify-center w-10 h-10 rounded-md bg-surface-container-low border border-rule text-on-surface hover:bg-paper-2 transition-colors duration-micro"
            title="Opsi lainnya"
            aria-label="Opsi lainnya"
          >
            <span class="material-symbols-outlined text-[18px]" aria-hidden="true">more_vert</span>
          </button>
          <div
            v-if="menuOpen"
            class="absolute right-0 bottom-11 z-20 w-40 rounded-sm bg-surface-container-lowest border border-rule shadow-soft-lg p-2xs"
          >
            <button
              type="button"
              @click.stop="$emit('duplicate')"
              :disabled="isSaving"
              class="w-full px-sm py-xs rounded-2xs text-left text-xs font-medium text-on-surface hover:bg-surface-container disabled:opacity-50"
            >
              Duplikat
            </button>
            <button
              type="button"
              @click.stop="$emit('toggle-active')"
              :disabled="isSaving"
              class="w-full px-sm py-xs rounded-2xs text-left text-xs font-medium text-on-surface hover:bg-surface-container disabled:opacity-50"
            >
              {{ item.active ? 'Nonaktifkan' : 'Aktifkan' }}
            </button>
            <button
              type="button"
              @click.stop="$emit('delete')"
              :disabled="isSaving"
              class="w-full px-sm py-xs rounded-2xs text-left text-xs font-medium text-error hover:bg-error-container disabled:opacity-50"
            >
              Hapus
            </button>
          </div>
        </div>
      </div>
    </div>
  </article>
</template>

<script setup>
import { formatRupiah } from '@/composables/usePhotobooth'

defineProps({
  item: { type: Object, required: true },
  icon: { type: String, default: 'view_column' },
  menuOpen: { type: Boolean, default: false },
  isSaving: { type: Boolean, default: false },
})

defineEmits(['edit', 'toggle-menu', 'close-menu', 'duplicate', 'toggle-active', 'delete'])
</script>
