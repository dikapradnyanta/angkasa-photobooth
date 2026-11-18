# Panduan Setup Staging di Azure VM (Azure for Students)

Panduan ini membawa kamu dari akun Azure kosong sampai **deploy otomatis ke staging** lewat GitHub Actions.
Targetnya `https://staging-api.angkasabooth.app` (sesuai `docs/environments/staging.md`).

Letakkan file ini di `docs/environments/azure-staging.md` kalau mau disimpan di repo.

---

## 0. Perbaiki dulu 4 hal di repo (wajib sebelum deploy)

Ini hasil membaca `docker-compose*.yml`, `backend/Dockerfile`, dan `docker/nginx/staging.conf`.
Tanpa ini, deploy pertama hampir pasti gagal.

1. **`COPY docker/php/...` di `backend/Dockerfile` tidak akan ketemu.**
   Compose memakai `context: ./backend`, sedangkan folder `docker/php/` ada di root repo (di luar context).
   Akibatnya `docker compose build` gagal di tahap `COPY docker/php/php-prod.ini`.
   Perbaikan paling sederhana: pindahkan `docker/php/` ke `backend/docker/php/` (path di Dockerfile tetap `docker/php/...`).

2. **Source code tetap ter-mount di staging.**
   Compose menggabungkan daftar `volumes`, jadi `./backend:/var/www/html` dari `docker-compose.yml` tidak hilang
   walau komentar di file staging bilang "tidak mount source code".
   Kalau Docker Compose kamu v2.24+, pakai `volumes: !override [...]` di service `app` dan `nginx` pada
   `docker-compose.staging.yml`. Untuk nginx, file `public/` perlu tersedia; opsi paling mudah adalah
   tetap mount `./backend` ke nginx (read-only) dan hanya `app` yang memakai isi image.

3. **Belum ada container Reverb dan queue worker.**
   Compose hanya punya `app` (PHP-FPM) dan `nginx`. Kalau fitur realtime dan pembayaran butuh itu,
   tambahkan service terpisah nanti (`php artisan reverb:start`, `php artisan queue:work`).

4. **`routes/api.php` belum dimuat** (`bootstrap/app.php` belum punya `api:`) dan paket Sanctum belum ada di
   `composer.json`. Health check `/api/health` baru bisa dites setelah ini diperbaiki.

Setelah deploy pertama berhasil, jalankan lagi `php artisan config:cache` setiap kali `.env` di server berubah.

---

## 1. Aktifkan Azure for Students

1. Buka halaman Azure for Students, klik daftar, lalu login dengan akun Microsoft.
2. Verifikasi lewat **email kampus** (kode dikirim ke email itu). Tidak perlu kartu kredit.
3. Hasilnya: kredit $100 untuk 1 tahun, bisa diperbarui tiap tahun selama masih mahasiswa aktif.
4. Satu langganan per mahasiswa, jadi pakai akun Microsoft yang akan kamu pakai terus.

---

## 2. Buat VM

Di portal Azure: **Virtual machines → Create → Azure virtual machine**.

| Pengaturan | Nilai |
|---|---|
| Subscription | Azure for Students |
| Region | Southeast Asia (Singapore), terdekat ke Indonesia. Kalau ukuran VM tidak tersedia, coba region lain. |
| Image | Ubuntu Server 24.04 LTS (atau 22.04 LTS) |
| Size | **B2s (2 vCPU, 4 GB)** lebih nyaman untuk `docker build`. B1s (1 GB) bisa, tapi wajib tambah swap (langkah 5). |
| Authentication | SSH public key |
| Username | `azureuser` (atau pilihanmu) |
| Public inbound ports | SSH (22) dulu, sisanya diatur di langkah 3 |

Cek harga per jam di portal sebelum klik Create, lalu hitung berapa lama $100 akan cukup.
VM yang menyala 24 jam akan memakan kredit jauh lebih cepat daripada VM yang dimatikan saat tidak dipakai.

Setelah VM jadi:
- **Jadikan IP publik static**: VM → Networking → klik Public IP → Configuration → Assignment: **Static**.
  IP ini dipakai untuk DNS dan allowlist MongoDB Atlas, jadi tidak boleh berubah.
- Simpan file `.pem` dari Azure (private key untuk login pertama) di tempat aman.

---

## 3. Buka port di firewall (Network Security Group)

VM → **Networking → Add inbound port rule**. Buka:

