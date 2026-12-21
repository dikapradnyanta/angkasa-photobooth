<template>
  <article class="adm-card p-sm shadow-soft-sm flex flex-col gap-sm">
    <div class="relative aspect-[3/4] rounded-sm bg-surface-container-low overflow-hidden flex items-center justify-center p-xs">
      <img
        v-if="item.thumbnail"
        :src="item.thumbnail"
        :alt="item.name"
        width="4"
        height="3"
        loading="lazy"
        decoding="async"
        class="w-full h-full object-contain rounded-2xs"
      />
      <span
        class="absolute top-2 left-2 px-sm py-2xs rounded-full text-xs font-medium"
        :class="item.active ? 'bg-success-container text-on-success-container' : 'bg-surface-container text-on-surface-variant'"
      >
        {{ item.active ? 'Aktif' : 'Nonaktif' }}
      </span>
    </div>

    <div class="px-2xs">
      <h3 class="text-sm text-on-surface font-semibold leading-snug truncate">{{ item.name }}</h3>
      <p class="adm-meta truncate mt-2xs tabular-nums">{{ meta }}</p>
    </div>

    <div class="flex items-center gap-xs pt-xs border-t border-rule">
      <button
        type="button"
        @click="$emit('toggle', item)"
        :disabled="isSaving"
        class="flex-1 min-h-10 px-md py-xs rounded-full text-xs font-medium transition-colors duration-micro disabled:opacity-50"
        :class="item.active
          ? 'bg-surface-container-low hover:bg-paper-2 text-on-surface'
          : 'bg-secondary-fixed hover:bg-secondary-fixed/80 text-secondary'"
      >
        {{ item.active ? 'Nonaktifkan' : 'Aktifkan' }}
      </button>
      <button
        type="button"
        @click="$emit('delete', item)"
        :disabled="isSaving"
        :aria-label="`Hapus ${item.name}`"
        class="w-10 h-10 rounded-full bg-error-container/50 text-on-error-container hover:bg-error-container flex items-center justify-center shrink-0 transition-colors duration-micro disabled:opacity-50"
      >
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">delete</span>
      </button>
    </div>
  </article>
</template>

<script setup>
defineProps({
  item: { type: Object, required: true },
  meta: { type: String, default: '' },
  isSaving: { type: Boolean, default: false },
})

defineEmits(['toggle', 'delete'])
</script>
