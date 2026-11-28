# 🐳 Panduan Docker — AngkasaBooth Backend

## Prerequisites

- Docker Desktop (sudah terinstall dan running)
- File `backend/.env` sudah diisi (copy dari `.env.example`)

---

## 🚀 Quick Start (Local Dev)

```bash
# 1. Setup awal (pertama kali)
./dev.sh setup

# 2. Jalankan (setelah setup)
./dev.sh up

# 3. Cek status
docker compose ps

# 4. Health check
curl http://localhost:8000/api/health
```

---

## 📦 Struktur Docker

```
angkasabooth/
├── docker-compose.yml           # Dev compose
├── docker-compose.staging.yml   # Staging overlay
├── docker/
│   └── nginx/
│       ├── default.conf         # Nginx config (dev)
│       └── staging.conf         # Nginx config (staging + SSL)
└── backend/
    ├── Dockerfile               # Multi-stage: base → dev/prod
    └── docker/php/              # PHP config used by the Dockerfile
        ├── php-dev.ini          # PHP config (dev)
        ├── php-prod.ini         # PHP config (prod/staging)
        └── xdebug.ini           # Xdebug config (dev)
```

---

## 🔧 Perintah Umum

| Perintah | Keterangan |
|----------|-----------|
| `./dev.sh up` | Start semua container |
| `./dev.sh down` | Stop semua container |
| `./dev.sh artisan migrate` | Jalankan migration |
| `./dev.sh test` | Jalankan semua test |
| `./dev.sh test-coverage` | Test + coverage report |
| `./dev.sh pint` | Fix code style |
| `./dev.sh shell` | Masuk ke container shell |
| `./dev.sh logs` | Lihat semua logs |

---

## 🐳 Multi-stage Build

| Stage | Target | Keterangan |
|-------|--------|-----------|
| `base` | — | PHP 8.3 + MongoDB ext + Composer |
| `development` | `--target development` | + Xdebug, source dimount via volume |
| `production` | `--target production` | OPcache, no Xdebug, source di-copy ke image |

### Build manual:
```bash
# Dev image
docker build --target development -t angkasabooth-app:dev ./backend

# Prod image
docker build --target production -t angkasabooth-app:prod ./backend
```

---

## 🌐 Ports

| Port | Service |
|------|---------|
| `8000` | Nginx → Laravel API |

---

## 🔗 MongoDB Atlas

Database **tidak** dijalankan sebagai Docker container.  
Semua environment (dev, staging, prod) menggunakan **MongoDB Atlas** (cloud).

Konfigurasi di `backend/.env`:
```env
MONGODB_URI=mongodb+srv://USER:PASS@cluster.mongodb.net/?retryWrites=true&w=majority
MONGODB_DATABASE=angkasabooth_dev  # atau _staging, _prod
```

---

## 🚀 Staging Deploy

Deploy staging menggunakan docker compose overlay:

```bash
# Di server staging (otomatis via GitHub Actions CI/CD):
docker compose -f docker-compose.yml -f docker-compose.staging.yml up -d --build
```
