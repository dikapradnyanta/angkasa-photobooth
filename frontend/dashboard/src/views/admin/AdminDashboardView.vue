<template>
  <AdminLayout title="Ringkasan Operasional" subtitle="Pantau performa sesi, pendapatan, dan kesehatan perangkat photobooth">

    <div class="flex flex-col gap-lg">
      <!-- Top Action Row -->
      <div class="flex flex-wrap items-center justify-between gap-md">
        <span class="text-xs text-on-surface-variant tabular-nums">
          {{ isRefreshing ? 'Menyinkronkan data...' : loadedAtLabel ? `Tersinkron Live · ${loadedAtLabel}` : '' }}
        </span>
        <button
          type="button"
          @click="showExportModal = true"
          class="shrink-0 inline-flex items-center gap-xs min-h-10 px-md py-xs rounded-full bg-secondary-fixed text-secondary hover:bg-secondary-fixed-dim transition-colors duration-micro"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>
          <span class="text-sm">Unduh Laporan Sesi</span>
        </button>
      </div>

      <!-- ==================== STATE 1: SKELETON LOADING ==================== -->
      <div v-if="uiState === 'loading'" class="flex flex-col gap-lg animate-fade">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-lg">
          <div v-for="i in 4" :key="i" class="bg-surface-container-lowest border border-rule rounded-md p-lg flex flex-col gap-sm">
            <Skeleton height="12px" width="50%" />
            <Skeleton height="28px" width="80%" />
            <Skeleton height="12px" width="60%" />
          </div>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-lg">
          <div class="lg:col-span-8 bg-surface-container-lowest border border-rule rounded-md p-lg flex flex-col gap-md">
            <Skeleton height="20px" width="30%" />
            <Skeleton height="160px" width="100%" />
          </div>
          <div class="lg:col-span-4 bg-surface-container-lowest border border-rule rounded-md p-lg flex flex-col gap-md">
            <Skeleton height="20px" width="40%" />
            <Skeleton height="50px" width="100%" />
            <Skeleton height="50px" width="100%" />
          </div>
        </div>
      </div>

      <!-- ==================== STATE 2: ERROR STATE ==================== -->
      <div
        v-else-if="uiState === 'error'"
        class="bg-surface-container-lowest border border-rule rounded-md p-2xl flex flex-col items-center gap-md text-center max-w-lg mx-auto shadow-[0_4px_16px_rgba(42,37,69,0.04)] animate-fade"
      >
        <span class="w-12 h-12 rounded-sm bg-error-container text-on-error-container flex items-center justify-center">
          <span class="material-symbols-outlined text-[24px]" aria-hidden="true">cloud_off</span>
        </span>
        <h3 class="text-title text-on-surface">Gagal Menghubungkan ke Server</h3>
        <p class="text-sm text-on-surface-variant leading-relaxed">
          {{ errorMsg || 'Terjadi kendala saat membaca data dashboard. Periksa koneksi atau coba muat ulang.' }}
        </p>
        <button
          type="button"
          @click="reload"
          class="inline-flex items-center gap-xs min-h-10 px-md py-xs rounded-full bg-primary-container text-on-primary transition-colors duration-micro"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">refresh</span>
          <span class="text-sm">Coba Muat Ulang</span>
        </button>
      </div>

      <!-- ==================== STATE 3: EMPTY DATA STATE ==================== -->
      <div
        v-else-if="uiState === 'empty'"
        class="bg-surface-container-lowest border border-rule rounded-md p-2xl flex flex-col items-center gap-md text-center max-w-lg mx-auto shadow-[0_4px_16px_rgba(42,37,69,0.04)] animate-fade"
      >
        <span class="w-12 h-12 rounded-sm bg-paper-2 text-secondary flex items-center justify-center">
          <span class="material-symbols-outlined text-[24px]" aria-hidden="true">inbox</span>
        </span>
        <h3 class="text-title text-on-surface">Belum Ada Sesi Foto Hari Ini</h3>
        <p class="text-sm text-on-surface-variant leading-relaxed">
          Bilik photobooth sedang dalam posisi standby dan siap melayani pengunjung baru. Sesi yang selesai akan langsung muncul di sini secara realtime.
        </p>
        <button
          type="button"
          @click="openBooth({ newTab: true })"
          class="inline-flex items-center gap-xs min-h-10 px-md py-xs rounded-full bg-primary-container text-on-primary transition-colors duration-micro"
        >
          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">open_in_new</span>
          <span class="text-sm">Mulai Sesi Pertama di Kiosk</span>
        </button>
      </div>

      <!-- ==================== STATE 4: NORMAL DASHBOARD DATA ==================== -->
      <template v-else>
        <!-- 4 KPI Cards -->
        <section class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-lg">
          <!-- Card 1: Pendapatan Hari Ini -->
          <article class="bg-surface-container-lowest border border-rule rounded-md p-lg shadow-[0_4px_16px_rgba(42,37,69,0.04)] flex flex-col gap-sm">
            <div class="flex items-center justify-between gap-sm">
              <span class="text-xs text-on-surface-variant">Pendapatan Hari Ini</span>
              <span class="w-8 h-8 rounded-sm bg-paper-2 text-secondary flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">payments</span>
              </span>
            </div>
            <span class="text-xl text-on-surface tabular-nums">{{ todayRevenueFmt }}</span>
            <span
              class="text-xs text-on-surface-variant flex items-center gap-2xs"
              :class="yesterdayDeltaPct >= 0 ? 'text-success' : 'text-error'"
            >
              <span class="material-symbols-outlined text-[14px]" aria-hidden="true">{{ yesterdayDeltaPct >= 0 ? 'trending_up' : 'trending_down' }}</span>
              <span class="tabular-nums">{{ yesterdayDeltaPct >= 0 ? '+' : '' }}{{ yesterdayDeltaPct }}% dibanding kemarin</span>
            </span>
          </article>

          <!-- Card 2: Total Sesi Foto -->
          <article class="bg-surface-container-lowest border border-rule rounded-md p-lg shadow-[0_4px_16px_rgba(42,37,69,0.04)] flex flex-col gap-sm">
            <div class="flex items-center justify-between gap-sm">
              <span class="text-xs text-on-surface-variant">Total Sesi Foto</span>
              <span class="w-8 h-8 rounded-sm bg-paper-2 text-secondary flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">photo_camera</span>
              </span>
            </div>
            <span class="text-xl text-on-surface tabular-nums">{{ todaySessions }} Sesi</span>
            <span class="text-xs text-on-surface-variant flex items-center gap-2xs">
              <span class="material-symbols-outlined text-[14px] text-secondary" aria-hidden="true">check_circle</span>
              <span class="tabular-nums">{{ completionRate }}% sesi selesai</span>
            </span>
          </article>

          <!-- Card 3: Jam Puncak Sesi -->
          <article class="bg-surface-container-lowest border border-rule rounded-md p-lg shadow-[0_4px_16px_rgba(42,37,69,0.04)] flex flex-col gap-sm">
            <div class="flex items-center justify-between gap-sm">
              <span class="text-xs text-on-surface-variant">{{ peakRangeLabel }}</span>
              <span class="w-8 h-8 rounded-sm bg-paper-2 text-secondary flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">schedule</span>
              </span>
            </div>
            <span class="text-xl text-on-surface tabular-nums">{{ peakHour }} WIB</span>
            <span class="text-xs text-on-surface-variant tabular-nums">{{ peakSessions }} sesi pada jam puncak</span>
          </article>

          <!-- Card 4: Kapasitas Kertas DNP -->
          <article class="bg-surface-container-lowest border border-rule rounded-md p-lg shadow-[0_4px_16px_rgba(42,37,69,0.04)] flex flex-col gap-sm">
            <div class="flex items-center justify-between gap-sm">
              <span class="text-xs text-on-surface-variant">Kapasitas Kertas DNP</span>
              <span class="w-8 h-8 rounded-sm bg-paper-2 text-secondary flex items-center justify-center shrink-0">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">print</span>
              </span>
            </div>
            <span class="text-xl text-on-surface tabular-nums">
              <template v-if="boothState === 'normal' && kioskStatus">
                {{ kioskStatus.printer.paperRemaining }} / {{ kioskStatus.printer.totalCapacity }}
              </template>
              <template v-else>{{ boothState === 'error' ? '-' : '...' }}</template>
            </span>
            <span class="text-xs text-on-surface-variant tabular-nums">
              <template v-if="boothState === 'normal' && kioskStatus">{{ kioskStatus.printer.paperPercentage }}% kapasitas tersisa</template>
              <template v-else>{{ boothState === 'error' ? boothError : 'Memuat status printer...' }}</template>
            </span>
          </article>
        </section>

        <!-- Middle Row: Aktivitas Sesi (8 cols) + Kesehatan Perangkat (4 cols) -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-lg">
          <!-- Aktivitas Sesi -->
          <article class="lg:col-span-8 bg-surface-container-lowest border border-rule rounded-md p-lg shadow-[0_4px_16px_rgba(42,37,69,0.04)] flex flex-col justify-between gap-lg">
            <div class="flex flex-wrap items-start justify-between gap-md">
              <div class="flex flex-col gap-3xs">
                <h2 class="text-title text-on-surface">Aktivitas Sesi</h2>
                <p class="text-xs text-on-surface-variant">Jumlah sesi foto per periode</p>
              </div>
              <div role="tablist" aria-label="Periode grafik" class="inline-flex items-center gap-2xs p-2xs rounded-full bg-surface border border-rule">
                <button
                  v-for="range in ['Harian', 'Mingguan', 'Bulanan']"
                  :key="range"
                  type="button"
                  role="tab"
                  :aria-selected="selectedRange === range"
                  class="px-md py-2xs rounded-full text-xs transition-colors duration-micro"
                  :class="selectedRange === range ? 'bg-primary-container text-on-primary' : 'text-on-surface-variant hover:bg-paper-2'"
                  @click="selectedRange = range"
                >
                  {{ range }}
                </button>
              </div>
            </div>

            <!-- Bar Chart -->
            <div class="flex flex-col gap-sm pt-md">
              <div class="w-full overflow-x-auto">
                <div class="h-44 min-w-[520px] flex items-end justify-between gap-xs border-b border-rule pb-xs">
                  <div
                    v-for="(bar, idx) in visibleChartData"
                    :key="bar.label"
                    class="flex-1 flex flex-col items-center justify-end h-full group cursor-pointer relative"
                  >
                    <span class="absolute opacity-0 group-hover:opacity-100 transition-opacity bg-primary-container text-on-primary text-xs px-sm py-2xs rounded-sm pointer-events-none whitespace-nowrap tabular-nums z-10 -mt-lg">
                      {{ bar.value }} sesi
                    </span>
                    <div
                      class="w-full max-w-[24px] rounded-t-sm transition-colors duration-500"
                      :style="{ height: `${Math.max(6, (bar.value / maxChartValue) * 160)}px` }"
                      :class="idx === visibleChartData.length - 1 ? 'bg-secondary' : 'bg-paper-3'"
                    ></div>
                    <span class="text-xs text-on-surface-variant whitespace-nowrap tabular-nums mt-xs">{{ bar.label }}</span>
                  </div>
                </div>
              </div>
            </div>

            <div class="pt-sm border-t border-rule flex flex-wrap items-center justify-between gap-sm text-xs text-on-surface-variant">
              <span class="tabular-nums">Puncak kepadatan: {{ peakHour }} WIB</span>
              <span class="inline-flex items-center gap-2xs">
                <span class="w-2 h-2 rounded-full bg-secondary" aria-hidden="true"></span>
                Periode berjalan
              </span>
            </div>
          </article>

          <!-- Kesehatan Perangkat -->
          <article class="lg:col-span-4 bg-surface-container-lowest border border-rule rounded-md p-lg shadow-[0_4px_16px_rgba(42,37,69,0.04)] flex flex-col justify-between gap-lg">
            <div class="flex flex-col gap-md">
              <div class="flex items-start justify-between gap-sm">
                <div class="flex flex-col gap-3xs">
                  <h2 class="text-title text-on-surface">Kesehatan Perangkat</h2>
                  <p class="text-xs text-on-surface-variant">Status koneksi kamera dan printer foto.</p>
                </div>
                <span class="inline-flex items-center gap-2xs px-sm py-2xs rounded-full bg-surface border border-rule text-xs text-on-surface shrink-0">
                  <span class="w-2 h-2 rounded-full" :class="boothState === 'normal' && kioskStatus?.isOnline ? 'bg-success' : 'bg-error'" aria-hidden="true"></span>
                  {{ boothState === 'normal' && kioskStatus?.isOnline ? 'Online' : 'Offline' }}
                </span>
              </div>

              <div v-if="boothState === 'loading'" class="flex flex-col gap-sm">
                <div v-for="i in 2" :key="i" class="h-16 rounded bg-surface-container-low"></div>
              </div>

              <div v-else-if="boothState === 'error'" class="p-md rounded bg-error-container/40 flex flex-col items-center gap-sm text-center">
                <p class="text-xs text-on-surface-variant">{{ boothError }}</p>
                <button
                  type="button"
                  @click="loadBoothStatus"
                  class="inline-flex items-center gap-xs min-h-10 px-md py-xs rounded-full bg-primary-container text-on-primary text-sm"
                >
                  <span class="material-symbols-outlined text-[18px]" aria-hidden="true">refresh</span>
                  <span>Coba Muat Ulang</span>
                </button>
              </div>

              <div v-else-if="kioskStatus" class="flex flex-col gap-sm">
                <!-- Kamera -->
                <div class="p-md rounded bg-surface border border-rule flex items-center justify-between gap-sm">
                  <div class="flex items-center gap-sm min-w-0">
                    <span class="w-9 h-9 rounded-sm bg-paper-2 text-secondary flex items-center justify-center shrink-0">
                      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">videocam</span>
                    </span>
                    <span class="flex flex-col min-w-0">
                      <span class="text-sm text-on-surface font-medium truncate">{{ kioskStatus.camera.name }}</span>
                      <span class="text-xs text-on-surface-variant tabular-nums">{{ kioskStatus.camera.resolution }} · {{ kioskStatus.camera.fps }} FPS</span>
                    </span>
                  </div>
                  <span class="inline-flex items-center gap-2xs px-sm py-2xs rounded-full bg-surface-container-lowest border border-rule text-xs text-on-surface shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full" :class="isCameraOnline ? 'bg-success' : 'bg-error'" aria-hidden="true"></span>
                    {{ isCameraOnline ? 'ON' : 'OFF' }}
                  </span>
                </div>

                <!-- Printer -->
                <div class="p-md rounded bg-surface border border-rule flex items-center justify-between gap-sm">
                  <div class="flex items-center gap-sm min-w-0">
                    <span class="w-9 h-9 rounded-sm bg-paper-2 text-secondary flex items-center justify-center shrink-0">
                      <span class="material-symbols-outlined text-[18px]" aria-hidden="true">print</span>
                    </span>
                    <span class="flex flex-col min-w-0">
                      <span class="text-sm text-on-surface font-medium truncate">{{ kioskStatus.printer.name }}</span>
                      <span class="text-xs text-on-surface-variant tabular-nums">Sisa Kertas: {{ kioskStatus.printer.paperRemaining }} lembar</span>
                    </span>
                  </div>
                  <span class="inline-flex items-center gap-2xs px-sm py-2xs rounded-full bg-surface-container-lowest border border-rule text-xs text-on-surface shrink-0">
                    <span class="w-1.5 h-1.5 rounded-full" :class="isPrinterOnline ? 'bg-success' : 'bg-error'" aria-hidden="true"></span>
                    {{ isPrinterOnline ? 'ON' : 'OFF' }}
                  </span>
                </div>
              </div>
            </div>

            <router-link
              to="/admin/pengaturan"
              class="inline-flex items-center gap-xs text-xs text-secondary hover:underline"
            >
              <span class="material-symbols-outlined text-[14px]" aria-hidden="true">tune</span>
              Konfigurasi Perangkat
            </router-link>
          </article>
        </section>

        <!-- Bottom Row: Preset Terpopuler (4 cols) + Sesi Foto Terkini (8 cols) -->
        <section class="grid grid-cols-1 lg:grid-cols-12 gap-lg">
          <!-- Preset Terpopuler -->
          <article class="lg:col-span-4 bg-surface-container-lowest border border-rule rounded-md p-lg shadow-[0_4px_16px_rgba(42,37,69,0.04)] flex flex-col gap-md">
            <div class="flex items-start justify-between gap-sm">
              <div class="flex flex-col gap-3xs">
                <h2 class="text-title text-on-surface">Preset Terpopuler</h2>
                <p class="text-xs text-on-surface-variant">Pilihan favorit pengunjung bulan ini</p>
              </div>
              <router-link to="/admin/preset" class="text-xs text-secondary hover:underline shrink-0">Kelola Preset</router-link>
            </div>

            <div v-if="topPresets.length" class="flex flex-col gap-md pt-xs">
              <div v-for="item in topPresets" :key="item.id || item.name" class="flex flex-col gap-xs">
                <div class="flex items-center justify-between text-sm">
                  <span class="text-on-surface font-medium truncate">{{ item.name }}</span>
                  <span class="text-xs text-on-surface-variant tabular-nums">{{ item.count }} sesi ({{ item.percentage }}%)</span>
                </div>
                <div class="h-2 rounded-full bg-paper-2 overflow-hidden">
                  <div class="h-full rounded-full bg-secondary" :style="{ width: item.percentage + '%' }"></div>
                </div>
              </div>
            </div>

            <p v-else class="text-xs text-on-surface-variant py-md text-center">Belum ada data preset bulan ini</p>
          </article>

          <!-- Sesi Foto Terkini -->
          <article class="lg:col-span-8 bg-surface-container-lowest border border-rule rounded-md p-lg shadow-[0_4px_16px_rgba(42,37,69,0.04)] flex flex-col gap-md">
            <div class="flex items-start justify-between gap-sm">
              <div class="flex flex-col gap-3xs">
                <h2 class="text-title text-on-surface">Sesi Foto Terkini</h2>
                <p class="text-xs text-on-surface-variant">Aksi override harga dan status cetak bilik</p>
              </div>
              <router-link
                to="/admin/riwayat"
                class="inline-flex items-center gap-2xs text-xs text-secondary hover:underline shrink-0"
              >
                <span>Lihat Semua</span>
                <span class="material-symbols-outlined text-[14px]" aria-hidden="true">arrow_forward</span>
              </router-link>
            </div>

            <div class="overflow-x-auto">
              <table class="w-full text-left border-collapse">
                <thead>
                  <tr class="border-b border-rule">
                    <th class="py-sm pr-sm text-xs text-on-surface-variant font-medium">ID Sesi</th>
                    <th class="py-sm px-sm text-xs text-on-surface-variant font-medium">Pelanggan</th>
                    <th class="py-sm px-sm text-xs text-on-surface-variant font-medium">Paket</th>
                    <th class="py-sm px-sm text-xs text-on-surface-variant font-medium">Nominal</th>
                    <th class="py-sm px-sm text-xs text-on-surface-variant font-medium">Status</th>
                    <th class="py-sm pl-sm text-xs text-on-surface-variant font-medium text-right">Aksi</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-rule">
                  <tr v-for="item in sessions.slice(0, 5)" :key="item.id" class="group hover:bg-surface-container-low/40 transition-colors">
                    <td class="py-sm pr-sm text-xs text-on-surface tabular-nums font-medium whitespace-nowrap">{{ item.id }}</td>
                    <td class="py-sm px-sm text-sm text-on-surface-variant">{{ item.customer }}</td>
                    <td class="py-sm px-sm text-sm text-on-surface whitespace-nowrap">{{ item.preset }}</td>
                    <td class="py-sm px-sm text-sm text-on-surface tabular-nums font-medium whitespace-nowrap">
                      {{ formatRupiah(item.amount) }}
                    </td>
                    <td class="py-sm px-sm">
                      <span class="inline-flex items-center gap-2xs px-sm py-2xs rounded-full bg-surface border border-rule text-xs text-on-surface whitespace-nowrap">
                        <span
                          class="w-1.5 h-1.5 rounded-full"
                          :class="item.status === 'Lunas' || item.status === 'COMPLETED' || item.status === 'PAID' ? 'bg-success' : 'bg-warning'"
                          aria-hidden="true"
                        ></span>
                        {{ item.status === 'COMPLETED' || item.status === 'PAID' ? 'Lunas' : item.status }}
                      </span>
                    </td>
                    <td class="py-sm pl-sm text-right">
                      <div class="flex justify-end gap-2xs opacity-0 transition-opacity group-hover:opacity-100 group-focus-within:opacity-100 max-md:opacity-100">
                        <button
                          type="button"
                          @click="openPriceOverride(item)"
                          class="inline-flex items-center justify-center w-8 h-8 rounded-full hover:bg-paper-2 text-on-surface-variant"
                          title="Ubah Harga Sesi"
                          aria-label="Ubah Harga Sesi"
                        >
                          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">tune</span>
                        </button>
                        <button
                          type="button"
                          @click="unlockDecoration(item)"
                          :disabled="isUnlockingDecoration"
                          class="inline-flex items-center justify-center w-8 h-8 rounded-full hover:bg-paper-2 text-on-surface-variant disabled:opacity-50"
                          title="Buka Kunci Dekorasi"
                          aria-label="Buka Kunci Dekorasi"
                        >
                          <span class="material-symbols-outlined text-[18px]" aria-hidden="true">lock_open</span>
                        </button>
                      </div>
                    </td>
                  </tr>
                  <tr v-if="!sessions.length">
                    <td colspan="6" class="py-lg text-center text-xs text-on-surface-variant">Belum ada sesi hari ini</td>
                  </tr>
                </tbody>
              </table>
            </div>
          </article>
        </section>
      </template>

      <!-- ==================== MODAL: EXPORT REPORT ==================== -->
      <div v-if="showExportModal" class="fixed inset-0 z-50 flex items-center justify-center p-lg bg-ink/40 backdrop-blur-sm animate-fade">
        <div role="dialog" aria-modal="true" aria-label="Unduh Laporan Operasional" class="w-full max-w-md bg-surface-container-lowest rounded-md border border-rule shadow-soft-xl p-lg">
          <div class="flex items-center justify-between pb-md mb-md border-b border-rule">
            <div class="flex items-center gap-sm">
              <span class="w-9 h-9 rounded-sm bg-paper-2 text-secondary flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">download</span>
              </span>
              <span class="flex flex-col">
                <span class="text-title text-on-surface">Unduh Laporan Operasional</span>
                <span class="text-xs text-on-surface-variant">Ekspor riwayat transaksi &amp; cetak bilik</span>
              </span>
            </div>
            <button
              type="button"
              @click="showExportModal = false"
              class="inline-flex items-center justify-center w-8 h-8 rounded-full text-on-surface-variant hover:bg-paper-2"
              aria-label="Tutup"
            >
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
            </button>
          </div>

          <div class="flex flex-col gap-md">
            <p class="text-sm text-on-surface-variant">Format: CSV (.csv)</p>

            <div class="flex flex-col gap-xs">
              <label for="export-range" class="text-xs text-on-surface-variant">Rentang Waktu</label>
              <select
                id="export-range"
                v-model="exportForm.range"
                class="w-full px-md py-sm rounded-sm bg-surface border border-rule text-sm text-on-surface outline-none focus:border-focus"
              >
                <option value="today">Hari Ini</option>
                <option value="7days">7 Hari Terakhir</option>
                <option value="30days">Bulan Ini</option>
                <option value="all">100 Sesi Terakhir</option>
              </select>
            </div>

            <div v-if="isExporting" class="flex flex-col gap-xs">
              <div class="flex items-center justify-between text-xs text-on-surface-variant">
                <span>Menyusun file laporan...</span>
                <span class="tabular-nums">{{ exportProgress }}%</span>
              </div>
              <div class="w-full h-2 rounded-full bg-paper-2 overflow-hidden">
                <div class="h-full bg-secondary rounded-full transition-colors duration-300" :style="{ width: exportProgress + '%' }"></div>
              </div>
            </div>
          </div>

          <div class="mt-lg pt-md border-t border-rule flex items-center justify-end gap-xs">
            <button
              type="button"
              @click="showExportModal = false"
              :disabled="isExporting"
              class="inline-flex items-center justify-center min-h-10 px-md py-xs rounded-full text-sm text-on-surface-variant hover:bg-paper-2 disabled:opacity-50"
            >
              Batal
            </button>
            <button
              type="button"
              @click="processExportReport"
              :disabled="isExporting"
              class="inline-flex items-center justify-center gap-xs min-h-10 px-md py-xs rounded-full bg-primary-container text-on-primary disabled:opacity-50"
            >
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">{{ isExporting ? 'progress_activity' : 'file_download' }}</span>
              <span class="text-sm">{{ isExporting ? 'Memproses...' : 'Unduh Sekarang' }}</span>
            </button>
          </div>
        </div>
      </div>

      <!-- ==================== MODAL: PRICE OVERRIDE ==================== -->
      <div v-if="showPriceOverrideModal" class="fixed inset-0 z-50 flex items-center justify-center p-lg bg-ink/40 backdrop-blur-sm animate-fade">
        <div role="dialog" aria-modal="true" aria-label="Override Harga Sesi" class="w-full max-w-md bg-surface-container-lowest rounded-md border border-rule shadow-soft-xl p-lg">
          <div class="flex items-center justify-between pb-md mb-md border-b border-rule">
            <div class="flex items-center gap-sm">
              <span class="w-9 h-9 rounded-sm bg-warning-container text-on-warning-container flex items-center justify-center">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">price_change</span>
              </span>
              <span class="flex flex-col">
                <span class="text-title text-on-surface">Override Harga Sesi</span>
                <span class="text-xs text-on-surface-variant tabular-nums">Sesi #{{ selectedSessionForOverride?.id }}</span>
              </span>
            </div>
            <button
              type="button"
              @click="showPriceOverrideModal = false"
              class="inline-flex items-center justify-center w-8 h-8 rounded-full text-on-surface-variant hover:bg-paper-2"
              aria-label="Tutup"
            >
              <span class="material-symbols-outlined text-[18px]" aria-hidden="true">close</span>
            </button>
          </div>

          <div class="flex flex-col gap-md">
            <div class="p-md rounded-sm bg-surface-container-low border border-rule flex items-center justify-between gap-sm">
              <div class="min-w-0">
                <p class="text-sm text-on-surface font-medium truncate">{{ selectedSessionForOverride?.preset }}</p>
                <p class="text-xs text-on-surface-variant">{{ selectedSessionForOverride?.customer }}</p>
              </div>
              <div class="text-right shrink-0">
                <span class="text-xs text-on-surface-variant block">Harga Saat Ini</span>
                <span class="text-sm text-on-surface tabular-nums font-medium">{{ formatRupiah(selectedSessionForOverride?.amount || 0) }}</span>
              </div>
            </div>

            <div class="flex flex-col gap-xs">
              <label for="override-price" class="text-xs text-on-surface-variant">Harga Baru (Rp)</label>
              <input
                id="override-price"
                v-model.number="newPriceInput"
                type="number"
                min="0"
                step="5000"
                class="w-full px-md py-sm rounded-sm bg-surface border border-rule text-sm text-on-surface outline-none focus:border-focus tabular-nums"
              />
            </div>

            <div class="flex gap-xs">
              <button
                type="button"
                @click="applyQuickDiscount(0.5)"
                class="flex-1 min-h-10 px-md py-xs rounded-full bg-surface-container-low text-on-surface text-sm hover:bg-paper-2 transition-colors"
              >
                Diskon 50%
              </button>
              <button
                type="button"
                @click="applyQuickDiscount(0)"
                class="flex-1 min-h-10 px-md py-xs rounded-full bg-surface-container-low text-on-surface text-sm hover:bg-paper-2 transition-colors"
              >
                Gratis (VIP)
              </button>
            </div>
          </div>

          <div class="mt-lg pt-md border-t border-rule flex items-center justify-end gap-xs">
            <button
              type="button"
              @click="showPriceOverrideModal = false"
              class="inline-flex items-center justify-center min-h-10 px-md py-xs rounded-full text-sm text-on-surface-variant hover:bg-paper-2"
            >
              Batal
            </button>
            <button
              type="button"
              @click="confirmPriceOverride"
              :disabled="isSavingPrice"
              class="inline-flex items-center justify-center min-h-10 px-md py-xs rounded-full bg-primary-container text-on-primary disabled:opacity-50"
            >
              <span class="text-sm">{{ isSavingPrice ? 'Menyimpan...' : 'Terapkan Perubahan' }}</span>
            </button>
          </div>
        </div>
      </div>
    </div>
  </AdminLayout>
