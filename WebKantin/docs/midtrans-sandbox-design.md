# Rancangan Teknis Pembayaran Midtrans Snap

**Status:** rancangan untuk implementasi dan pengujian Sandbox  
**Tanggal:** 19 November 2026  
**Ruang lingkup:** backend Laravel, dashboard WebKantin, dan kontrak yang digunakan aplikasi Android  
**Batasan:** dokumen ini tidak mengimplementasikan kode pembayaran. Sandbox harus memakai environment/kredensial Sandbox dan tidak memproses uang sungguhan. File `.env` tidak diperiksa dan tidak ada rahasia yang dicantumkan.

## 1. Keputusan, Asumsi, dan TBD

### Keputusan yang sudah diberikan

- Midtrans Snap untuk MVP.
- Sandbox terlebih dahulu; belum ada aktivasi produksi.
- Refund penuh dan parsial diperlukan.
- Invoice/notifikasi email diperlukan.
- Admin memerlukan pemantauan transaksi.
- Biaya layanan tetap Rp2.000 per pesanan.
- Tidak ada pajak tambahan.
- Q11: target go-live dan seluruh pemilik operasional refund, rekonsiliasi, serta callback gagal masih **TBD**. Ini wajib diputuskan sebelum production, tetapi tidak menghalangi Sandbox.

### Asumsi Q1–Q10 yang perlu dikonfirmasi

| ID | Asumsi kerja | Yang perlu diputuskan |
|---|---|---|
| Q1 | Hosting production belum dipilih; database production disarankan MySQL atau PostgreSQL terkelola. SQLite hanya untuk development/test sederhana. | Provider hosting, database, backup, dan pemilik infrastrukturnya. |
| Q2 | Biaya Rp2.000 dikenakan sekali per pesanan dan dihitung backend. | Apakah biaya tetap dikenakan saat pesanan dibatalkan/refund dan apakah biaya ikut direfund. |
| Q3 | Pesanan online tidak mulai diproses sebelum pembayaran terkonfirmasi. | Apakah kantin boleh menerima order yang masih pending atau ada pengecualian operasional. |
| Q4 | Pembayaran pending memiliki waktu kedaluwarsa yang mengikuti kebijakan metode pembayaran/Snap. | Batas waktu bisnis sebelum order dianggap tidak lagi dapat dibayar. |
| Q5 | Email pelanggan dikumpulkan saat checkout atau tersedia dari akun terverifikasi. | Apakah email wajib untuk semua checkout dan bagaimana validasinya. |
| Q6 | Metode Snap yang diaktifkan hanya yang dipilih dan tersedia di akun merchant. | Daftar metode final per Sandbox dan production. |
| Q7 | Cash dan/atau QRIS manual boleh tetap berdampingan dengan Snap, tetapi merupakan alur pembayaran terpisah. | Metode offline mana yang tetap dipertahankan dan siapa yang memverifikasinya. |
| Q8 | Pembatalan setelah pembayaran sukses membutuhkan refund; status pembayaran tidak dihapus atau diturunkan. | Kapan pembatalan dapat dilakukan dan apakah refund otomatis atau disetujui admin. |
| Q9 | Refund memerlukan alasan, audit log, validasi saldo refund, dan akses admin terbatas. | Perlu/tidaknya persetujuan dua orang, batas nominal, serta owner refund (**Q11 masih TBD**). |
| Q10 | Endpoint pesanan pelanggan harus memakai token Sanctum dan memeriksa kepemilikan berdasarkan user ID, bukan nama atau ID pesanan saja. | Identitas akun pelanggan dan migrasi pesanan lama yang belum memiliki pemilik. |

Asumsi di atas berlaku untuk rancangan Sandbox sampai dikonfirmasi. Tidak ada pembayaran production yang boleh diaktifkan berdasarkan asumsi ini saja.

## 2. Kondisi Workspace yang Relevan

Temuan berikut berasal dari file aplikasi; `.env` tidak dibuka:

