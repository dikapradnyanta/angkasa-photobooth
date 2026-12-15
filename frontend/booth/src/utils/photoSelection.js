/**
 * Pilihan foto otomatis pada layar "Pilih foto".
 *
 * Default memakai foto sesi pertama (paling awal di daftar). Sesi foto ulang
 * menambah foto di akhir daftar, jadi foto baru tidak menimpa pilihan lama —
 * pengguna tetap bisa menukar pilihannya sendiri.
 *
 * @param {{id: string, src: string, label: string}[]} items seluruh foto (sesi lama + sesi ulang)
 * @param {number} required jumlah foto yang harus dipilih
 * @returns {string[]} id foto yang terpilih
 */
export function defaultPickedIds(items, required) {
  const list = Array.isArray(items) ? items : []
  if (!list.length || required <= 0) return []
  return list.slice(0, required).map(item => item.id)
}