</template>

<script setup>
import { ref, computed } from 'vue'
import AdminLayout from '@/components/AdminLayout.vue'
import Skeleton from '@/components/ui/Skeleton.vue'
import {
  kioskStatus,
  boothState,
  boothError,
  loadBoothStatus,
  formatRupiah,
  showToast
} from '@/composables/usePhotobooth'
import { useDashboard } from '@/composables/useDashboard'
import { dashboardApi } from '@/api/dashboardApi'
import { openBooth } from '@/api/authHandoff'

// ── Dashboard API Integration (AB-49) ────────────────────────────────────────
const {
  uiState,
  errorMsg,
  summary,
  topPresets,
  sessions,
  todayRevenueFmt,
  todaySessions,
  yesterdayDeltaPct,
  completionRate,
  chartData,
  maxChartValue,
  peakHour,
  selectedRange,
  loadedAt,
  isRefreshing,
  reload,
} = useDashboard()

const loadedAtLabel = computed(() => {
  if (!loadedAt.value) return ''
  const d = loadedAt.value
  return `${d.getHours().toString().padStart(2,'0')}:${d.getMinutes().toString().padStart(2,'0')} WIB`
})

const peakRangeLabel = computed(() => ({
  Harian: 'Jam Puncak Hari Ini',
  Mingguan: 'Jam Puncak 7 Hari',
  Bulanan: 'Jam Puncak 30 Hari'
}[selectedRange.value] || 'Jam Puncak'))