- Checkout tersedia di `POST /api/checkout`. Controller membuat row transaksi lebih dahulu, menggunakan `total_harga` dan rincian/harga menu dari request klien, lalu meminta Snap token. Jika request Snap gagal setelah insert lokal, transaksi dapat tertinggal dalam status awal.
- `order_id` saat ini dibentuk dari ID transaksi dan waktu, kemudian webhook memecah string tersebut untuk mencari transaksi. Belum terlihat ledger percobaan pembayaran atau kunci idempotensi checkout.
- Callback publik tersedia di `POST /api/midtrans/callback`. Signature diperiksa, tetapi handler belum menunjukkan pencocokan gross amount terhadap nilai lokal, pencatatan event, deduplikasi, lock transaksi, atau rekonsiliasi.
- Migration Snap menambahkan `snap_token` dan `snap_url` di `transaksis`, tetapi kedua atribut belum ada di `$fillable` model `Transaksi`. Update melalui mass assignment berisiko tidak menyimpan keduanya.
- API detail pesanan berdasarkan ID dan riwayat berdasarkan nama terdaftar tanpa middleware Sanctum pada route yang diperiksa. Route admin web memakai middleware `auth`; ini tidak melindungi API pelanggan.
- `transaksis` menyimpan `detail_pesanan` sebagai JSON dan `total_harga` integer. Belum ada tabel ledger payment, webhook, refund, atau invoice pada daftar migration yang diperiksa.
- Konfigurasi database default di `config/database.php` adalah SQLite. Ini bukan keputusan production yang memadai untuk concurrency dan operasi pembayaran.
- Tes checkout mencakup penyimpanan order dan simulasi QRIS, tetapi belum terlihat suite Midtrans untuk signature, retry, duplikasi, refund, atau ownership.

File acuan: `app/Http/Controllers/Api/CheckoutController.php`, `app/Http/Controllers/Api/MidtransWebhookController.php`, `routes/api.php`, `app/Models/Transaksi.php`, `app/Http/Controllers/TransaksiController.php`, `database/migrations/2026_11_19_033606_add_snap_token_to_transaksis_table.php`, `config/services.php`, dan `config/database.php`.

## 3. ERD Konseptual

| Relasi | Makna |
|---|---|
| `users` 1 — banyak `transaksis` | Pemilik order pelanggan. `user_id` wajib untuk order baru; nullable hanya untuk data legacy yang belum dapat dipetakan. |
| `transaksis` 1 — banyak `transaksi_items` | Snapshot baris menu pada saat checkout; harga histori tidak berubah jika harga menu katalog berubah. |
| `transaksis` 1 — banyak `payments` | Satu order dapat memiliki percobaan pembayaran berulang; setiap percobaan memiliki `midtrans_order_id` berbeda. |
| `payments` 1 — banyak `webhook_events` | Setiap notifikasi terkait payment dicatat; event yang belum dapat dipetakan tetap dapat dicatat sebagai unmatched. |
| `payments` 1 — banyak `payment_refunds` | Refund penuh/parsial memiliki record, status, nominal, alasan, dan actor sendiri. |
| `transaksis` 1 — banyak `invoices` | Invoice terkait order dan payment yang mendasarinya; retry pengiriman email tidak membuat invoice baru. |
| `users` 1 — banyak `idempotency_records` | Kunci checkout/refund terikat pada aktor dan operasi agar retry aman. |

`transaksis` tetap menjadi akar order agar perubahan kompatibel dengan dashboard lama. Jangan melakukan rename/drop tabel lama sebagai bagian dari MVP. `payment_status` pada order boleh dipertahankan sementara sebagai ringkasan kompatibilitas, tetapi sumber kebenaran percobaan pembayaran berada di `payments`.

## 4. Migration, Kolom, dan Index yang Diusulkan

Semua migration baru harus aditif, dapat dijalankan pada data existing, memiliki `down()` yang aman, dan diuji di salinan database. Data legacy jangan dihapus atau dipaksakan memiliki user ID yang tidak diketahui.

### 4.1 Perluasan `transaksis`

Migration baru menambah:

- `user_id`: nullable FK ke `users.id` untuk backfill bertahap; diwajibkan oleh validasi aplikasi untuk order baru.
- `subtotal_harga`: integer/big integer non-negatif; subtotal item yang dihitung server.
- `biaya_layanan`: integer/big integer, default 0 untuk data legacy; order baru bernilai Rp2.000 berdasarkan keputusan saat ini.
- `mata_uang`: char(3), default `IDR`.
- `checkout_idempotency_key`: nullable untuk order legacy; hanya simpan digest/identifier yang tidak mengandung credential.
- `payment_status` tetap sebagai ringkasan kompatibilitas sementara, bukan ledger.

Index:

- `(user_id, created_at)` untuk riwayat pelanggan.
- `(status, created_at)` untuk antrean operasional.
- `(payment_status, created_at)` untuk monitoring.
- Unique `(user_id, checkout_idempotency_key)` bila idempotensi disimpan di sini dan aturan nullable konsisten di database target.

Backfill awal: subtotal legacy dapat ditandai tidak diketahui atau disalin dari nilai historis dengan anotasi migrasi; jangan menyimpulkan bahwa total lama sudah memasukkan biaya layanan.

### 4.2 `transaksi_items`

Kolom:

