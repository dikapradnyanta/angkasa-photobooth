<template>
  <section class="adm-card p-xl shadow-soft-sm flex flex-col gap-lg">
    <div class="flex flex-wrap items-center justify-between gap-md">
      <div class="flex flex-col gap-3xs">
        <h2 class="adm-title">Identitas &amp; Lokasi Booth</h2>
        <p class="text-sm text-on-surface-variant">Informasi unit bilik dan konfigurasi penempatan yang tampil di layar kiosk.</p>
      </div>

      <button
        type="button"
        @click="$emit('toggle-edit')"
        class="inline-flex items-center gap-xs min-h-10 px-md py-xs rounded-full text-sm transition-colors"
        :class="isEditing ? 'bg-primary-container text-on-primary-container hover:bg-primary' : 'bg-surface border border-rule text-on-surface hover:bg-paper-2'"
      >
        <span class="material-symbols-outlined text-[16px]" aria-hidden="true">{{ isEditing ? 'check' : 'edit' }}</span>
        <span>{{ isEditing ? 'Simpan Perubahan' : 'Ubah Informasi' }}</span>
      </button>
    </div>

    <!-- Tiles: tampilan display, edit inline -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-md">
      <!-- Tile 1: ID Booth Unit -->
      <div class="rounded-md bg-surface-container-low/70 border border-rule p-md flex items-start justify-between gap-md">
        <div class="flex items-start gap-md min-w-0">
          <span class="w-10 h-10 rounded-md bg-surface-container text-on-surface-variant flex items-center justify-center shrink-0">
            <span class="material-symbols-outlined text-[20px]" aria-hidden="true">qr_code_2</span>
          </span>
          <div class="min-w-0">
            <span class="block adm-meta">ID Booth Unit</span>
            <span class="block text-sm font-semibold text-on-surface tabular-nums mt-3xs">{{ kioskStatus.boothId }}</span>
            <span class="block adm-meta mt-3xs">Pengenal unik terminal di sistem</span>
          </div>
        </div>
        <span class="inline-flex items-center gap-2xs px-sm py-2xs rounded-full bg-surface-container-lowest border border-rule adm-meta shrink-0">
          <span class="material-symbols-outlined text-[14px]" aria-hidden="true">lock</span>
          <span>Terkunci</span>
        </span>
      </div>

      <!-- Tile 2: Nama Booth -->
      <div class="rounded-md bg-surface-container-low/70 border border-rule p-md flex items-start gap-md">
        <span class="w-10 h-10 rounded-md bg-secondary-fixed text-secondary flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-[20px]" aria-hidden="true">storefront</span>
        </span>
        <div class="flex-1 min-w-0">
          <span class="block adm-meta">Nama Booth</span>
          <span v-if="!isEditing" class="block text-sm font-semibold text-on-surface mt-3xs">{{ kioskStatus.boothName }}</span>
          <input
            v-else
            id="edit-booth-name"
            v-model="editForm.boothName"
            type="text"
            placeholder="Contoh: AngkasaBooth Grand Atrium"
            class="mt-2xs w-full min-h-10 rounded-sm border border-rule bg-surface-container-lowest px-sm py-2xs text-sm text-on-surface focus:border-focus focus-visible:ring-2 focus-visible:ring-primary focus:outline-none"
          />
          <span class="block adm-meta mt-3xs">Label nama bilik yang tampil di layar kiosk</span>
        </div>
      </div>

      <!-- Tile 3: Lokasi Penempatan -->
      <div class="rounded-md bg-surface-container-low/70 border border-rule p-md flex items-start gap-md">
        <span class="w-10 h-10 rounded-md bg-secondary-fixed text-secondary flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-[20px]" aria-hidden="true">location_on</span>
        </span>
        <div class="flex-1 min-w-0">
          <span class="block adm-meta">Lokasi Penempatan</span>
          <span v-if="!isEditing" class="block text-sm font-semibold text-on-surface mt-3xs">{{ kioskStatus.location }}</span>
          <input
            v-else
            id="edit-booth-location"
            v-model="editForm.location"
            type="text"
            placeholder="Contoh: Grand Atrium, Lantai GF"
            class="mt-2xs w-full min-h-10 rounded-sm border border-rule bg-surface-container-lowest px-sm py-2xs text-sm text-on-surface focus:border-focus focus-visible:ring-2 focus-visible:ring-primary focus:outline-none"
          />
          <span class="block adm-meta mt-3xs">Lokasi fisik instalasi unit photobooth</span>
        </div>
      </div>

      <!-- Tile 4: Batas Waktu Idle Kiosk -->
      <div class="rounded-md bg-surface-container-low/70 border border-rule p-md flex items-start gap-md">
        <span class="w-10 h-10 rounded-md bg-secondary-fixed text-secondary flex items-center justify-center shrink-0">
          <span class="material-symbols-outlined text-[20px]" aria-hidden="true">timer</span>
        </span>
        <div class="flex-1 min-w-0">
          <span class="block adm-meta">Batas Waktu Idle Kiosk</span>
          <span v-if="!isEditing" class="block text-sm font-semibold text-on-surface tabular-nums mt-3xs">
            {{ idleLabel(idleMinutes(kioskStatus.screenTimeout)) }}
          </span>
          <select
            v-else
            id="edit-booth-timeout"
            v-model.number="editForm.idleMinutes"
            aria-label="Batas Waktu Idle Kiosk"
            class="mt-2xs w-full min-h-10 rounded-full border border-rule bg-surface-container-low px-md py-xs text-xs font-medium text-on-surface focus:border-focus focus-visible:ring-2 focus-visible:ring-primary focus:outline-none"
          >
            <option v-for="opt in idleOptions" :key="opt" :value="opt">{{ idleLabel(opt) }}</option>
          </select>
          <span class="block adm-meta mt-3xs">Kembali ke layar awal jika tidak ada interaksi</span>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup>
defineProps({
  kioskStatus: { type: Object, required: true },
  isEditing: { type: Boolean, default: false },
  editForm: { type: Object, required: true },
  idleMinutes: { type: Function, required: true },
  idleLabel: { type: Function, required: true },
  idleOptions: { type: Array, default: () => [] },
})

defineEmits(['toggle-edit'])
</script>