const peakSessions = computed(() => Math.max(0, ...chartData.value.map(d => d.value)))

const visibleChartData = computed(() => {
  if (selectedRange.value !== 'Harian') return chartData.value
  const hour = Number(new Intl.DateTimeFormat('en-GB', {
    timeZone: 'Asia/Jakarta', hour: '2-digit', hour12: false
  }).format(new Date()))
  return chartData.value.filter(d => Number(d.label.slice(0, 2)) <= hour)
})

const isCameraOnline = computed(() => {
  const s = kioskStatus.value?.camera?.status?.toLowerCase() || ''
  return s.includes('optimal') || s.includes('standby') || s.includes('ready') || s.includes('online') || s.includes('siap')
})

const isPrinterOnline = computed(() => {
  const s = kioskStatus.value?.printer?.status?.toLowerCase() || ''
  return !s.includes('offline') && !s.includes('error') && !s.includes('mati') && (s.includes('ready') || s.includes('siap') || s.includes('online'))
})

// ── Export Report Modal ───────────────────────────────────────────────────────
const showExportModal = ref(false)
const isExporting = ref(false)
const exportProgress = ref(0)
const exportForm = ref({ range: 'today' })

function jakartaDate(daysAgo) {
  const date = new Date(Date.now() - daysAgo * 24 * 60 * 60 * 1000)
  return new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Jakarta',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).format(date)
}