- `id`, `transaksi_id` FK, `menu_id` nullable FK.
- `line_number`, `nama_menu_snapshot`, `harga_satuan`, `kuantitas`, `subtotal_baris`.
- Timestamps.

Index/constraint:

- Unique `(transaksi_id, line_number)`.
- Index `(transaksi_id)`, `(menu_id)`.
- `menu_id` boleh null saat menu katalog dihapus; snapshot harus tetap tersimpan.

Isi order baru dari harga database, bukan harga/nama kiriman klien. Migrasi JSON `detail_pesanan` lama bersifat best-effort dan harus melaporkan record yang gagal dipetakan.

### 4.3 `payments`

Kolom:

- `id`, `transaksi_id` FK, `attempt_no`.
- `provider` (misalnya `midtrans`), `provider_order_id`, `provider_transaction_id` nullable.
- `status` internal, `provider_status`, `fraud_status` nullable, `payment_method` nullable.
- `gross_amount` integer/big integer, `currency` char(3).
- `snap_token` nullable dan `snap_redirect_url` nullable hanya jika dibutuhkan untuk melanjutkan sesi; jangan log atau kirim selain kepada pemilik order.
- `expires_at`, `paid_at`, `failed_at`, `provider_transaction_time`, timestamps.

Index/constraint:

- Unique `provider_order_id`.
- Unique `provider_transaction_id` bila provider transaction ID ada; nullable behavior harus diuji pada DB target.
- Unique `(transaksi_id, attempt_no)`.
- Index `(transaksi_id, status)`, `(status, expires_at)`, `(provider, provider_status)`.

Nilai ID provider harus dicari persis, bukan dibongkar untuk memperoleh primary key internal.
Nilai `gross_amount` notifikasi biasanya dikirim sebagai representasi nominal desimal. Bandingkan secara exact dengan nominal lokal (normalisasi format IDR yang disepakati); jangan membandingkan nominal uang menggunakan floating point.

### 4.4 `webhook_events`

Kolom:

- `id`, `provider`, `payment_id` nullable FK, `provider_order_id`, `provider_transaction_id` nullable.
- `event_fingerprint` SHA-256, `status_code`, `transaction_status`, `gross_amount` mentah/ternormalisasi, `currency` nullable.
- `signature_valid`, `processing_status` (`RECEIVED`, `PROCESSED`, `IGNORED`, `UNMATCHED`, `RETRYABLE_FAILURE`).
- `attempt_count`, `received_at`, `processed_at`, `last_error_code`.
- `payload_redacted` JSON untuk diagnosis terbatas; jangan menyimpan secret atau informasi sensitif yang tidak diperlukan.

Index/constraint:

- Unique `(provider, event_fingerprint)`.
- Index `(provider_order_id, received_at)`, `(payment_id, received_at)`, `(processing_status, received_at)`.

Fingerprint deduplikasi adalah bantuan operasional, bukan satu-satunya perlindungan. Semua mutasi status juga harus idempoten.

### 4.5 `payment_refunds`

Kolom:

- `id`, `payment_id` FK, `provider_refund_id` nullable.
- `idempotency_key`, `amount`, `currency`, `reason`, `status`.
- `requested_by`, `approved_by` nullable FK users/admin, `requested_at`, `processed_at`.
- `provider_status`, `failure_code` nullable.

Index/constraint:

- Unique `idempotency_key`.
- Unique `provider_refund_id` bila ada.
- Index `(payment_id, status)`, `(status, requested_at)`.
- Validasi aplikasi memastikan jumlah kumulatif tidak melebihi nilai paid.

### 4.6 `invoices`

Kolom:

- `id`, `transaksi_id` FK, `payment_id` FK, `invoice_number` unik.
- `recipient_email`, `status` (`PENDING`, `SENT`, `FAILED`), `sent_at`, `last_error_code`.
- `delivery_idempotency_key`, timestamps.

Index/constraint:

- Unique `invoice_number`, unique `delivery_idempotency_key`.
- Index `(transaksi_id, created_at)`, `(status, created_at)`.

### 4.7 `idempotency_records` (direkomendasikan)

Kolom: `actor_user_id`, `operation`, `key_digest`, `request_hash`, resource type/ID, response status, expiry, timestamps.

Index/constraint: unique `(actor_user_id, operation, key_digest)` dan index `expires_at`. Replay dengan key sama tetapi request hash berbeda harus menghasilkan conflict, bukan membuat order baru.

### Urutan migration

1. Perluasan `transaksis`.
2. `transaksi_items`.
3. `idempotency_records`.
4. `payments`.
5. `webhook_events`.
6. `payment_refunds`.
7. `invoices`.

