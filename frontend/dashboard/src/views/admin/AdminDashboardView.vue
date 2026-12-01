<template>
  <AdminLayout title="Ringkasan Operasional" subtitle="Pantau performa sesi, pendapatan, dan kesehatan perangkat photobooth">

    <!-- Top Action Bar -->
    <div class="flex items-center justify-between gap-3 mb-6 pb-2">
      <span class="text-xs text-on-surface-variant tabular-nums">
        {{ isRefreshing ? 'Menyinkronkan data...' : loadedAtLabel ? `Diperbarui ${loadedAtLabel}` : '' }}
      </span>
      <!-- Export Report Button -->
      <button
        @click="showExportModal = true"
        class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-secondary-fixed hover:bg-secondary-fixed-dim text-primary text-xs font-bold transition-colors shadow-soft-sm hover:scale-[1.01] whitespace-nowrap"
      >
        <span class="material-symbols-outlined text-[18px]">download</span>
        <span>Unduh Laporan Sesi</span>
      </button>
    </div>

    <!-- ==================== STATE 1: SKELETON LOADING ==================== -->
    <div v-if="uiState === 'loading'" class="space-y-8 animate-fade">
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">
        <div v-for="i in 4" :key="i" class="p-6 rounded-3xl bg-surface-container-lowest border border-surface-container-high/60 space-y-3">
          <Skeleton height="14px" width="50%" />
          <Skeleton height="32px" width="80%" />
          <Skeleton height="12px" width="60%" />
        </div>
      </div>
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
        <div class="lg:col-span-2 p-6 rounded-3xl bg-surface-container-lowest border border-surface-container-high/60 space-y-4">
          <Skeleton height="20px" width="30%" />
          <Skeleton height="200px" width="100%" rounded="lg" />
        </div>
        <div class="p-6 rounded-3xl bg-surface-container-lowest border border-surface-container-high/60 space-y-4">
          <Skeleton height="20px" width="40%" />
          <Skeleton height="50px" width="100%" rounded="lg" />
          <Skeleton height="50px" width="100%" rounded="lg" />
          <Skeleton height="50px" width="100%" rounded="lg" />
        </div>
      </div>
    </div>

    <!-- ==================== STATE 2: ERROR STATE ==================== -->
    <div v-else-if="uiState === 'error'" class="p-12 rounded-3xl bg-surface-container-lowest border border-error/30 text-center max-w-lg mx-auto my-12 shadow-soft-md animate-fade">
      <div class="w-16 h-16 rounded-2xl bg-error-container text-on-error-container flex items-center justify-center mx-auto mb-4">
        <span class="material-symbols-outlined text-[32px]">cloud_off</span>
      </div>
      <h3 class="text-base font-bold text-primary mb-2">Gagal Menghubungkan ke Server</h3>
      <p class="text-xs text-on-surface-variant mb-6 leading-relaxed">
        {{ errorMsg || 'Terjadi kendala saat membaca data dashboard. Periksa koneksi atau coba muat ulang.' }}
      </p>
      <div class="flex items-center justify-center gap-3">
        <button
          @click="reload"
          class="px-5 py-2.5 rounded-full bg-primary-container text-on-primary text-xs font-bold shadow-soft-sm flex items-center gap-1.5 whitespace-nowrap"
        >
          <span class="material-symbols-outlined text-[16px]">refresh</span>
          <span>Coba Muat Ulang</span>
        </button>
      </div>
    </div>

    <!-- ==================== STATE 3: EMPTY DATA STATE ==================== -->
    <div v-else-if="uiState === 'empty'" class="p-12 rounded-3xl bg-surface-container-lowest border border-surface-container-high/60 text-center max-w-lg mx-auto my-12 shadow-soft-sm animate-fade">
      <div class="w-16 h-16 rounded-2xl bg-secondary-fixed/50 text-secondary flex items-center justify-center mx-auto mb-4">
        <span class="material-symbols-outlined text-[32px]">inbox</span>
      </div>
      <h3 class="text-base font-bold text-primary mb-2">Belum Ada Sesi Foto Hari Ini</h3>
      <p class="text-xs text-on-surface-variant mb-6 leading-relaxed">
        Bilik photobooth sedang dalam posisi standby dan siap melayani pengunjung baru. Sesi yang selesai akan langsung muncul di sini secara realtime.
      </p>
      <button
        type="button"
        @click="openBooth({ newTab: true })"
        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-primary-container text-on-primary text-xs font-bold shadow-soft-sm whitespace-nowrap"
      >
        <span class="material-symbols-outlined text-[16px]">open_in_new</span>
        <span>Mulai Sesi Pertama di Kiosk</span>
      </button>
    </div>

    <!-- ==================== STATE 4: NORMAL DASHBOARD DATA ==================== -->
    <div v-else class="space-y-8 animate-fade">

      <!-- 4 Stat Cards Grid -->
      <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6">

        <!-- Card 1: Pendapatan Hari Ini -->
        <div class="p-6 rounded-[20px] bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm">
          <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-bold text-on-surface-variant">Pendapatan Hari Ini</span>
            <div class="w-9 h-9 rounded-xl bg-secondary-fixed/50 text-secondary flex items-center justify-center">
              <span class="material-symbols-outlined text-[20px]">payments</span>
            </div>
          </div>
          <div class="text-2xl font-bold text-primary tabular-nums">{{ todayRevenueFmt }}</div>
          <div class="mt-2 flex items-center gap-1.5 text-[11px] font-semibold"
            :class="yesterdayDeltaPct >= 0 ? 'text-success' : 'text-error'">
            <span class="material-symbols-outlined text-[16px]">{{ yesterdayDeltaPct >= 0 ? 'trending_up' : 'trending_down' }}</span>
            <span class="tabular-nums">{{ yesterdayDeltaPct >= 0 ? '+' : '' }}{{ yesterdayDeltaPct }}% dibanding kemarin</span>
          </div>
        </div>

        <!-- Card 2: Total Sesi Foto -->
        <div class="p-6 rounded-[20px] bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm">
          <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-bold text-on-surface-variant">Total Sesi Foto</span>
            <div class="w-9 h-9 rounded-xl bg-primary-fixed/50 text-primary flex items-center justify-center">
              <span class="material-symbols-outlined text-[20px]">photo_camera</span>
            </div>
          </div>
          <div class="text-2xl font-bold text-primary tabular-nums">{{ todaySessions }} Sesi</div>
          <div class="mt-2 flex items-center gap-1.5 text-[11px] text-success font-semibold">
            <span class="material-symbols-outlined text-[16px]">check_circle</span>
            <span class="tabular-nums">{{ completionRate }}% sesi selesai</span>
          </div>
        </div>

        <!-- Card 3: Jam Puncak Sesi -->
        <div class="p-6 rounded-[20px] bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm">
          <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-bold text-on-surface-variant">{{ peakRangeLabel }}</span>
            <div class="w-9 h-9 rounded-xl bg-secondary-container/40 text-on-secondary-container flex items-center justify-center">
              <span class="material-symbols-outlined text-[20px]">timer</span>
            </div>
          </div>
          <div class="text-2xl font-bold text-primary tabular-nums">{{ peakHour }} WIB</div>
          <div class="mt-2 flex items-center gap-1.5 text-xs text-on-surface-variant">
            <span class="material-symbols-outlined text-[16px]">speed</span>
            <span class="tabular-nums">{{ peakSessions }} sesi pada jam puncak</span>
          </div>
        </div>

        <!-- Card 4: Kapasitas Kertas DNP -->
        <div class="p-6 rounded-[20px] bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm">
          <div class="flex items-center justify-between mb-3">
            <span class="text-xs font-bold text-on-surface-variant">Kapasitas Kertas DNP</span>
            <div class="w-9 h-9 rounded-xl bg-warning-container text-on-warning-container flex items-center justify-center">
              <span class="material-symbols-outlined text-[20px]">print</span>
            </div>
          </div>
          <div class="text-2xl font-bold text-primary tabular-nums">
            <template v-if="boothState === 'normal' && kioskStatus">
              {{ kioskStatus.printer.paperRemaining }} / {{ kioskStatus.printer.totalCapacity }}
            </template>
            <template v-else>{{ boothState === 'error' ? '-' : '...' }}</template>
          </div>
          <div class="mt-2 flex items-center gap-1.5 text-[11px] text-on-warning-container font-semibold">
            <span class="w-2 h-2 rounded-full bg-warning"></span>
            <span v-if="boothState === 'normal' && kioskStatus" class="tabular-nums">{{ kioskStatus.printer.paperPercentage }}% kapasitas tersisa</span>
            <span v-else>{{ boothState === 'error' ? boothError : 'Memuat status printer...' }}</span>
          </div>
        </div>
      </div>

      <!-- Chart & Hardware Status Grid -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

        <!-- Widget Trend Chart -->
        <div class="lg:col-span-2 p-6 rounded-[20px] bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm flex flex-col justify-between">
          <div class="flex items-center justify-between mb-6">
            <div>
              <h3 class="text-base font-bold text-primary">Aktivitas Sesi</h3>
              <p class="text-xs text-on-surface-variant">Jumlah sesi foto per periode</p>
            </div>

            <!-- Time Range Selector -->
            <div class="flex items-center gap-1 p-1 bg-surface-container-low rounded-full border border-surface-container-high/60">
              <button
                v-for="range in ['Harian', 'Mingguan', 'Bulanan']"
                :key="range"
                @click="selectedRange = range"
                class="px-3.5 py-1.5 rounded-full text-xs font-semibold transition-colors"
                :class="selectedRange === range ? 'bg-primary-container text-on-primary shadow-soft-sm' : 'text-on-surface-variant hover:text-primary'"
              >
                {{ range }}
              </button>
            </div>
          </div>

          <!-- Bar Chart dari data API (With Horizontal Scroll to Prevent Offside) -->
          <div class="w-full overflow-x-auto pb-2 -mx-2 px-2">
            <div class="h-56 min-w-[560px] flex items-end justify-between gap-2.5 pt-6 px-2 border-b border-surface-container-high/50">
              <div
                v-for="(bar, idx) in visibleChartData"
                :key="bar.label"
                class="flex-1 flex flex-col items-center gap-2 group cursor-pointer"
              >
                <div class="relative w-full flex justify-center">
                  <span class="absolute -top-7 opacity-0 group-hover:opacity-100 transition-opacity bg-primary-container text-on-primary text-[11px] font-bold px-2 py-0.5 rounded-md shadow-xs pointer-events-none whitespace-nowrap tabular-nums z-10">
                    {{ bar.value }} sesi
                  </span>
                  <div
                    class="w-full max-w-[28px] rounded-t-xl transition-colors duration-500 group-hover:brightness-95"
                    :style="{ height: `${(bar.value / maxChartValue) * 160}px` }"
                    :class="idx === visibleChartData.length - 1 ? 'bg-secondary' : 'bg-secondary-fixed'"
                  ></div>
                </div>
                <span class="text-[11px] font-semibold text-on-surface-variant whitespace-nowrap tabular-nums">{{ bar.label }}</span>
              </div>
            </div>
          </div>

          <div class="mt-4 flex items-center justify-between text-xs text-on-surface-variant">
            <span class="tabular-nums">Puncak kepadatan: {{ peakHour }} WIB</span>
            <span class="flex items-center gap-2">
              <span class="w-3 h-3 rounded-full bg-secondary inline-block"></span> Periode berjalan
            </span>
          </div>
        </div>

        <!-- Hardware & Terminal Health -->
        <div class="p-6 rounded-[20px] bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between mb-4">
              <h3 class="text-base font-bold text-primary">Kesehatan Perangkat</h3>
              <span
                v-if="boothState === 'normal' && kioskStatus"
                class="px-2.5 py-1 rounded-full text-[11px] font-bold"
                :class="kioskStatus.isOnline ? 'bg-success-container text-on-success-container' : 'bg-error-container text-on-error-container'"
              >
                {{ kioskStatus.isOnline ? 'Online' : 'Offline' }}
              </span>
            </div>
            <p class="text-xs text-on-surface-variant mb-5">Status koneksi kamera dan printer foto.</p>

            <div v-if="boothState === 'loading'" class="space-y-4">
              <div v-for="i in 2" :key="i" class="h-16 rounded-2xl bg-surface-container-low"></div>
            </div>

            <div v-else-if="boothState === 'error'" class="p-4 rounded-2xl bg-error-container/40 text-center">
              <p class="text-xs text-on-surface-variant mb-3">{{ boothError }}</p>
              <button
                @click="loadBoothStatus"
                class="px-4 py-2 rounded-full bg-primary-container text-on-primary text-xs font-bold whitespace-nowrap"
              >
                Coba Muat Ulang
              </button>
            </div>

            <div v-else-if="kioskStatus" class="space-y-3.5">
              <!-- Kamera Hardware Card -->
              <div 
                class="p-4 rounded-2xl border transition-colors flex items-center justify-between"
                :class="isCameraOnline ? 'bg-success-container/40 border-success-container' : 'bg-error-container/30 border-error-container'"
              >
                <div class="flex items-center gap-3">
                  <div 
                    class="w-10 h-10 rounded-xl flex items-center justify-center relative shrink-0 shadow-xs"
                    :class="isCameraOnline ? 'bg-success-container text-on-success-container' : 'bg-error-container text-on-error-container'"
                  >
                    <span class="material-symbols-outlined text-[22px]">photo_camera</span>
                    <span 
                      class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full ring-2 ring-white"
                      :class="isCameraOnline ? 'bg-success ' : 'bg-error'"
                    ></span>
                  </div>
                  <div>
                    <h4 class="text-xs font-bold text-primary">{{ kioskStatus.camera.name }}</h4>
                    <p class="text-[11px] text-on-surface-variant tabular-nums">{{ kioskStatus.camera.resolution }} • {{ kioskStatus.camera.fps }} FPS</p>
                  </div>
                </div>
                <span 
                  class="px-2 py-0.5 rounded-full text-[11px] font-bold border flex items-center gap-1"
                  :class="isCameraOnline ? 'bg-success-container text-on-success-container border-success' : 'bg-error-container text-on-error-container border-error'"
                >
                  <span class="w-1.5 h-1.5 rounded-full" :class="isCameraOnline ? 'bg-success ' : 'bg-error'"></span>
                  <span>{{ isCameraOnline ? 'ON' : 'OFF' }}</span>
                </span>
              </div>

              <!-- Printer Hardware Card -->
              <div 
                class="p-4 rounded-2xl border transition-colors flex items-center justify-between"
                :class="isPrinterOnline ? 'bg-success-container/40 border-success-container' : 'bg-error-container/30 border-error-container'"
              >
                <div class="flex items-center gap-3">
                  <div 
                    class="w-10 h-10 rounded-xl flex items-center justify-center relative shrink-0 shadow-xs"
                    :class="isPrinterOnline ? 'bg-success-container text-on-success-container' : 'bg-error-container text-on-error-container'"
                  >
                    <span class="material-symbols-outlined text-[22px]">print</span>
                    <span 
                      class="absolute -top-1 -right-1 w-2.5 h-2.5 rounded-full ring-2 ring-white"
                      :class="isPrinterOnline ? 'bg-success ' : 'bg-error'"
                    ></span>
                  </div>
                  <div>
                    <h4 class="text-xs font-bold text-primary">{{ kioskStatus.printer.name }}</h4>
                    <p class="text-[11px] text-on-surface-variant tabular-nums">Sisa Kertas: {{ kioskStatus.printer.paperRemaining }} lembar</p>
                  </div>
                </div>
                <span 
                  class="px-2 py-0.5 rounded-full text-[11px] font-bold border flex items-center gap-1"
                  :class="isPrinterOnline ? 'bg-success-container text-on-success-container border-success' : 'bg-error-container text-on-error-container border-error'"
                >
                  <span class="w-1.5 h-1.5 rounded-full" :class="isPrinterOnline ? 'bg-success ' : 'bg-error'"></span>
                  <span>{{ isPrinterOnline ? 'ON' : 'OFF' }}</span>
                </span>
              </div>
            </div>
          </div>

          <router-link
            to="/admin/pengaturan"
            class="w-full mt-6 py-2.5 rounded-xl bg-surface-container hover:bg-secondary-fixed text-primary text-xs font-semibold text-center border border-surface-container-high/60 transition-colors shadow-xs block whitespace-nowrap"
          >
            Konfigurasi Perangkat
          </router-link>
        </div>
      </div>

      <!-- Widget Preset Terpopuler & Sesi Terkini Grid -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">

        <!-- Widget: Preset Terpopuler dari API -->
        <div class="p-6 rounded-3xl bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm flex flex-col justify-between">
          <div>
            <div class="flex items-center justify-between mb-4">
              <h3 class="text-base font-bold text-primary">Preset Terpopuler</h3>
              <router-link to="/admin/preset" class="text-xs font-bold text-secondary hover:underline">
                Kelola Preset
              </router-link>
            </div>
            <p class="text-xs text-on-surface-variant mb-6">Pilihan favorit pengunjung booth bulan ini</p>

            <div v-if="topPresets.length" class="space-y-4">
              <div
                v-for="(item, idx) in topPresets"
                :key="item.id || item.name"
                class="p-3.5 rounded-2xl bg-surface-container-low border border-surface-container-high/50"
              >
                <div class="flex items-center justify-between mb-2">
                  <div class="flex items-center gap-2">
                    <span class="w-5 h-5 rounded-full flex items-center justify-center font-bold text-[11px] tabular-nums"
                      :class="idx === 0 ? 'bg-warning text-on-primary' : 'bg-surface-container text-on-surface-variant'"
                    >
                      #{{ idx + 1 }}
                    </span>
                    <span class="text-xs font-bold text-primary">{{ item.name }}</span>
                  </div>
                  <span class="text-xs font-bold text-secondary tabular-nums">{{ item.percentage }}%</span>
                </div>
                <!-- Progress bar -->
                <div class="w-full h-2 rounded-full bg-surface-container overflow-hidden">
                  <div
                    class="h-full rounded-full bg-secondary"
                    :style="{ width: item.percentage + '%' }"
                  ></div>
                </div>
                <div class="flex justify-between items-center mt-2 text-[11px] text-on-surface-variant">
                  <span class="tabular-nums">{{ item.count }} kali dicetak</span>
                  <span class="font-bold text-primary tabular-nums">{{ formatRupiah(item.revenue) }}</span>
                </div>
              </div>
            </div>

            <!-- Empty state untuk top presets -->
            <div v-else class="text-center py-8 text-xs text-on-surface-variant">
              <span class="material-symbols-outlined text-[32px] mb-2 block opacity-40">bar_chart</span>
              Belum ada data preset bulan ini
            </div>
          </div>
        </div>

        <!-- Tabel Sesi Terkini dari API -->
        <div class="lg:col-span-2 p-6 rounded-3xl bg-surface-container-lowest border border-surface-container-high/60 shadow-soft-sm">
          <div class="flex items-center justify-between mb-6">
            <div>
              <h3 class="text-base font-bold text-primary">Sesi Foto Terkini</h3>
              <p class="text-xs text-on-surface-variant">Aksi override harga dan status cetak bilik</p>
            </div>

            <router-link
              to="/admin/riwayat"
              class="inline-flex items-center gap-1 text-xs font-bold text-secondary hover:underline"
            >
              <span>Lihat Semua</span>
              <span class="material-symbols-outlined text-[16px]">arrow_forward</span>
            </router-link>
          </div>

          <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
              <thead>
                <tr class="border-b border-surface-container-high/60 text-on-surface-variant text-[11px] font-bold">
                  <th class="pb-3 px-3">ID Sesi</th>
                  <th class="pb-3 px-3">Pelanggan</th>
                  <th class="pb-3 px-3">Paket</th>
                  <th class="pb-3 px-3">Nominal</th>
                  <th class="pb-3 px-3">Status</th>
                  <th class="pb-3 px-3 text-right">Aksi</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-surface-container-high/40">
                <tr v-for="item in sessions.slice(0, 5)" :key="item.id" class="group hover:bg-surface-container-low/50 transition-colors">
                  <td class="py-3 px-3 font-bold text-primary tabular-nums">{{ item.id }}</td>
                  <td class="py-3 px-3 font-semibold text-primary">{{ item.customer }}</td>
                  <td class="py-3 px-3 text-on-surface-variant">{{ item.preset }}</td>
                  <td class="py-3 px-3 font-bold text-primary tabular-nums">
                    <span :class="item.originalPrice ? 'text-success' : ''">{{ formatRupiah(item.amount) }}</span>
                    <span v-if="item.originalPrice" class="block text-[11px] text-on-surface-variant line-through font-normal">
                      {{ formatRupiah(item.originalPrice) }}
                    </span>
                  </td>
                  <td class="py-3 px-3">
                    <span
                      class="px-2 py-0.5 rounded-full text-[11px] font-bold"
                      :class="item.status === 'Lunas' || item.status === 'COMPLETED' || item.status === 'PAID' ? 'bg-success-container text-on-success-container' : 'bg-error-container text-on-error-container'"
                    >
                      {{ item.status === 'COMPLETED' || item.status === 'PAID' ? 'Lunas' : item.status }}
                    </span>
                  </td>
                  <td class="py-3 px-3 text-right">
                    <div class="flex justify-end gap-1 opacity-0 transition-opacity group-hover:opacity-100 group-focus-within:opacity-100 max-md:opacity-100">
                      <button
                        @click="openPriceOverride(item)"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-surface-container text-primary transition-colors hover:bg-secondary-fixed"
                        title="Ubah Harga Sesi"
                        aria-label="Ubah Harga Sesi"
                      >
                        <span class="material-symbols-outlined text-[16px]">tune</span>
                      </button>
                      <button
                        @click="unlockDecoration(item)"
                        :disabled="isUnlockingDecoration"
                        class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-warning-container text-on-warning-container transition-colors hover:bg-warning disabled:opacity-50"
                        title="Buka Kunci Dekorasi"
                        aria-label="Buka Kunci Dekorasi"
                      >
                        <span class="material-symbols-outlined text-[16px]">lock_open</span>
                      </button>
                    </div>
                  </td>
                </tr>
                <!-- Empty sessions -->
                <tr v-if="!sessions.length">
                  <td colspan="6" class="py-8 text-center text-xs text-on-surface-variant">
                    <span class="material-symbols-outlined text-[28px] block mb-1 opacity-40">inbox</span>
                    Belum ada sesi hari ini
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </div>

    <!-- ==================== MODAL: EXPORT REPORT ==================== -->
    <div v-if="showExportModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm animate-fade">
      <div class="w-full max-w-md bg-surface-container-lowest rounded-[20px] border border-surface-container-high/80 shadow-soft-xl p-6 sm:p-8">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-surface-container-high/60">
          <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-2xl bg-secondary-fixed text-primary flex items-center justify-center">
              <span class="material-symbols-outlined text-[20px]">download</span>
            </div>
            <div>
              <h3 class="text-sm font-bold text-primary">Unduh Laporan Operasional</h3>
              <p class="text-[11px] text-on-surface-variant">Ekspor riwayat transaksi &amp; cetak bilik</p>
            </div>
          </div>
          <button @click="showExportModal = false" class="text-on-surface-variant hover:text-primary">
            <span class="material-symbols-outlined text-[20px]">close</span>
          </button>
        </div>

        <div class="space-y-4 text-xs">
          <p class="text-xs text-on-surface-variant">Format: CSV (.csv)</p>

          <div>
            <label class="block font-bold text-primary mb-1.5 text-[11px]">Rentang Waktu</label>
            <select v-model="exportForm.range" class="w-full p-2.5 rounded-xl bg-surface border border-surface-container-high text-xs text-primary outline-none">
              <option value="today">Hari Ini</option>
              <option value="7days">7 Hari Terakhir</option>
              <option value="30days">Bulan Ini</option>
              <option value="all">100 Sesi Terakhir</option>
            </select>
          </div>

          <div v-if="isExporting" class="pt-2">
            <div class="flex justify-between text-[11px] font-semibold text-primary mb-1">
              <span>Menyusun file laporan...</span>
              <span class="tabular-nums">{{ exportProgress }}%</span>
            </div>
            <div class="w-full h-2 rounded-full bg-surface-container overflow-hidden">
              <div
                class="h-full bg-secondary rounded-full transition-colors duration-300"
                :style="{ width: exportProgress + '%' }"
              ></div>
            </div>
          </div>
        </div>

        <div class="mt-6 pt-4 border-t border-surface-container-high/60 flex items-center justify-end gap-3">
          <button
            @click="showExportModal = false"
            :disabled="isExporting"
            class="px-4 py-2 rounded-full text-xs font-semibold text-on-surface-variant hover:text-primary"
          >
            Batal
          </button>
          <button
            @click="processExportReport"
            :disabled="isExporting"
            class="px-5 py-2.5 rounded-full bg-primary-container text-on-primary text-xs font-bold shadow-soft-sm hover:opacity-95 flex items-center gap-1.5"
          >
            <span v-if="isExporting" class="material-symbols-outlined text-[16px] animate-spin">progress_activity</span>
            <span v-else class="material-symbols-outlined text-[16px]">file_download</span>
            <span>{{ isExporting ? 'Memproses...' : 'Unduh Sekarang' }}</span>
          </button>
        </div>
      </div>
    </div>

    <!-- ==================== MODAL: PRICE OVERRIDE ==================== -->
    <div v-if="showPriceOverrideModal" class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm animate-fade">
      <div class="w-full max-w-md bg-surface-container-lowest rounded-[20px] border border-surface-container-high/80 shadow-soft-xl p-6 sm:p-8">
        <div class="flex items-center justify-between pb-4 mb-4 border-b border-surface-container-high/60">
          <div class="flex items-center gap-2.5">
            <div class="w-9 h-9 rounded-2xl bg-warning-container text-on-warning-container flex items-center justify-center">
              <span class="material-symbols-outlined text-[20px]">price_change</span>
            </div>
            <div>
              <h3 class="text-sm font-bold text-primary">Override Harga Sesi</h3>
              <p class="text-[11px] text-on-surface-variant tabular-nums">Sesi #{{ selectedSessionForOverride?.id }}</p>
            </div>
          </div>
          <button @click="showPriceOverrideModal = false" class="text-on-surface-variant hover:text-primary">
            <span class="material-symbols-outlined text-[20px]">close</span>
          </button>
        </div>

        <div class="space-y-4 text-xs">
          <div class="p-3.5 rounded-2xl bg-surface-container-low border border-surface-container-high/60 flex justify-between items-center">
            <div>
              <p class="font-bold text-primary">{{ selectedSessionForOverride?.preset }}</p>
              <p class="text-[11px] text-on-surface-variant">{{ selectedSessionForOverride?.customer }}</p>
            </div>
            <div class="text-right">
              <span class="text-[11px] text-on-surface-variant block font-bold">Harga Saat Ini</span>
              <span class="text-sm font-bold text-primary tabular-nums">{{ formatRupiah(selectedSessionForOverride?.amount || 0) }}</span>
            </div>
          </div>

          <div>
            <label class="block font-bold text-primary mb-1.5 text-[11px]">Harga Baru (Rp)</label>
            <input
              v-model.number="newPriceInput"
              type="number"
              min="0"
              step="5000"
              class="w-full p-3 rounded-2xl bg-surface border border-surface-container-high text-sm font-bold text-primary outline-none focus:border-secondary tabular-nums"
            />
          </div>

          <div class="flex gap-2">
            <button
              @click="applyQuickDiscount(0.5)"
              class="flex-1 py-1.5 rounded-xl bg-surface-container text-primary font-semibold text-[11px] hover:bg-secondary-fixed transition-colors"
            >
              Diskon 50%
            </button>
            <button
              @click="applyQuickDiscount(0)"
              class="flex-1 py-1.5 rounded-xl bg-surface-container text-primary font-semibold text-[11px] hover:bg-secondary-fixed transition-colors"
            >
              Gratis (VIP)
            </button>
          </div>

        </div>

        <div class="mt-6 pt-4 border-t border-surface-container-high/60 flex items-center justify-end gap-3">
          <button
            @click="showPriceOverrideModal = false"
            class="px-4 py-2 rounded-full text-xs font-semibold text-on-surface-variant hover:text-primary"
          >
            Batal
          </button>
          <button
            @click="confirmPriceOverride"
            :disabled="isSavingPrice"
            class="px-5 py-2.5 rounded-full bg-primary-container text-on-primary text-xs font-bold shadow-soft-sm hover:opacity-95 disabled:opacity-50 whitespace-nowrap"
          >
            {{ isSavingPrice ? 'Menyimpan...' : 'Terapkan Perubahan' }}
          </button>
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
