<template>
  <main class="kiosk-page-center">
    <article
      class="kiosk-card kiosk-card--flat w-full max-w-[480px] p-xl flex flex-col items-center text-center gap-lg"
    >
      <div class="w-12 h-12 rounded-md bg-surface-container text-on-surface-variant flex items-center justify-center">
        <span class="material-symbols-outlined text-[24px]" aria-hidden="true">explore_off</span>
      </div>

      <div class="flex flex-col gap-xs">
        <span class="text-xs font-semibold text-secondary">Error 404</span>
        <h1 class="text-2xl font-semibold text-on-surface">Halaman Kiosk Tidak Ditemukan</h1>
        <p class="text-sm text-on-surface-variant max-w-prose">
          Halaman yang kamu buka tidak tersedia. Kembali ke halaman utama untuk memulai sesi baru.
        </p>
      </div>

      <router-link
        to="/"
        class="kiosk-btn kiosk-btn--primary kiosk-btn--md"
      >
        <span class="material-symbols-outlined text-[18px]" aria-hidden="true">arrow_back</span>
        <span>Kembali ke Halaman Utama</span>
      </router-link>
    </article>
  </main>
</template>