Migration khusus Sandbox boleh diuji dan diterapkan berurutan; tidak perlu menunggu pemilihan tanggal production. Penghapusan kolom Snap lama bukan bagian fase ini.

## 5. API Contract

Format error konsisten: machine-readable `code`, pesan aman untuk pengguna, dan correlation/request ID. Jangan mengembalikan exception provider atau konfigurasi rahasia.

### Auth dan ownership

- API pelanggan memakai Bearer token Sanctum.
- Semua endpoint order/payment memeriksa `order.user_id == authenticated_user.id`, kecuali actor memiliki permission admin eksplisit.
- Untuk mengurangi enumerasi, order yang tidak ada dan order milik orang lain dapat sama-sama memberi 404.
- Callback Midtrans memang tidak memakai login pelanggan; ia diverifikasi secara kriptografis dan dicatat.
- Endpoint dashboard tetap memakai autentikasi web dan perlu permission spesifik untuk monitoring/refund.

### Endpoint pelanggan

| Method / path | Request konseptual | Response sukses | Error utama |
|---|---|---|---|
| `POST /api/checkout` | Bearer auth; `Idempotency-Key`; nama/email jika dibutuhkan; daftar `menu_id` dan kuantitas; catatan; pilihan metode. Harga, subtotal, biaya, dan total dari klien tidak dipercaya. | `201` dengan `order` (ID, status), `amounts` (subtotal, service fee, total, currency), dan `payment` (attempt ID/status/provider order ID serta Snap token/URL minimum yang dibutuhkan klien). Replay idempotent mengembalikan resource yang sama. | `401 AUTH_REQUIRED`, `422 VALIDATION_ERROR`, `404 MENU_NOT_FOUND`, `409 IDEMPOTENCY_CONFLICT` atau `ORDER_STATE_CONFLICT`, `429 RATE_LIMITED`, `503 PAYMENT_PROVIDER_UNAVAILABLE`. |
| `POST /api/orders/{order}/payment-session` | Bearer auth dan kunci idempotensi bila sesi baru; hanya pemilik order. | Sesi payment yang masih valid atau attempt baru jika attempt sebelumnya terminal dan order masih eligible. | `401`, `404 ORDER_NOT_FOUND`, `409 PAYMENT_ALREADY_PAID`, `409 PAYMENT_IN_PROGRESS`, `422 ORDER_NOT_PAYABLE`, `503 PAYMENT_PROVIDER_UNAVAILABLE`. |
| `GET /api/orders/{order}` | Bearer auth; ownership check. | `order` (ID, status pemenuhan, item snapshot, tanggal) dan `payment_summary` (status, metode, nominal, expiry bila ada). | `401`, `404 ORDER_NOT_FOUND`. |
| `GET /api/orders/{order}/payment` | Bearer auth; ownership check. | Attempt terbaru (attempt ID, status, metode, nominal, currency, expiry, waktu pembaruan); tidak mengembalikan server key atau payload internal. | `401`, `404 ORDER_NOT_FOUND`. |

Untuk error Midtrans timeout yang hasilnya belum pasti, backend harus menyimpan attempt dalam status yang dapat direkonsiliasi. API tidak boleh memberikan success palsu. Respons `503` dapat menyertakan reference order yang aman agar klien dapat mengambil status, jika kontrak tersebut disetujui.

### Endpoint callback

| Method / path | Auth | Perilaku |
|---|---|---|
| `POST /api/midtrans/callback` | Tanpa Bearer; wajib signature validation. | `2xx` setelah event valid tersimpan dan sudah diproses atau masuk antrean tahan lama. Signature invalid: `403 SIGNATURE_INVALID`. Kesalahan DB/provider sementara: `5xx` agar retry dapat terjadi. Unknown order yang sudah dicatat sebagai `UNMATCHED` direspons sukses agar retry tidak menjadi loop; alert dan rekonsiliasi tetap wajib. |

### Admin

Refund dilakukan melalui route admin yang terlindungi `auth` dan permission khusus. Request membawa nominal, alasan, idempotency key, serta bukti/approval bila aturan bisnis mengharuskan. Response memuat refund ID, nominal, currency, status, waktu, dan payment ID; status akhir hanya setelah provider mengonfirmasi. Error yang diharapkan: `403 FORBIDDEN`, `404 PAYMENT_NOT_FOUND`, `409 REFUND_EXCEEDS_PAID`, `409 REFUND_ALREADY_REQUESTED`, `422 VALIDATION_ERROR`, `503 PAYMENT_PROVIDER_UNAVAILABLE`.

