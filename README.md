# ThePhotoRoom

Photobooth berbasis web untuk tugas DIP.

**Ardy Putra Fachrozi**

Pengguna memilih Classic Strip (4 foto) atau Signature Strip (6 foto), menjalankan simulasi QRIS, lalu berfoto di peramban. Setiap pose dapat diulang. Setelah memilih filter dan bingkai, pengguna bisa mengunduh photostrip dalam format PNG, mengirim hasilnya lewat email, dan mengisi survei System Usability Scale (SUS).

## Menjalankan aplikasi

1. Siapkan server PHP 8 dengan PDO MySQL dan cURL. Letakkan proyek di direktori web, misalnya `htdocs/ThePhotoRoom` jika menggunakan XAMPP.
2. Gunakan database MySQL proyek dengan dua tabel yang disebutkan di bawah. Pengelola perlu menyediakan struktur tabel asli secara terpisah.
3. Salin `config/local.example.php` menjadi `config/local.php` di server. Isi host, nama database, nama pengguna, dan kata sandi MySQL.
4. Untuk mengaktifkan integrasi n8n, isi setiap entri `webhooks` dengan URL produksi lengkap dari node yang sesuai. Pastikan workflow dipublikasikan dan server PHP dapat mengakses alamatnya.
5. Pastikan PHP dapat menulis ke `storage/photos/`. Buka halaman utama melalui HTTPS atau `http://localhost/ThePhotoRoom/` di XAMPP, lalu izinkan akses kamera.

## Penyimpanan

| Tabel MySQL | Kegunaan |
| --- | --- |
| `photo_sessions` | Menyimpan kode sesi, paket, jumlah foto, filter, bingkai, tata letak, dan lokasi berkas PNG. |
| `photo_delivery_logs` | Mencatat unduhan dan pengiriman email beserta status sinkronisasi. |

Kolom `session_code` menghubungkan aktivitas dengan sesi foto.

## Integrasi n8n

| Konfigurasi | Pemanggil | Fungsi |
| --- | --- | --- |
| `order-saved` | `save_photo.php` | Mengirim data transaksi setelah foto tersimpan. |
| `activity-log` | `config/delivery_logger.php` | Menyinkronkan riwayat unduh dan kirim email ke spreadsheet. |
| `send-email` | `send_result.php` | Mengirim photostrip sebagai lampiran email. |
| `survey-submit` | `submit_survey.php` | Meneruskan 10 jawaban survei beserta skor SUS. |

Repositori ini berisi kode sumber publik. Konfigurasi pribadi, foto pengguna, data MySQL, dan ekspor workflow n8n disimpan terpisah. Jangan unggah `config/local.php`, kunci API, atau hasil foto ke repositori.
