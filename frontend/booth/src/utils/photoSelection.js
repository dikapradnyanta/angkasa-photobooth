/**
 * Pilihan foto otomatis pada layar "Pilih foto".
 *
 * Sesi foto ulang menyisipkan foto baru di akhir daftar, jadi foto terbaru
 * yang terpilih otomatis — pratinjau tidak lagi menampilkan foto sesi lama.
 *
 * @param {{id: string, src: string, label: string}[]} items seluruh foto (sesi lama + sesi ulang)
 * @param {number} required jumlah foto yang harus dipilih
 * @returns {string[]} id foto yang terpilih
 */
export function autoPickedIds(items, required) {
  const list = Array.isArray(items) ? items : []
  if (!list.length || required <= 0) return []
  return list.slice(-required).map(item => item.id)
}