Route API yang ada saat ini mencakup `/api/checkout`, `/api/orders/{id}`, `/api/riwayat/{nama_pemesan}`, `/api/orders/{id}/status`, dan callback. Kontrak dan middleware perlu diselaraskan sebelum Android mengandalkannya.

## 6. State Machine

### Payment attempt

```text
CREATING -> PENDING
CREATING -> PROVIDER_UNKNOWN (timeout; perlu rekonsiliasi)
PENDING -> AUTHORIZED
PENDING -> PAID
PENDING -> DENIED | CANCELLED | EXPIRED | FAILED
AUTHORIZED -> PAID | CANCELLED
PAID -> PARTIALLY_REFUNDED -> REFUNDED
PAID -> REFUNDED
PAID -> PARTIAL_CHARGEBACK | CHARGEBACK
```

- `capture` hanya menjadi `PAID` setelah validasi kebijakan fraud; `settlement` dapat menjadi `PAID`.
- `authorize` bukan pembayaran selesai.
- `fraud_status=challenge` menjadi `REVIEW`; jangan proses fulfillment sampai keputusan authoritative tersedia.
- `DENIED`, `CANCELLED`, `EXPIRED`, dan `FAILED` adalah terminal untuk attempt tersebut. Retry berarti attempt baru dengan `provider_order_id` baru.
- `REFUND_PENDING` dapat dipakai pada refund record; jangan mengubah riwayat payment seolah-olah refund sudah sukses sebelum provider mengonfirmasikannya.
- Notifikasi stale tidak menurunkan status yang lebih maju. Simpan status provider yang datang untuk audit, tetapi terapkan hanya transisi yang sah.

### Order fulfillment

```text
PENDING -> DIKEMAS -> TRANSIT -> TIBA -> SELESAI
PENDING -> BATAL
```

- `PENDING -> DIKEMAS` untuk pembayaran Snap hanya setelah payment confirmed dan order belum dibatalkan.
- Jika order sudah paid lalu dibatalkan, status order dapat menjadi `BATAL`, tetapi payment tetap `PAID` sampai refund sukses; refund mempunyai lifecycle sendiri.
- Jika payment pending lalu order dibatalkan, hentikan payment attempt jika provider/metode mendukung, dan proses callback terlambat tanpa menghidupkan kembali fulfillment.
- Cash/QRIS manual mengikuti jalur terpisah dengan verifikasi admin berizin; tidak memakai webhook Midtrans.

## 7. Pseudocode Pemrosesan Webhook

Berikut algoritma, bukan implementasi:

1. Terima request hanya pada endpoint callback HTTPS. Validasi keberadaan dan tipe `order_id`, `status_code`, `gross_amount`, `signature_key`, `transaction_status`, serta field yang diwajibkan provider.
2. Ambil Server Key dari konfigurasi server. Hitung nilai SHA-512 atas gabungan `order_id + status_code + gross_amount + Server Key`; bandingkan dengan `signature_key` memakai perbandingan constant-time.
3. Jika signature invalid, jangan mutasi order/payment. Catat minimal security event tanpa secret/payload sensitif, batasi spam, dan kembalikan 403.
4. Buat fingerprint event deterministik dari field transaksi yang relevan. Jangan mencatat Server Key atau token. Jika perlu menyimpan payload, redaksi dan batasi aksesnya.
5. Cari `payments` berdasarkan `provider_order_id` persis. Jangan parse ID internal dari string order ID.
6. Jika pembayaran tidak ditemukan, simpan event sebagai `UNMATCHED`, emit alert, dan jadwalkan rekonsiliasi. Setelah event tersimpan durable, respons sukses untuk menghentikan retry tanpa batas. Jika penyimpanan DB gagal, respons 5xx.
7. Cocokkan `gross_amount` dengan nominal payment yang tersimpan dan `currency` bila tersedia. Ketidakcocokan tidak boleh menandai pembayaran PAID; tandai event/payment untuk investigasi dan rekonsiliasi.
8. Untuk callback yang akan menghasilkan `PAID`, status `authorize`, fraud `challenge`, urutan yang tidak mungkin, atau data yang meragukan, minta status transaksi langsung dari Midtrans **di luar** transaksi DB/row lock. Verifikasi order ID, nominal, currency, dan status pada respons authoritative. Jangan melakukan network request saat memegang row lock.
9. Mulai DB transaction. Insert event menggunakan unique fingerprint. Bila event yang sama sudah berstatus processed, jangan ulangi efek; respons sukses.
10. Lock row payment dan order (`SELECT … FOR UPDATE` pada database yang mendukung). Ulangi pengecekan nominal, provider order ID, status saat ini, serta apakah order sudah dibatalkan.
11. Terapkan hanya transisi yang diperbolehkan. `settlement`/`capture` yang tervalidasi dapat menjadi paid; `pending` tidak menurunkan paid; deny/cancel/expire tidak menimpa paid; refund/chargeback tercatat sebagai lifecycle lanjutan.
12. Perbarui payment attempt, ringkasan `transaksis.payment_status`, event processing status, dan audit/outbox untuk email atau fulfillment dalam transaksi yang sama. Jangan memanggil email/provider eksternal di dalam transaksi DB.
13. Commit. Proses outbox/job setelah commit secara idempoten.
14. Jika proses sementara gagal, tandai event retryable atau biarkan gagal commit, lalu respons 5xx agar Midtrans dapat retry. Worker internal juga harus dapat mencoba ulang event yang sudah tersimpan.
15. Jalankan rekonsiliasi berkala untuk event unmatched/failed dan payment yang terlalu lama pending/unknown. Owner proses ini masih **TBD Q11**.

