# CRUD Inventaris Barang

Aplikasi inventaris untuk menambah, melihat, mengubah, dan menghapus barang. Setiap barang memiliki ID, kode, nama, jumlah, dan kondisi. Data contoh berisi 20 barang dengan lima barang per halaman.

## Jalankan di Laravel Herd

1. Jalankan Laravel Herd dan pastikan PHP 8.4 tersedia.
2. Buka PowerShell di folder proyek, lalu jalankan `herd link inventaris-barang --isolate=8.4`.
3. Buka [inventaris-barang.test](http://inventaris-barang.test/).

PHP membutuhkan `pdo_sqlite`, `mbstring`, dan `curl`. SQLite menyediakan data contoh ketika koneksi Google Sheets belum dikonfigurasi.

## Hubungkan Google Sheets

1. Siapkan Google Sheets dengan judul kolom `ID`, `Kode Barang`, `Nama Barang`, `Jumlah`, dan `Kondisi` pada baris pertama tab dengan `gid=0`.
2. Di spreadsheet, buka **Ekstensi → Apps Script**. Tempel `google-sheets/Code.gs`, simpan, jalankan fungsi `siapkanKoneksi`, lalu selesaikan otorisasi Google.
3. Buat deployment **Web app** dengan **Execute as: Me** dan **Who has access: Anyone**. Salin URL deployment yang berakhiran `/exec`.
4. Buka **Project Settings → Script properties** dan salin nilai `INVENTORY_TOKEN`.
5. Salin `app/config.example.php` ke `app/config.php`, lalu isi `endpoint`, `token`, dan `spreadsheet_url`. Muat ulang website dan periksa tautan **Google Sheets** di bagian atas.

Gunakan tab inventaris ini untuk data yang siap dilihat oleh pemegang tautan apabila memilih membagikan atau memublikasikan spreadsheet. Simpan konfigurasi bertoken di komputer yang menjalankan proyek. Apps Script memeriksa token pada setiap permintaan.

## Tampilkan di GitHub Pages

Demo publik memakai data contoh yang sama. Tambah, ubah, dan hapus di demo disimpan di browser pengunjung. Integrasi langsung ke Google Sheets berjalan saat proyek dijalankan dengan PHP di Herd.

1. Kirim branch `main` ke GitHub.
2. Buka **Settings → Pages** di repositori dan pilih **GitHub Actions** sebagai sumber publikasi.
3. Buka tab **Actions**, jalankan **GitHub Pages**, dan tunggu deployment selesai. Push berikutnya ke `main` akan memperbarui demo.

Alamat demo setelah deployment berhasil adalah [arbi-maul.github.io/CRUD-inventarisBarang](https://arbi-maul.github.io/CRUD-inventarisBarang/). [Panduan GitHub Pages](https://docs.github.com/en/pages/getting-started-with-github-pages/configuring-a-publishing-source-for-your-github-pages-site)

Build demo secara lokal dengan `php scripts/build-pages.php`. Hasilnya tersedia di `dist/`.

## Struktur

| Lokasi | Isi |
| --- | --- |
| `public/` | Titik masuk aplikasi PHP dan stylesheet |
| `app/` | Penyimpanan inventaris, konfigurasi contoh, dan template tampilan |
| `data/barang.csv` | Data awal inventaris |
| `google-sheets/Code.gs` | Endpoint CRUD Google Apps Script |
| `scripts/build-pages.php` | Generator demo GitHub Pages |
| `preview/preview.js` | CRUD demo dengan penyimpanan browser |
| [Riwayat pengembangan](RIWAYAT-PENGEMBANGAN.md) | Ringkasan perubahan dan pengujian |
