# Implementation Plan — Fitur Bill Reminders

Rencana pengerjaan fitur **Jadwal Pengingat Tagihan (`Bill Reminders`)** dibagi menjadi 5 langkah independen. Setiap langkah menghasilkan **satu commit** yang berurutan dan dapat diverifikasi secara terpisah.

1. **Langkah 1: Spesifikasi Produk, Basis Data, Kontrak API, dan Rencana Kerja**
   - Membuat `PRD.md`, `erd.md`, `openapi.yaml`, dan `plan.md`.
   - *Kriteria Selesai:* Keempat berkas dokumentasi lengkap, konsisten, dan ter-commit sebelum ada perubahan kode aplikasi.

2. **Langkah 2: Skema Basis Data dan Model Eloquent**
   - Membuat berkas migrasi `create_bill_reminders_table` dengan constraint `foreignId` (`cascadeOnDelete`), `unique(['bill_id', 'remind_days_before'])`, dan `nullable` pada `note`.
   - Membuat model `BillReminder` serta menambahkan relasi `reminders()` pada model `Bill`.
   - *Kriteria Selesai:* `php artisan migrate:status` / migrasi berjalan bersih tanpa error.

3. **Langkah 3: Pengujian Otomatis Lebih Dulu (Test-First / Red Phase)**
   - Menulis `backend/tests/Feature/BillReminderTest.php` yang menguji seluruh *Acceptance Criteria* pada `PRD.md` (batas maksimal 3 pengingat ditolak 422, tagihan lunas ditolak 422, tanggal lewat ditolak 422, duplikat hari ditolak 422, isolasi user 404, serta CRUD sukses 201/200).
   - Menjalankan `php artisan test` untuk memastikan tes berstatus **FAIL (Merah)** karena endpoint belum diimplementasikan.
   - *Kriteria Selesai:* Tes tertulis lengkap, gagal dengan alasan rute/fitur belum ada, dan di-commit sebelum kode implementasi dibuat.

4. **Langkah 4: Implementasi Endpoint Backend & Aturan Bisnis (Green Phase)**
   - Membuat `BillReminderController` (`index`, `store`, `destroy`) dan mendaftarkan rute `/bills/{bill}/reminders` di `backend/routes/api.php` sesuai `openapi.yaml`.
   - Menjalankan `php artisan test` hingga seluruh tes lulus **PASS (Hijau)** tanpa mengubah satu baris pun pada file tes.
   - *Kriteria Selesai:* Seluruh feature test lulus tanpa memodifikasi `BillReminderTest.php`.

5. **Langkah 5: Integrasi Antarmuka Frontend Vue 3 & Verifikasi Docker Compose**
   - Membuat komponen `BillReminderModal.vue` dan mengintegrasikannya ke `BillsDashboard.vue` serta `stores/bills.js`.
   - Membangun dan menjalankan layanan lewat `docker compose up -d --build` lalu memverifikasi fitur berjalan dari frontend.
   - *Kriteria Selesai:* Pengguna dapat menambah, melihat, dan menghapus pengingat tagihan melalui UI web serta pesan error aturan bisnis (`422`) tampil dengan jelas.