Midtrans signature mencakup `order_id`, `status_code`, `gross_amount`, dan server key. Karena itu nilai order/amount harus dicocokkan dengan database, sementara status yang ambigu/akan memicu fulfillment perlu dikonfirmasi melalui Status API sesuai kebijakan integrasi.

## 8. Test Matrix

| Kasus | Setup/aksi | Hasil yang diwajibkan |
|---|---|---|
| Checkout normal | Harga menu berasal dari DB; biaya layanan Rp2.000. | Satu order, item snapshot benar, gross amount sama dengan subtotal + fee, satu payment attempt. |
| Manipulasi harga | Kirim harga/total berbeda dari katalog. | Backend mengabaikan atau menolak nilai klien; tidak ada jumlah manipulatif yang ditagihkan. |
| Empty/invalid cart | Menu tidak ada, qty nol/negatif, payload rusak. | 422/404 terkontrol; tidak ada order/payment. |
| Checkout retry | Request identik dan key sama. | Resource sama; tidak ada order/attempt kedua. |
| Idempotency mismatch | Key sama, isi keranjang berbeda. | 409; request baru tidak menimpa pesanan lama. |
| Ownership | User A meminta order User B. | 404/403 sesuai kebijakan; tidak ada data bocor dan tidak ada mutasi. |
| Snap success | SDK/provider Sandbox mengembalikan token dan URL. | Attempt menyimpan provider order ID dan status; klien menerima data minimum yang diperlukan. |
| Snap timeout sebelum diketahui hasil | Provider timeout, status provider belum diketahui. | Attempt tetap `PROVIDER_UNKNOWN`/retryable; order tidak diduplikasi; rekonsiliasi menggunakan order ID sama. |
| Snap timeout setelah provider membuat transaksi | Status API menemukan transaksi. | Backend menyelaraskan attempt yang ada; tidak membuat tagihan baru. |
| Signature invalid | Ubah signature atau gunakan key salah. | 403; tidak mengubah payment/order; security event tidak menyimpan rahasia. |
| Gross amount mismatch | Signature valid untuk body uji, nominal tidak sama dengan ledger lokal. | Tidak paid; event ditandai mismatch dan masuk rekonsiliasi/alert. |
| Unknown order ID | Webhook valid tetapi tidak ada payment lokal. | Event tersimpan unmatched, alert tercipta, tidak ada order lain yang diubah. |
| Duplicate webhook | Kirim body yang sama beberapa kali. | Satu efek bisnis; event idempotent; callback duplikat berakhir sukses setelah terdeteksi. |
| Concurrent duplicates | Dua callback identik serentak. | Lock/unique constraint mencegah double transition dan double email/fulfillment. |
| Out-of-order | Kirim settlement lalu pending, atau paid lalu expire. | Status internal tidak mundur; event stale tercatat sebagai ignored. |
| Pending ke settlement | Urutan normal Sandbox. | Payment paid satu kali; fulfillment dapat lanjut sesuai kebijakan. |
| `authorize`/fraud challenge | Simulasikan status yang belum final/perlu review. | Tidak mengirim order ke fulfillment; Status API/review diperlukan. |
| Refund penuh | Refund paid payment hingga nilai paid. | Satu refund record, saldo refund konsisten, status berubah setelah provider mengonfirmasi. |
| Refund parsial | Refund nominal di bawah saldo yang tersedia. | Berhasil sesuai provider; sisa refundable dihitung benar. |
| Refund berlebih | Refund kumulatif melebihi nominal paid. | 409 `REFUND_EXCEEDS_PAID`; provider tidak dipanggil. |
| Refund duplicate | Ulangi request dengan idempotency key sama. | Satu refund provider; response menunjuk record yang sama. |
| DB unavailable saat callback | Simulasikan kegagalan persistensi. | Callback 5xx; tidak mengirim sukses palsu; provider/worker dapat retry. |
| Email gagal | Payment paid, provider email gagal. | Payment tetap paid; invoice delivery berstatus gagal dan dapat diulang tanpa invoice duplikat. |
| Legacy order | Order lama tanpa `user_id` atau item rows. | Data tetap dapat dibaca admin; customer access tidak diberikan tanpa ownership yang sah. |

