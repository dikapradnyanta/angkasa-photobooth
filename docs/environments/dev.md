# 🖥️ Environment: Local Development

## Tujuan
Environment yang digunakan developer saat mengerjakan fitur di branch `feature/*`, `fix/*`, atau `chore/*`.

## Setup Backend (Laravel)

1. Clone repo dan masuk ke folder backend:
   ```bash
   git clone git@github.com:dikapradnyanta/angkasa-photobooth.git
   cd angkasa-photobooth/backend
   ```

2. Install dependencies:
   ```bash
   composer install
   ```

3. Buat file environment:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. Isi variabel di `.env`:
   ```env
   APP_ENV=local
   APP_DEBUG=true
   APP_URL=http://localhost:8000

   MONGODB_URI=mongodb://localhost:27017
   MONGODB_DATABASE=angkasabooth_dev

   CLOUDINARY_CLOUD_NAME=your_cloud_name
   CLOUDINARY_API_KEY=your_api_key
   CLOUDINARY_API_SECRET=your_api_secret

   MIDTRANS_SERVER_KEY=SB-Mid-server-xxx
   MIDTRANS_CLIENT_KEY=SB-Mid-client-xxx
   MIDTRANS_IS_PRODUCTION=false

   REVERB_APP_ID=local
   REVERB_APP_KEY=local-key
   REVERB_APP_SECRET=local-secret
   ```

5. Jalankan server:
   ```bash
   php artisan serve
   # Backend berjalan di http://localhost:8000
   ```

## Setup Frontend (Vue.js)

Setiap frontend mempunyai `.env.local` sendiri (boleh juga `.env`):

```bash
# frontend/booth/.env.local
VITE_API_URL=http://localhost:8000/api
VITE_CLOUDINARY_CLOUD=your_cloud_name

# frontend/dashboard/.env.local
VITE_API_URL=http://localhost:8000/api

# frontend/decoration/.env.local
VITE_API_URL=http://localhost:8000/api
VITE_REVERB_HOST=localhost
VITE_REVERB_PORT=8080
```

> Kalau `VITE_API_URL` tidak di-set, `frontend/shared/src/config/urls.js` memilih
> URL sendiri berdasarkan hostname: `localhost` → lokal, `staging-*` → staging,
> selain itu → production.

Jalankan:
```bash
cd frontend/booth && npm run dev     # http://localhost:5173
cd frontend/dashboard && npm run dev # http://localhost:5174
cd frontend/decoration && npm run dev # http://localhost:5175
```

> Service worker **tidak** aktif di mode dev (`registerServiceWorker()` melewati
> `import.meta.env.DEV`). Untuk menguji perilaku PWA/offline, gunakan
> `npm run build && npm run preview`. Detail: [`docs/decoration/pwa-canvas-editor.md`](../decoration/pwa-canvas-editor.md).

## Git Flow untuk Developer

```bash
# Mulai fitur baru dari staging
git checkout staging
git pull origin staging
git checkout -b feature/nama-fitur-AB-XX

# Kerjakan fitur...
git add .
git commit -m "feat(booth): tambah preview kamera live AB-XX"

# Push dan buat PR ke staging
git push origin feature/nama-fitur-AB-XX
# Buka GitHub → buat PR → isi template
```

## Konvensi Commit

Format: `<type>(<scope>): <deskripsi singkat> <ID>`

| Type | Kapan |
|------|-------|
| `feat` | Fitur baru |
| `fix` | Bugfix |
| `chore` | Setup, config, refactor |
| `docs` | Perubahan dokumentasi |
| `test` | Menambah / update test |

Contoh:
- `feat(booth): tambah upload foto ke Cloudinary AB-12`
- `fix(api): perbaiki response 401 di middleware auth AB-33`
- `chore(ci): setup GitHub Actions backend AB-55`