function csvCell(value) {
  const text = String(value ?? '')
  return `"${text.replace(/"/g, '""')}"`
}

async function buildSessionCsv() {
  const params = { limit: 100 }
  const daysAgo = { today: 0, '7days': 6, '30days': 29 }[exportForm.value.range]
  if (daysAgo !== undefined) params.from = jakartaDate(daysAgo)

  const sessions = []
  let page = 1
  let isTruncated = false
  while (true) {
    const res = await dashboardApi.getSessions({ ...params, page })
    const data = res?.data || []
    sessions.push(...data)

    const meta = res?.meta || {}
    const currentPage = Number(meta.current_page ?? page)
    const totalPages = Number(meta.total_pages)
    const hasTotalPages = meta.total_pages !== undefined && Number.isFinite(totalPages)
    const nextPage = currentPage + 1
    const hasNext = typeof meta.has_next_page === 'boolean'
      ? meta.has_next_page
      : hasTotalPages && nextPage <= totalPages
    if (!hasNext) {
      isTruncated = data.length === 100 && typeof meta.has_next_page !== 'boolean' && !hasTotalPages
      break
    }
    // Stop instead of looping forever if the server ignores `page` or reports stale metadata.
    if (!Number.isFinite(nextPage) || currentPage !== page || data.length === 0 || (hasTotalPages && nextPage > totalPages)) {
      isTruncated = true
      break
    }
    page = nextPage
  }

  const rows = sessions.map((item) => [
    item.id,
    item.customer_name,
    item.preset?.name || '-',
    item.created_at_formatted,
    item.amount,
    item.status_label,
  ].map(csvCell).join(','))

  return {
    csv: ['ID Sesi,Pelanggan,Paket,Waktu,Nominal,Status', ...rows].join('\n'),
    count: rows.length,
    isTruncated,
  }
}

