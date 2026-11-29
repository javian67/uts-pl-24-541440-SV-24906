# Entity Relationship Diagram (ERD) — Fitur Bill Reminders

## 1. Ringkasan Relasi
- `users` **1 : N** `bills` (Satu pengguna memiliki banyak tagihan)
- `bills` **1 : N** `bill_reminders` (Satu tagihan memiliki banyak jadwal pengingat, dibatasi maksimal 3 di layer aplikasi)
- `users` **1 : N** `bill_reminders` (Setiap pengingat terkait langsung ke pemilik akun)

```text
+-------------------+       +------------------------+       +-------------------------+
|       users       |       |         bills          |       |     bill_reminders      |
+-------------------+       +------------------------+       +-------------------------+
| PK id             |<--+   | PK id                  |<--+   | PK id                   |
|    name           |   +---| FK user_id             |   +---| FK bill_id              |
| UQ email          |       |    nama_tagihan        |   +---| FK user_id              |
|    password       |       |    kategori            |   |   |    remind_days_before   |
+-------------------+       |    jumlah              |   |   |    remind_date          |
                            |    tanggal_jatuh_tempo |   |   |    note (nullable)      |
                            |    status              |   |   +-------------------------+
                            +------------------------+   |   | UQ (bill_id,            |
                                ^                        |   |     remind_days_before) |
                                +------------------------+   +-------------------------+
```

## 2. Detail Tabel Baru: `bill_reminders`

| Kolom | Tipe Data | Constraint Database | Keterangan |
| :--- | :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED` | `PRIMARY KEY`, `AUTO_INCREMENT` | ID unik pengingat |
| `bill_id` | `BIGINT UNSIGNED` | `FOREIGN KEY` -> `bills(id)` `ON DELETE CASCADE`, `NOT NULL` | Tagihan yang diingatkan |
| `user_id` | `BIGINT UNSIGNED` | `FOREIGN KEY` -> `users(id)` `ON DELETE CASCADE`, `NOT NULL` | Pemilik tagihan |
| `remind_days_before` | `TINYINT UNSIGNED` | `NOT NULL` | Jumlah hari sebelum jatuh tempo (1–30) |
| `remind_date` | `DATE` | `NOT NULL` | Tanggal jatuh tempo dikurangi `remind_days_before` |
| `note` | `VARCHAR(255)` | `NULLABLE` | Catatan pengingat opsional |
| `created_at` | `TIMESTAMP` | `NULLABLE` | Waktu dibuat |
| `updated_at` | `TIMESTAMP` | `NULLABLE` | Waktu diperbarui |

## 3. Aturan Integritas yang Ditegakkan di Database
1. **Foreign Key (`bill_id` -> `bills.id` & `user_id` -> `users.id`):** Dengan `ON DELETE CASCADE`, jika tagihan atau user dihapus, seluruh pengingat terkait ikut terhapus otomatis.
2. **Composite Unique (`bill_id`, `remind_days_before`):** Mencegah satu tagihan memiliki dua pengingat dengan jumlah hari `H-x` yang sama di level basis data.
3. **Nullable (`note`):** Kolom `note` diperbolehkan `NULL` karena catatan tambahan bersifat opsional, sedangkan kolom inti (`bill_id`, `user_id`, `remind_days_before`, `remind_date`) wajib terisi (`NOT NULL`).
