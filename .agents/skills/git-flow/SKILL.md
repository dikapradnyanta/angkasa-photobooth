---
name: angkasabooth-git-flow
description: >
  Panduan lengkap Git Flow untuk proyek AngkasaBooth. Aktifkan skill ini
  saat developer bertanya tentang cara membuat branch, format commit, cara
  membuat PR, ketika developer mengonfirmasi PR siap dibuat, atau saat ada
  konflik branching. Juga aktif saat PM bertanya tentang proses merge ke
  staging atau main dan saat diminta membuat pesan PR.
---

# AngkasaBooth Git Flow Skill

## Aturan Dasar

1. **Branch default dev:** `staging` (bukan `main`)
2. **Tidak ada commit langsung** ke `staging` atau `main`
3. **Setiap task** punya branch sendiri dengan ID Notion
4. **PR wajib** CI hijau sebelum bisa di-merge

---

## Alur Kerja Developer (Step by Step)

### 1. Ambil Task dari Notion
- Buka [Task Board](https://app.notion.com/p/Angkasa-Booth-3dc1d2eab4df81c598f7d5158ca7d86d)
- Pilih task berstatus "To Do" dan assign ke diri sendiri
- Ubah status ke "In Progress"
- Catat ID task (format: `AB-XX`)

### 2. Buat Branch Baru
```bash
git checkout staging
git pull origin staging
git checkout -b feature/nama-fitur-AB-XX
```

Contoh nyata:
```bash
git checkout -b feature/kamera-live-getUserMedia-AB-03
git checkout -b fix/upload-timeout-cloudinary-AB-15
git checkout -b chore/setup-pinia-stores-AB-07
```

### 3. Kerjakan & Commit
```bash
git add <file-spesifik>  # Jangan "git add ." sembarangan
git commit -m "feat(booth): implementasi preview kamera getUserMedia AB-03"
```

### 4. Push dan Buat PR
```bash
git push origin feature/nama-fitur-AB-XX
```
Lalu buka GitHub → "Compare & pull request" → isi template PR.

### 4b. Buat Pesan PR Otomatis Setelah Dikonfirmasi

Ketika user mengonfirmasi PR siap (misalnya "PR siap", "buat PR sekarang", "lanjut buat PR"), langsung buatkan judul dan pesan PR tanpa menunggu diminta lagi.

Sebelum menulis pesan:

1. Cek `git status --short --branch`, `git log --oneline <base>..HEAD`, dan `git diff --stat <base>...HEAD`.
2. Tentukan base PR:
   - PR developer/feature/fix → `staging`.
   - PR release/PM → `main`, dengan source `staging`.
3. Untuk PR release, jika commit terbaru belum ada di `staging`, sebutkan eksplisit bahwa branch fitur harus di-merge ke `staging` terlebih dahulu.
4. Isi template dari diff dan log aktual. Jangan mengklaim CI hijau, QA selesai, atau console bersih jika belum diverifikasi; beri tanda untuk QA pada bagian yang belum terbukti.
5. Tampilkan judul + body PR untuk disetujui user. Buat PR sungguhan hanya jika user meminta atau menyetujui.

**Template pesan PR:**

```md
## 📋 Notion Task

**Task:** [AB-XX — Nama Task](https://app.notion.com/p/Angkasa-Booth-3dc1d2eab4df81c598f7d5158ca7d86d)
**Fase:** <!-- F1 Fondasi / F2 Lanjutan -->
**Area:** <!-- Frontend / Backend / Integrasi -->

---

## 📝 Ringkasan Perubahan

<!-- Jelaskan APA yang berubah dan MENGAPA -->

-
-

## 🔍 Jenis Perubahan

- [ ] ✨ Feature baru
- [ ] 🐛 Bugfix
- [ ] 🔧 Chore / Refactor
- [ ] 📚 Dokumentasi
- [ ] 🚨 Hotfix (urgent)

## ✅ Acceptance Criteria

<!-- Salin dari Notion task. Centang hanya yang sudah terbukti -->

- [ ] ...
- [ ] ...
- [ ] UI sesuai desain di Design System / Figma
- [ ] Tidak ada error di console (browser/server)

## 🧪 Cara Test

<!-- Langkah singkat untuk QA/reviewer melakukan testing -->

1.
2.
3.

## 🖼️ Screenshot / Demo (jika ada perubahan UI)

<!-- Drag & drop screenshot atau GIF di sini -->

---

## 📌 Checklist Developer

- [ ] Kode sudah di-lint (`npm run lint` / `./vendor/bin/pint`)
- [ ] Sudah menulis / update unit test jika diperlukan
- [ ] `.env.example` sudah diupdate jika ada env baru
- [ ] Branch mengikuti konvensi (`feature/`, `fix/`, `chore/`)
- [ ] CI passing (semua check di atas hijau)
- [ ] Sudah self-review kode sendiri sebelum minta review
```

Gunakan pola judul:

```text
<type>: <deskripsi singkat> <AB-ID>
```

Untuk PR release/staging → main, gunakan:

```text
Release AB-XX — [tanggal]
```

### 5. Update Status Notion
Setelah PR dibuat: ubah status task dari "In Progress" ke "Review/QA"

---

## Format Branch

| Jenis | Format | Contoh |
|-------|--------|--------|
| Fitur baru | `feature/<deskripsi>-AB-<id>` | `feature/login-google-AB-12` |
| Bugfix | `fix/<deskripsi>-AB-<id>` | `fix/session-token-null-AB-33` |
| Chore/Setup | `chore/<deskripsi>-AB-<id>` | `chore/setup-cicd-AB-55` |
| Hotfix urgent | `hotfix/<deskripsi>-AB-<id>` | `hotfix/payment-crash-AB-78` |

---

## Format Commit (Conventional Commits)

```
<type>(<scope>): <deskripsi singkat> <AB-ID>
```

**Types:**
- `feat` — fitur baru
- `fix` — perbaikan bug
- `chore` — setup, config, maintenance
- `docs` — dokumentasi
- `test` — test baru/update
- `refactor` — refactor tanpa perubahan behavior
- `style` — formatting, linting

**Scopes (per area):**
- Backend: `api`, `auth`, `session`, `payment`, `model`
- Frontend: `booth`, `decoration`, `dashboard`, `ui`, `store`

**Contoh commit yang baik:**
```
feat(api): tambah endpoint POST /sessions dengan validasi AB-22
fix(booth): perbaiki kamera tidak menyala di Firefox AB-31
chore(deps): update mongodb/laravel-mongodb ke v5 AB-55
docs(api): tambah contoh response di API Reference AB-55
test(auth): unit test middleware role admin AB-23
```

---

## Conflict Resolution

Jika branch ketinggalan dari staging:
```bash
git checkout feature/nama-fitur-AB-XX
git fetch origin
git rebase origin/staging   # Preferred (lebih clean history)
# atau: git merge origin/staging
```

Jika ada conflict:
1. Buka file conflict, selesaikan secara manual
2. `git add <file-resolved>`
3. `git rebase --continue` (atau `git commit` jika merge)
4. Force push: `git push --force-with-lease origin feature/nama`

---

## PM Workflow (Merge ke Production)

Setelah sprint review selesai dan semua task "Done":
```bash
# Buat PR dari staging ke main via GitHub UI
# Judul: "Release vX.X — Sprint N — [tanggal]"
# Isi dengan ringkasan fitur yang masuk
# Gunakan template pesan PR dari bagian 4b
```

Setelah CI hijau dan QA approve → **squash merge** ke `main`.
