# Workflow Rules — AngkasaBooth

Aturan proses tim yang berlaku untuk developer, PM, dan QA.
AI assistant harus menegakkan aturan ini saat diminta review atau setup.

---

## Siklus Kerja (Sprint 2 Minggu)

```
Senin-Selasa   : Sprint Planning — pilih task dari Backlog ke Sprint
Rabu-Jumat     : Development — developer kerjakan task
Senin (berikut): Sprint Review — demo ke PM/stakeholder
Selasa         : Sprint Retrospective — evaluasi proses
```

## Task Board Workflow

```
Backlog → To Do (masuk sprint) → In Progress → Review/QA → Done
```

**Aturan perpindahan status:**
- `Backlog → To Do`: PM pindahkan saat sprint planning
- `To Do → In Progress`: Developer saat mulai mengerjakan
- `In Progress → Review/QA`: Developer saat PR dibuat
- `Review/QA → Done`: PM/QA setelah semua criteria terpenuhi

**TIDAK BOLEH:**
- Developer memindahkan sendiri ke "Done"
- Melewati tahap "Review/QA"
- PR merged tanpa CI hijau

---

## Pull Request Process

1. **Developer** buat PR dari `feature/xxx` ke `staging`
2. Isi **PR template** lengkap (Notion task, acceptance criteria, cara test)
3. CI otomatis jalan (lint + test + build)
4. **Minta review** dari minimal 1 developer lain
5. **PM/QA** test di staging setelah CI hijau
6. PM **approve** dan **merge** ke staging
7. Setelah sprint review, PM buat PR dari `staging` ke `main`

## Naming Conventions

### Branch
```
feature/kamera-live-AB-03
fix/upload-cloudinary-timeout-AB-15
chore/setup-cicd-AB-55
hotfix/payment-callback-null-AB-78
```

### Commit Message
Gunakan **Conventional Commits**:
```
feat(booth): implementasi getUserMedia untuk kamera live AB-03
fix(api): handle null response dari Midtrans webhook AB-78
chore(deps): update Laravel ke 11.x AB-55
test(session): tambah unit test create session AB-22
```

---

## Secrets & Environment Management

### Aturan Wajib
- **TIDAK PERNAH** commit `.env` atau file berisi credentials
- Semua secrets production/staging disimpan di **GitHub Secrets**
- Developer lokal menggunakan `.env.local` (sudah di `.gitignore`)
- `.env.example` selalu diupdate jika ada env baru

### Menambah Env Baru
1. Tambahkan ke `.env.example` dengan nilai placeholder
2. Tambahkan ke GitHub Secrets (minta DevOps/PM)
3. Update `docs/environments/dev.md` dengan panduan pengisian
4. Sebutkan di PR description

---

## Code Review Guidelines

### Sebagai Reviewer
- Review dalam **24 jam** setelah PR dibuat
- Fokus pada: logika bisnis, security, performance, maintainability
- Gunakan prefix komentar: `MUST:` (wajib fix), `SUGGEST:` (rekomendasi), `NIT:` (minor)
- Approve jika: CI hijau + tidak ada `MUST` yang belum direspons

### Sebagai Author
- Respond semua komentar sebelum minta re-review
- Jangan resolve komentar `MUST` tanpa fix kode
- Gunakan "Resolve conversation" hanya setelah fix diapply

---

## QA Checklist (PM / QA)

Sebelum approve PR ke `staging`:
- [ ] CI Pipeline hijau (semua workflow)
- [ ] Test manual sesuai "Cara Test" di PR
- [ ] Semua acceptance criteria Notion tercentang
- [ ] Tidak ada console error di browser DevTools
- [ ] Tidak ada Laravel error di storage/logs/laravel.log
- [ ] Response API sesuai kontrak di API Reference Notion
- [ ] UI sesuai design system (warna, font, spacing)

Sebelum merge `staging` → `main`:
- [ ] Semua task sprint status "Done"
- [ ] Demo ke stakeholder sukses
- [ ] Backup database production sudah dilakukan
- [ ] Rollback plan sudah disiapkan