| Port | Untuk |
|---|---|
| 22 | SSH (idealnya batasi ke IP kamu, bukan Any) |
| 80 | HTTP (redirect dan verifikasi sertifikat) |
| 443 | HTTPS |

---

## 4. Arahkan domain ke VM

Di penyedia domain (Name.com / Namecheap, dari Student Pack), buat **A record**:

| Host | Tipe | Nilai |
|---|---|---|
| `staging-api` | A | IP publik VM |

Cek sebelum lanjut (harus keluar IP VM, bisa butuh beberapa menit sampai jam):

```bash
nslookup staging-api.angkasabooth.app
```

Domain `angkasabooth.app` harus milikmu. Kalau belum, klaim dulu lewat Student Pack
atau pakai domain lain, lalu ganti `server_name` dan path sertifikat di `docker/nginx/staging.conf`.

---

## 5. Siapkan server

Login: `ssh -i /path/ke/key.pem azureuser@IP_VM`

```bash
# Update
sudo apt update && sudo apt -y upgrade

# Docker (script resmi Docker)
curl -fsSL https://get.docker.com | sudo sh
sudo usermod -aG docker $USER
# keluar lalu login lagi supaya grup docker aktif, cek dengan: docker ps

# Certbot untuk SSL
sudo apt install -y certbot

# (Wajib jika pakai VM 1 GB, bagus juga untuk 4 GB) swap 2 GB
sudo fallocate -l 2G /swapfile
sudo chmod 600 /swapfile
sudo mkswap /swapfile
sudo swapon /swapfile
echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab

# Folder aplikasi (harus sama dengan path di workflow CI)
sudo mkdir -p /var/www/angkasabooth
sudo chown $USER:$USER /var/www/angkasabooth
```

---

## 6. Ambil kode ke server

CI men-deploy dengan `git pull origin staging` di `/var/www/angkasabooth`, jadi repo harus sudah ter-clone di sana
dan berada di branch `staging`.

Kalau repo **private**, pakai deploy key khusus (read-only):

```bash
ssh-keygen -t ed25519 -f ~/.ssh/github_deploy -C "azure-staging-deploy" -N ""
cat ~/.ssh/github_deploy.pub
```

Salin hasilnya ke GitHub: repo → **Settings → Deploy keys → Add deploy key** (jangan centang write access).
Lalu:

```bash
cat >> ~/.ssh/config <<'EOF'
Host github.com
  IdentityFile ~/.ssh/github_deploy
  IdentitiesOnly yes
EOF
chmod 600 ~/.ssh/config

git clone -b staging git@github.com:dikapradnyanta/angkasa-photobooth.git /var/www/angkasabooth
```

(Kalau repo public, cukup `git clone -b staging https://github.com/dikapradnyanta/angkasa-photobooth.git /var/www/angkasabooth`.)

---

## 7. Isi `.env` di server

CI **tidak** membuat `.env` untuk kamu, jadi file ini dibuat manual sekali di server:

```bash
cd /var/www/angkasabooth/backend
cp .env.example .env
nano .env
```

Yang wajib diubah:

```
APP_ENV=staging
APP_DEBUG=false
APP_URL=https://staging-api.angkasabooth.app
MONGODB_URI=...            # connection string Atlas (staging)
MONGODB_DATABASE=angkasabooth_staging
CLOUDINARY_*=...
MIDTRANS_*=...             # key sandbox
SANCTUM_STATEFUL_DOMAINS=staging.angkasabooth.app,staging-dashboard.angkasabooth.app,staging-deco.angkasabooth.app
```

Penting untuk MongoDB Atlas: tambahkan **IP publik VM** di Atlas → **Network Access → Add IP Address**.
Tanpa ini, backend tidak bisa terhubung ke database.

`APP_KEY` dibuat setelah container jalan (langkah 9). Jangan commit `.env` ke Git.

---

## 8. Dapatkan sertifikat SSL (sebelum menjalankan Nginx)

`staging.conf` meminta sertifikat di `/etc/letsencrypt/live/staging-api.angkasabooth.app/`.
Nginx akan gagal start kalau file itu belum ada, jadi ambil sertifikatnya dulu saat port 80 masih kosong:

```bash
sudo certbot certonly --standalone -d staging-api.angkasabooth.app
```

Pembaruan otomatis: certbot memasang timer sendiri, tapi mode `--standalone` butuh port 80 bebas.
Supaya pembaruan tidak bentrok dengan Nginx, buat dua hook ini:

```bash
sudo tee /etc/letsencrypt/renewal-hooks/pre/stop-nginx.sh >/dev/null <<'EOF'
#!/bin/sh
docker stop angkasabooth_nginx_staging || true
EOF
sudo tee /etc/letsencrypt/renewal-hooks/post/start-nginx.sh >/dev/null <<'EOF'
#!/bin/sh
docker start angkasabooth_nginx_staging || true
EOF
sudo chmod +x /etc/letsencrypt/renewal-hooks/pre/stop-nginx.sh /etc/letsencrypt/renewal-hooks/post/start-nginx.sh

# Uji pembaruan tanpa benar-benar mengubah sertifikat
sudo certbot renew --dry-run
```

---

## 9. Jalankan pertama kali

```bash
cd /var/www/angkasabooth
docker compose -f docker-compose.yml -f docker-compose.staging.yml up -d --build

docker compose exec app php artisan key:generate --force
docker compose exec app php artisan config:cache
docker compose exec app php artisan route:cache

docker compose ps                      # app dan nginx harus "Up"
curl -I https://staging-api.angkasabooth.app/api/health
```

Kalau gagal:
- `docker compose logs app` dan `docker compose logs nginx` untuk melihat penyebabnya.
- Build gagal di `COPY docker/php/...` berarti langkah 0 poin 1 belum dikerjakan.
- 404 di `/api/health` berarti langkah 0 poin 4 belum dikerjakan.

---

## 10. Hubungkan GitHub Actions (deploy otomatis)

Buat SSH key **khusus CI** di komputermu, bukan di server:

```bash
ssh-keygen -t ed25519 -f ~/.ssh/angkasabooth_ci -C "github-actions" -N ""
```

Pasang public key-nya di server (login SSH sebagai user deploy):

```bash
echo "ISI_angkasabooth_ci.pub" >> ~/.ssh/authorized_keys
```

Di GitHub: repo → **Settings → Secrets and variables → Actions → New repository secret**:

| Secret | Isi |
|---|---|
| `STAGING_HOST` | IP publik VM (atau `staging-api.angkasabooth.app`) |
| `STAGING_USER` | `azureuser` (user SSH di VM) |
| `STAGING_SSH_KEY` | Isi file **private key** `angkasabooth_ci` (seluruhnya, termasuk baris BEGIN/END) |

Secret lain di `docs/environments/staging.md` (`MONGODB_URI_STAGING`, `CLOUDINARY_*`, `MIDTRANS_*`) hanya perlu
jika workflow memakainya. Saat ini workflow backend hanya memakai tiga secret di atas; nilai aplikasi dibaca dari `.env` di server.

---

## 11. Uji deploy otomatis

1. Buat branch `feature/test-deploy`, ubah apa saja kecil di `backend/`, push, lalu buka PR ke `staging`.
2. Tunggu CI hijau, lalu merge.
3. Buka tab **Actions** dan lihat job **Deploy to Staging**. Kalau hijau, cek `docker compose ps` di server
   dan buka `https://staging-api.angkasabooth.app/api/health`.

Kalau job deploy gagal di langkah SSH: periksa isi `STAGING_SSH_KEY` (private key utuh), user, host, dan port 22 di NSG.

---

## 12. Hemat kredit

- Pantau di portal: **Cost Management + Billing** untuk melihat sisa kredit.
- Saat tidak dipakai, **Stop (deallocate)** VM dari portal. VM yang hanya "shut down" dari dalam OS tetap ditagih.
- Setelah VM di-deallocate lalu dinyalakan lagi, IP static tetap sama. Cek bahwa container otomatis hidup
  kembali (`restart: always` sudah diatur di compose staging).
- Hapus resource yang tidak dipakai (disk, IP, VM percobaan).

---

## Checklist

- [ ] 4 perbaikan di langkah 0 selesai dan sudah di-merge ke `staging`
- [ ] Azure for Students aktif
- [ ] VM jalan, IP static, port 22/80/443 terbuka
- [ ] DNS `staging-api` mengarah ke VM
- [ ] Docker, certbot, folder `/var/www/angkasabooth` siap
- [ ] Repo ter-clone di branch `staging`
- [ ] `backend/.env` terisi dan IP VM masuk allowlist Atlas
- [ ] Sertifikat SSL terbit dan `certbot renew --dry-run` sukses
- [ ] `docker compose up` sukses dan `/api/health` merespons
- [ ] Tiga GitHub Secrets terisi dan deploy otomatis hijau