async function processExportReport() {
  isExporting.value = true
  exportProgress.value = 15

  try {
    const { csv, count, isTruncated } = await buildSessionCsv()
    exportProgress.value = 100

    const blob = new Blob([csv], { type: 'text/csv;charset=utf-8' })
    const link = document.createElement('a')
    link.href = URL.createObjectURL(blob)
    link.download = `laporan-angkasa-photobooth-${Date.now()}.csv`
    link.click()
    setTimeout(() => URL.revokeObjectURL(link.href), 0)

    const message = `Laporan ${count} sesi berhasil diunduh!`
    showToast(isTruncated ? `${message} Hanya 100 sesi pertama yang tersedia.` : message, isTruncated ? 'warning' : 'success')
  } catch (err) {
    showToast(err.message || 'Gagal mengunduh laporan sesi.', 'error')
  } finally {
    setTimeout(() => {
      isExporting.value = false
      showExportModal.value = false
      exportProgress.value = 0
    }, 300)
  }
}

// ── Decoration Lock ───────────────────────────────────────────────────────────
const isUnlockingDecoration = ref(false)

async function unlockDecoration(session) {
  isUnlockingDecoration.value = true
  try {
    await dashboardApi.setDecorationLock(session.rawId || session.id, false)
    await reload()
    showToast(`Kunci dekorasi sesi ${session.id} dibuka.`, 'success')
  } catch (err) {
    showToast(err.message || 'Gagal membuka kunci dekorasi.', 'error')
  } finally {
    isUnlockingDecoration.value = false
  }
}

// ── Price Override Modal ──────────────────────────────────────────────────────
const showPriceOverrideModal = ref(false)
const selectedSessionForOverride = ref(null)
const newPriceInput = ref(0)
const isSavingPrice = ref(false)

function openPriceOverride(session) {
  selectedSessionForOverride.value = session
  newPriceInput.value = session.amount
  showPriceOverrideModal.value = true
}

function applyQuickDiscount(multiplier) {
  if (selectedSessionForOverride.value) {
    const original = selectedSessionForOverride.value.originalPrice || selectedSessionForOverride.value.amount
    newPriceInput.value = Math.round(original * multiplier)
  }
}

async function confirmPriceOverride() {
  const session = selectedSessionForOverride.value
  if (!session) return

  isSavingPrice.value = true
  try {
    await dashboardApi.updateSessionPrice(session.rawId || session._id || session.id, newPriceInput.value)
    await reload()
    showToast(`Harga sesi ${session.id} berhasil diubah menjadi ${formatRupiah(Number(newPriceInput.value))}.`)
    showPriceOverrideModal.value = false
  } catch (err) {
    showToast(err.message || 'Gagal mengubah harga sesi.', 'error')
  } finally {
    isSavingPrice.value = false
  }
}
</script>
