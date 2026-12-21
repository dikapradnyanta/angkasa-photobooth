<template>
  <div class="min-h-screen bg-surface flex items-center justify-center p-lg">
    <article class="w-full max-w-[520px] bg-surface-container-lowest border border-rule rounded-md p-xl shadow-card flex flex-col items-center text-center gap-lg">
      <span class="inline-flex items-center gap-2xs px-sm py-2xs rounded-full bg-secondary-fixed text-on-secondary-fixed text-xs">
        Halaman Tidak Ditemukan (404)
      </span>

      <div class="w-16 h-16 rounded-md bg-paper-2 text-secondary flex items-center justify-center">
        <span class="material-symbols-outlined text-[32px]" aria-hidden="true">explore_off</span>
      </div>

      <div class="flex flex-col gap-xs">
        <h1 class="text-2xl text-on-surface">Oops, kamu tersesat di Angkasa!</h1>
        <p class="text-sm text-on-surface-variant max-w-prose text-pretty">
          Halaman yang kamu cari sepertinya sudah dipindahkan atau belum tersedia di bilik studio kami.
        </p>
      </div>

      <div class="flex flex-wrap items-center justify-center gap-sm">
        <router-link
          to="/admin/login"
          class="inline-flex items-center justify-center gap-xs min-h-11 px-lg py-sm rounded-full bg-primary-container text-on-primary-container shadow-soft-sm hover:bg-primary"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">login</span>
          <span class="text-sm">Kembali ke Login</span>
        </router-link>
        <router-link
          to="/beranda"
          class="inline-flex items-center justify-center gap-xs min-h-11 px-lg py-sm rounded-full bg-surface-container-lowest border border-rule text-on-surface hover:bg-paper-2"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">home</span>
          <span class="text-sm">Halaman Utama</span>
        </router-link>
      </div>

      <p class="text-xs text-on-surface-variant">
        Periksa kembali URL atau kembali ke halaman utama.
      </p>
    </article>
  </div>
</template>

<script setup>
</script>
