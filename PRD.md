# PRD: Jadwal Pengingat Tagihan (Bill Reminders) — BeresBayar

## 1. Masalah
Pengguna BeresBayar sudah dapat mencatat daftar tagihan beserta tanggal jatuh temponya, namun belum dapat mengatur pengingat bertahap sebelum jatuh tempo (misalnya H-7, H-3, dan H-1). Akibatnya, pengguna baru menyadari adanya tagihan saat mendekati hari jatuh tempo dan berisiko terlambat menyiapkan dana.

## 2. Pengguna
Pengguna terdaftar BeresBayar (individu/mahasiswa) yang telah melakukan autentikasi (`auth:sanctum`) dan ingin mengatur jadwal pengingat pada tagihan aktif milik dirinya sendiri.

## 3. Out of Scope
- Pengiriman notifikasi nyata ke email, WhatsApp, atau push notification eksternal (sistem hanya menyimpan dan menampilkan jadwal pengingat di dalam aplikasi).
- Pengingat otomatis berulang untuk tagihan bulan berikutnya (recurring bills).
- Pengaturan pengingat untuk tagihan milik pengguna lain.

## 4. Acceptance Criteria
1. **Batas Maksimal Pengingat per Tagihan (Aturan Bisnis):** Satu tagihan hanya boleh memiliki maksimal **3 jadwal pengingat aktif**. Permintaan penambahan pengingat **ke-4** pada tagihan yang sama wajib ditolak dengan status **HTTP `422`**.
2. **Tagihan Lunas Tidak Dapat Dipasangi Pengingat (Aturan Bisnis):** Jika tagihan berstatus `Sudah Dibayar`, permintaan penambahan pengingat baru wajib ditolak dengan status **HTTP `422`**.
3. **Jadwal Pengingat Tidak Boleh di Masa Lalu (Aturan Bisnis):** Nilai `remind_days_before` (1–30 hari) harus menghasilkan tanggal pengingat (`tanggal_jatuh_tempo - remind_days_before`) yang lebih besar atau sama dengan tanggal hari ini. Jika tanggal pengingat sudah terlewat, permintaan wajib ditolak dengan status **HTTP `422`**.
4. **Larangan Duplikasi Hari Pengingat:** Satu tagihan tidak boleh memiliki dua pengingat dengan nilai `remind_days_before` yang sama; permintaan duplikat wajib ditolak dengan status **HTTP `422`**.
5. **Isolasi Kepemilikan Data & Autentikasi:** Permintaan tanpa token valid ditolak **HTTP `401`**, dan permintaan terhadap tagihan milik pengguna lain ditolak **HTTP `404`**. Permintaan valid berhasil disimpan dengan **HTTP `201`** dan dapat dilihat/dihapus pemiliknya (**HTTP `200`**).
