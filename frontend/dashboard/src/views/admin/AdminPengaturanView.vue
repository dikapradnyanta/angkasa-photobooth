<template>
  <AdminLayout title="Pengaturan Kiosk & Sistem">
    <div class="flex flex-col gap-lg w-full max-w-[1040px]">
      <!-- Segmented Tabs -->
      <div role="tablist" aria-label="Tab Pengaturan" class="inline-flex items-center gap-2xs p-2xs rounded-full bg-surface-container-lowest border border-rule w-fit">
        <button
          type="button"
          role="tab"
          :aria-selected="activeTab === 'booth'"
          @click="activeTab = 'booth'"
          class="inline-flex items-center gap-xs min-h-10 px-lg py-xs rounded-full text-sm transition-colors"
          :class="activeTab === 'booth' ? 'bg-primary-container text-on-primary-container' : 'text-on-surface-variant hover:bg-paper-2 hover:text-on-surface'"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">tune</span>
          <span>Konfigurasi Booth</span>
        </button>
        <button
          type="button"
          role="tab"
          :aria-selected="activeTab === 'akun'"
          @click="activeTab = 'akun'"
          class="inline-flex items-center gap-xs min-h-10 px-lg py-xs rounded-full text-sm transition-colors"
          :class="activeTab === 'akun' ? 'bg-primary-container text-on-primary-container' : 'text-on-surface-variant hover:bg-paper-2 hover:text-on-surface'"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">shield_person</span>
          <span>Akun &amp; Keamanan</span>
        </button>
      </div>

      <!-- Loading Skeleton -->
      <div v-if="boothState === 'loading'" class="flex flex-col gap-lg">
        <div class="h-64 rounded-md bg-surface-container-lowest border border-rule"></div>
        <div class="h-48 rounded-md bg-surface-container-lowest border border-rule"></div>
      </div>

      <!-- Error State -->
      <div v-else-if="boothState === 'error'" class="p-xl rounded-md bg-surface-container-lowest border border-error/30 shadow-soft-sm flex flex-col items-center gap-md text-center">
        <span class="material-symbols-outlined text-[40px] text-error" aria-hidden="true">cloud_off</span>
        <h2 class="adm-title">Gagal Memuat Konfigurasi</h2>
        <p class="text-sm text-on-surface-variant">{{ boothError }}</p>
        <button
          type="button"
          @click="loadBoothStatus"
          class="inline-flex items-center gap-xs min-h-10 px-lg py-xs rounded-full bg-primary-container text-on-primary-container text-sm transition-colors"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">refresh</span>
          <span>Coba Muat Ulang</span>
        </button>
      </div>

      <!-- Loaded Content -->
      <template v-else-if="kioskStatus">
        <!-- ============ TAB 1: KONFIGURASI BOOTH ============ -->
        <div v-if="activeTab === 'booth'" class="flex flex-col gap-lg">
          <BoothIdentitySection
            :kiosk-status="kioskStatus"
            :is-editing="isEditingBooth"
            :edit-form="editForm"
            :idle-minutes="idleMinutes"
            :idle-label="idleLabel"
            :idle-options="idleOptions"
            @toggle-edit="isEditingBooth ? saveEditBooth() : startEditBooth()"
          />

          <BoothHardwareSection :kiosk-status="kioskStatus" @reload="loadBoothStatus" />
        </div>

        <!-- ============ TAB 2: AKUN & KEAMANAN ============ -->
        <div v-else class="flex flex-col gap-lg">
          <AccountSection :user="adminAuth.user" />
        </div>
      </template>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref } from 'vue'
import AdminLayout from '@/components/AdminLayout.vue'
import BoothIdentitySection from '@/components/admin/pengaturan/BoothIdentitySection.vue'
import BoothHardwareSection from '@/components/admin/pengaturan/BoothHardwareSection.vue'
import AccountSection from '@/components/admin/pengaturan/AccountSection.vue'
import {
  kioskStatus,
  boothState,
  boothError,
  loadBoothStatus,
  adminAuth
} from '@/composables/usePhotobooth'
import { useBoothSettings } from '@/composables/useBoothSettings'

const activeTab = ref('booth')

const {
  isEditingBooth,
  editForm,
  idleMinutes,
  idleLabel,
  idleOptions,
  startEditBooth,
  saveEditBooth,
} = useBoothSettings()
</script>
