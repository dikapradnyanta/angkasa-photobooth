---
name: angkasabooth-git-flow
description: >
  Panduan lengkap Git Flow untuk proyek AngkasaBooth. Aktifkan skill ini
  saat developer bertanya tentang cara membuat branch, format commit, cara
  membuat PR, atau saat ada konflik branching. Juga aktif saat PM bertanya
  tentang proses merge ke staging atau main.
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
```

Setelah CI hijau dan QA approve → **squash merge** ke `main`.