Gunakan Midtrans Sandbox dan mock/fake pada tes otomatis. Jangan menyimpan data kartu nyata, key, Snap token, atau payload sensitif dalam fixture/log.

## 9. Urutan Implementasi Per File

Urutan berikut adalah rencana perubahan; tidak ada implementasi yang dilakukan dalam dokumen ini.

### Fase A — fondasi data dan aturan harga

1. `database/migrations/` — tambahkan migration aditif untuk breakdown transaksi, owner, idempotency, item snapshot, payment, webhook events, refund, dan invoice sesuai bagian 4.
2. `app/Models/Transaksi.php` — relasi `items`, `payments`, `invoices`; casts nominal/status yang konsisten; jaga kompatibilitas histori JSON.
3. File model baru: `app/Models/TransaksiItem.php`, `app/Models/Payment.php`, `app/Models/WebhookEvent.php`, `app/Models/PaymentRefund.php`, `app/Models/Invoice.php`, dan bila dipakai `app/Models/IdempotencyRecord.php`.
4. `app/Http/Controllers/Api/CheckoutController.php` — validasi hanya menu ID/qty dari klien, harga dihitung ulang, biaya layanan server Rp2.000, idempotensi, dan record order/payment dibuat sebelum panggilan provider.
5. File service baru: `app/Services/Checkout/OrderPricingService.php` untuk harga/biaya dan `app/Services/Payments/PaymentService.php` untuk orkestrasi lifecycle.
6. `routes/api.php` dan middleware auth Sanctum — lindungi checkout, riwayat, detail order, status payment, dan feedback yang terkait order. Callback tetap public tetapi khusus diverifikasi.

### Fase B — Snap dan callback

7. File gateway baru `app/Services/Payments/MidtransGateway.php` — bungkus SDK, mode Sandbox/production dari config, timeout/error terpetakan, tidak mencatat rahasia.
8. `config/services.php` — konfigurasi environment tetap dibaca dari environment/secret manager; validasi boot/config untuk mode Sandbox. Jangan menaruh nilai rahasia di repository.
9. `app/Http/Controllers/Api/CheckoutController.php` atau controller payment baru `app/Http/Controllers/Api/PaymentController.php` — respons sesi pembayaran dan status payment milik pengguna.
10. `app/Http/Controllers/Api/MidtransWebhookController.php` — signature, exact order lookup, amount check, lock, dedupe, transition guard, event log, dan retry semantics.
11. File job baru `app/Jobs/ProcessMidtransWebhook.php` dan/atau `app/Jobs/ReconcileMidtransPayment.php` — proses retry dan rekonsiliasi tanpa network call dalam transaksi DB.
12. `routes/api.php` — kontrak endpoint versi final dan middleware/rate limits.
13. File konfigurasi queue/notification yang sesuai dengan driver deployment — outbox email/fulfillment hanya setelah commit.

### Fase C — refund, dashboard, dan aplikasi

14. File service/controller baru untuk refund, misalnya `app/Services/Payments/RefundService.php` dan `app/Http/Controllers/Admin/PaymentRefundController.php`, dilindungi permission admin.
15. `app/Http/Controllers/TransaksiController.php` — pertahankan verifikasi manual hanya untuk cash/QRIS manual; cegah admin menandai payment Midtrans sebagai paid.
16. View dashboard pembayaran baru di `resources/views/` dan route admin terlindungi — status attempt, event, mismatch, retry, refund, dan rekonsiliasi.
17. Android: kontrak checkout/status menggunakan token; UI menampilkan pending/failure/success berdasarkan status API, bukan callback klien. Pertahankan perubahan Android di repositorinya/struktur proyek yang sesuai.

### Fase D — tes dan operasional

18. `tests/Feature/CheckoutTest.php` — perluas harga, fee, idempotensi, dan kegagalan provider.
19. File tes baru `tests/Feature/MidtransWebhookTest.php`, `tests/Feature/OrderOwnershipTest.php`, `tests/Feature/PaymentRefundTest.php`, dan tes unit service transisi.
20. `config/database.php` dan konfigurasi deployment — pilih serta uji database production sebelum mengandalkan row lock/concurrency.
21. Dokumentasi operasional untuk Sandbox, konfigurasi Notification URL, alert, rekonsiliasi, backup, dan runbook callback/refund; owner operasional Q11 tetap TBD.

