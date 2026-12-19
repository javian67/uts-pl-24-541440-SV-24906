# Audit Keamanan Repository BeresBayar (P12)

## 1. Masalah yang Ditemukan
Saat mengecek ulang isi repo dan riwayat commit dengan `git log`, ada beberapa celah yang cukup berisiko jika aplikasi ini dipakai di server sungguhan:
1. **Kredensial lama di riwayat Git dan compose:** Di commit `fb610b2`, password database (`berespassword` dan `rootpassword`) sempat tertulis langsung di `docker-compose.yml`. Di file `compose.yaml` terbaru pun, `GF_SECURITY_ADMIN_PASSWORD=admin` masih tertulis mentah, dan di `README.md` ada contoh `APP_KEY` yang bentuknya mirip kunci aktif.
2. **Container jalan sebagai `root`:** `backend/Dockerfile` memakai image `php:8.4-fpm` (berbasis Debian yang ukurannya besar) tanpa instruksi `USER`, begitu juga `frontend/Dockerfile` yang memakai `nginx:alpine` tanpa versi spesifik dan masih punya baris `COPY` yang dobel.
3. **`.dockerignore` belum lengkap:** File pengujian seperti folder `tests/`, `phpunit.xml`, `.phpunit.result.cache`, log, dan variasi `.env.*` belum diblokir sehingga masih berpotensi ikut terbawa ke konteks build Docker.
4. **Terlalu banyak port terbuka di `compose.yaml`:** Port database (`3306`), backend FastCGI (`9000`) dan artisan (`8000`), `cadvisor` (`8080`), serta `node-exporter` (`9100`) semuanya dibuka ke host (`0.0.0.0`), padahal layanan-layanan itu cukup berkomunikasi lewat jaringan internal Docker.
5. **Belum ada pemindaian kerentanan otomatis:** Belum ada workflow CI untuk mengecek celah keamanan pada dependensi maupun image Docker secara rutin.

## 2. Perbaikan yang Dikerjakan
1. **Rotasi rahasia lebih dulu:** Sebelum mengurus hal lain, seluruh nilai di `.env` lokal (`APP_KEY`, `DB_PASSWORD`, `DB_ROOT_PASSWORD`, dan akun admin Grafana) langsung diganti dengan nilai baru agar kredensial lama yang pernah muncul di riwayat Git sudah tidak bisa dipakai lagi. Di `compose.yaml`, password Grafana dipindah ke variabel `.env`, lalu `.env.example` dan `README.md` diganti memakai placeholder.
2. **Hardening Dockerfile:** `backend/Dockerfile` dipindah ke `php:8.4-fpm-alpine` dengan `composer:2.8`, memakai `composer install --no-dev`, menyalin file dengan `COPY --chown=www-data:www-data`, dan dijalankan sebagai `USER www-data`. Untuk `frontend/Dockerfile`, tahap build dikunci ke `node:20.18-alpine`, tahap produksi memakai `nginxinc/nginx-unprivileged:1.27.3-alpine` dengan `USER nginx` di port `8080`, dan baris `COPY` dobel sudah dibuang.
3. **Merapikan `.dockerignore`:** Menambahkan `.git`, `.env`, `.env.*` (kecuali `.env.example`), `node_modules/`, `vendor/`, `tests/`, `phpunit.xml`, `.phpunit.result.cache`, `database/*.sqlite`, dan `*.log`.
4. **Menutup port yang tidak perlu di `compose.yaml`:** Blok `ports:` pada `db`, `backend`, `cadvisor`, dan `node-exporter` dihapus. Semua trafik aplikasi masuk lewat Nginx di `frontend`, dan scraping metrik berjalan internal lewat `beresbayar_network`.
5. **Menambahkan workflow Trivy:** Membuat `.github/workflows/trivy.yml` yang berjalan saat `push` dan terjadwal tiap hari Senin (`cron: '0 2 * * 1'`), dibatasi ke level `CRITICAL,HIGH` dengan opsi `ignore-unfixed: true`.

## 3. Yang Sengaja Dibiarkan dan Alasannya
1. **Riwayat commit lama (`fb610b2`) tidak ditulis ulang:** Kredensial lama sudah diganti di `.env`, jadi nilainya sudah tidak aktif lagi. Menulis ulang riwayat Git dengan *force push* sengaja tidak dilakukan supaya jejak commit tugas sebelumnya tetap utuh.
2. **Port yang tetap dipertahankan:**
   - `frontend` (`80:8080`): Tetap dibuka sebagai satu-satunya jalur akses HTTP pengguna (tampilan Vue dan proxy `/api` serta `/health`).
   - `prometheus` (`127.0.0.1:9090:9090`) dan `grafana` (`127.0.0.1:3000:3000`): Tetap dipertahankan agar saya bisa memantau metrik dan alert dari laptop, tetapi di-bind khusus ke `127.0.0.1` supaya tidak bisa diakses dari perangkat lain di jaringan.
3. **`privileged: true` dan mount `docker.sock` pada `cadvisor`:** Tetap dipertahankan karena di Docker Desktop/WSL2 cAdvisor butuh akses tersebut untuk membaca metrik cgroup tiap container. Risikonya ditekan dengan memasang volume sebagai *read-only* (`:ro`) dan menutup port `8080` dari host.
