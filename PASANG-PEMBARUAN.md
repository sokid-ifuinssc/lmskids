# Memasang pembaruan CPNS, Kepemiluan, dan Profil Publik

Paket ini hanya berisi berkas yang baru atau berubah. Coba di komputer lokal dahulu, baru di hosting.

## 1. Cadangkan
- Ekspor database lewat phpMyAdmin (format SQL) dan simpan salinannya.
- Salin seluruh folder proyek.
- Pasang saat tidak ada ujian yang sedang berlangsung.

## 2. Salin berkas
Salin isi folder ini ke folder proyek `lmskids`, pilih "timpa". Berkas `.env` tidak disertakan dan tidak perlu diubah.

## 3. Perbarui database
```
php artisan migrate --force
php artisan optimize:clear
```
Migration hanya menambah kolom dan satu tabel. Data lama tidak dihapus.

Jangan menjalankan `migrate:fresh`, `migrate:refresh`, atau `db:wipe`.

## 4. Pengaturan awal (login sebagai admin)
1. Menu **Paket Tes**, klik **Buat 6 Paket**, lalu sesuaikan jumlah soal dan durasi kepemiluan.
2. Menu **Profil Publik**, isi biodata dan foto.
3. Menu **Kelas & Kelompok**, tambah kelompok, misalnya `CPNS 2027` atau `PPK`.
4. Menu **Kelola Soal**, pilih CPNS atau Kepemiluan, **Import Excel**, unduh templatenya, isi, lalu unggah.
5. Menu **Ujian CPNS** atau **Ujian Kepemiluan**, buat ujian, buka **Soal**, klik **Generate Acak dari Bank**, lalu aktifkan.

## 5. Pengerjaan lama yang masih "Berlangsung"
```
php artisan ujian:tutup-kedaluwarsa              # hanya menampilkan daftar
php artisan ujian:tutup-kedaluwarsa --jalankan   # menutup dan menilai
```

## 6. Keamanan di hosting
- Pada `.env` hosting: `APP_ENV=production` dan `APP_DEBUG=false`.
- Folder `public/uploads` harus bisa ditulis oleh server.
- Ganti password semua akun admin: `admin`, `sokidbae`, dan akun NIP. Seeder lama memberi ketiganya password yang sama.

## Membatalkan
Kembalikan salinan folder dan impor ulang cadangan database.
`php artisan migrate:rollback --step=1` hanya bisa dipakai selama belum ada ujian CPNS/Kepemiluan, dan akan menghapus isi kolom baru serta profil publik.
