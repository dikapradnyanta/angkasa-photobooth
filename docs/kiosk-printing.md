# 🖨️ Panduan Integrasi Printer Hardware & Kiosk Printing (AB-71)

> **Task Board:** [AB-71 — Integrasi printer (cetak foto final)](https://app.notion.com/p/Integrasi-printer-cetak-foto-final-3f11d2eab4df8157abdae78d19de8e25)  
> **Modul / Area:** Booth Web App / Integrasi  
> **Hardware Target:** DNP DS-RX1HS Dye-Sublimation Photo Printer  
> **Ukuran Media Standar:** Photostrip 2x6 inci (2 lembar per potong 4x6 inci) & Grid 4x6 inci  

---

## 🎯 Pendekatan Arsitektur

Pada rilis versi Web Kiosk saat ini, pencetakan lembar fisik photobooth mengintegrasikan fungsi native browser `window.print()` yang dikombinasikan dengan:
1. **CSS `@page` & Media Print Presisi:** Memastikan hanya elemen `#printable-photostrip` yang dicetak dengan ukuran akurat 2x6 inci tanpa margin, header URL, atau footer tanggal browser.
2. **Event `beforeprint` & `afterprint`:** Secara otomatis mencatat timestamp `print_requested_at` saat perintah cetak dikirim ke print spooler operating system.
3. **Mode Silent Kiosk Printing:** Memanfaatkan flag bawaan Google Chrome / Chromium agar dialog konfirmasi cetak tidak muncul dan proses cetak berjalan otomatis dan instan (*zero-click print*).

---

## 🚀 Menjalankan Booth dalam Mode Silent Kiosk-Printing

Agar pengunjung tidak perlu melihat dialog popup print sistem, jalankan browser Google Chrome pada komputer operator kiosk menggunakan flag berikut:

### Di Linux / Ubuntu Kiosk:
```bash
google-chrome \
  --kiosk \
  --kiosk-printing \
  --disable-pinch \
  --overscroll-history-navigation=0 \
  http://localhost:5173
```

### Di Windows (Shortcut Target):
```cmd
"C:\Program Files\Google\Chrome\Application\chrome.exe" --kiosk --kiosk-printing http://localhost:5173
```

### Di macOS:
```bash
/Applications/Google\ Chrome.app/Contents/MacOS/Google\ Chrome \
  --kiosk \
  --kiosk-printing \
  http://localhost:5173
```

> 💡 **Catatan Driver DNP:**
> Pastikan printer **DNP DS-RX1** sudah dijadikan **Default Printer** pada sistem operasi kiosk, dan ukuran kertas default diatur ke **2x6 inch (Cut 2x6)**.

---

## 🎨 Spesifikasi CSS Cetak Fisik

Aturan cetak didefinisikan secara deklaratif di `frontend/booth/src/views/KioskView.vue`:

```css
@media print {
  @page {
    size: 2in 6in;
    margin: 0;
  }

  body {
    visibility: hidden !important;
  }

  #printable-photostrip,
  #printable-photostrip * {
    visibility: visible !important;
  }

  #printable-photostrip {
    position: fixed !important;
    left: 0 !important;
    top: 0 !important;
    width: 2in !important;
    height: 6in !important;
    padding: 0.15in !important;
    -webkit-print-color-adjust: exact !important;
    print-color-adjust: exact !important;
  }
}
```

---

## ✅ Verifikasi & Telemetri

1. Ketika status sesi beralih ke `print-success`, event `window.print()` dipicu secara otomatis.
2. Timestamp permintaan cetak dicatat ke dalam variabel `printRequestedAt` (`print_requested_at`).
3. Notifikasi toast visual mengonfirmasi bahwa sinyal cetak berhasil dikirimkan ke hardware printer.