## 10. Acceptance Criteria per Fase

### Gate A — harga, data, dan akses

- Harga dan total dihitung backend dari menu aktif dan kuantitas yang tervalidasi.
- Biaya layanan persis Rp2.000 per pesanan dan tidak ada pajak tambahan menurut keputusan saat ini.
- Setiap order baru memiliki pemilik terautentikasi; data legacy tetap aman.
- Retry checkout aman dan tes tidak menghasilkan duplikasi.
- Pelanggan tidak dapat membaca/mengubah order pengguna lain.
- Migration rollback/forward telah diuji pada data uji dan mempertahankan histori.

### Gate B — Snap Sandbox

- Hanya kredensial/mode Sandbox yang digunakan untuk fase ini; tidak ada pembayaran production atau uang sungguhan.
- Payment attempt memiliki provider order ID unik dan dapat direkonsiliasi setelah timeout.
- Android menerima data Snap minimum dan menampilkan loading, pending, gagal, kedaluwarsa, retry secara benar.
- Kembali dari Snap tidak langsung berarti paid; layar status membaca backend.
- Tes Sandbox mencakup transaksi sukses, pending, deny/expire, dan timeout.

### Gate C — webhook dan konsistensi

- Signature invalid, order ID asing, dan nominal mismatch tidak pernah membuat order paid.
- Webhook duplikat/concurrent tidak menggandakan state transition, email, atau fulfillment.
- Status lama tidak menurunkan status yang lebih maju.
- Unknown event dan kegagalan pemrosesan tercatat, alertable, serta dapat direkonsiliasi.
- Transaksi DB singkat; panggilan Midtrans/email tidak dilakukan di dalam row lock.

### Gate D — refund, invoice, dan admin

- Refund penuh/parsial tidak melebihi jumlah paid; semua operasi idempoten dan audit-able.
- Dashboard membedakan status provider, payment attempt, status order, serta refund.
- Email invoice hanya dipicu setelah konfirmasi backend dan dapat dikirim ulang tanpa duplikasi invoice.
- Admin tidak dapat mengubah payment Midtrans menjadi paid secara manual.

### Gate Production — wajib ditutup sebelum aktivasi production

Production dilarang diaktifkan sampai seluruh poin berikut lulus:

1. Target go-live serta owner dan backup refund, rekonsiliasi, dan callback gagal ditetapkan (**Q11 TBD**).
2. Q1–Q10 yang berdampak pada kebijakan, hosting, email, ownership, dan metode pembayaran telah dikonfirmasi.
3. Database production yang tahan lama dipilih; backup dan restore diuji; concurrency/row lock diverifikasi.
4. Domain HTTPS stabil dan Notification URL production diverifikasi dari Midtrans.
5. Sandbox acceptance seluruh fase lulus, termasuk webhook negative/replay, timeout, refund, dan ownership.
6. Server key/client key dipisahkan per environment, disimpan di secret manager, dan tidak ada secret di source, Android, log, atau dokumentasi.
7. Monitoring, alert, runbook, proses rekonsiliasi, dan mekanisme eskalasi tersedia.
8. Kebijakan pembatalan setelah paid, expiry, refund, dan metode offline telah disetujui pemilik bisnis.
9. Tidak ada transaksi `PROVIDER_UNKNOWN`, webhook retry yang tidak tertangani, atau refund dalam status tak diketahui tanpa owner/tiket.
10. Aktivasi production dilakukan sebagai perubahan terpisah dan eksplisit; konfigurasi Sandbox tidak otomatis berubah menjadi production.

## 11. Referensi Implementasi yang Diperiksa

- `app/Http/Controllers/Api/CheckoutController.php`
- `app/Http/Controllers/Api/MidtransWebhookController.php`
- `app/Http/Controllers/Api/OrderController.php`
- `app/Http/Controllers/TransaksiController.php`
- `app/Models/Transaksi.php`
- `routes/api.php`
- `routes/web.php`
- `config/services.php`
- `config/database.php`
- `database/migrations/2026_01_20_092646_create_transaksis_table.php`
- `database/migrations/2026_10_04_190000_add_checkout_fields_to_transaksis_table.php`
- `database/migrations/2026_11_09_000001_add_payment_verification_to_transaksis_table.php`
- `database/migrations/2026_11_09_000002_add_payment_status_to_transaksis_table.php`
- `database/migrations/2026_11_19_033606_add_snap_token_to_transaksis_table.php`
- `tests/Feature/CheckoutTest.php`
- `tests/Feature/OrderStatusApiTest.php`

