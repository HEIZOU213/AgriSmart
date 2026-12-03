# Audit nilai database vs filter chatbot

Dibuat dengan membaca migrasi, controller, dan tampilan portal pada repo (bukan dari asumsi). Jika database produksi Anda berisi nilai lain
(mis. kategori produk baru), sesuaikan bagian yang ditandai **perlu dicek**.

## Nilai yang dipakai chatbot (semua divalidasi daftar putih di `ChatbotDataController`)

| Tabel.kolom | Nilai nyata di aplikasi | Dipakai chatbot |
|---|---|---|
| `kategori_produk.slug` | `buah-durian`, `bibit-durian`, `produk-turunan-durian` (migrasi 2026_09_09) | filter `kategori` = tiga slug itu. **Perlu dicek** bila admin menambah kategori lain |
| `produk.tipe_produk` | `ready_stock`, `booking_panen` | sama |
| `bibit.status` | `aktif`, `perawatan`, `siap_tanam`, `mati`, **`ditanam`** (diisi otomatis saat bibit menjadi pohon) | `ditanam` ditambahkan |
| `bibit.kondisi` | `sehat`, `kurang_sehat`, `kritis` | hanya ditampilkan |
| `pohon_durian.fase` | `bibit`, `vegetatif`, `generatif`, `produktif` | hanya ditampilkan |
| `pohon_durian.kondisi`, `monitoring_pertumbuhan.kondisi` | `sehat`, `perawatan`, `bermasalah` | hanya ditampilkan |
| `jadwal_*.status` | `pending`, `selesai`, `batal` | sama |
| `lahan.kondisi` | `baik`, `sedang`, `buruk` | hanya ditampilkan |
| `jadwal_kebun.jenis_aktivitas`, `jadwal_perawatan_*.jenis_perawatan`, `biaya_operasional.jenis_biaya`, `stok_barang.kategori` | teks bebas (contoh di formulir: Pemupukan NPK, Penyiraman Pagi, Pindah Polybag, Pembersihan gulma, Pengecekan irigasi) | dicari dengan kata kunci (substring), bukan daftar nilai |

## Ketidaksesuaian yang ditemukan dan sudah diperbaiki

1. **Harga durian** menampilkan pupuk/bibit/olahan karena dicari dari kata "durian" pada nama produk -> kini per kategori.
2. **Stok bibit** menghitung bibit `ditanam` dan yang jumlahnya 0, padahal portal tidak -> kini sama dengan portal (bukan `mati`/`ditanam`, jumlah > 0); jumlah mati dan ditanam dilaporkan terpisah.
3. **Stok barang menipis** memakai batas 10, portal memakai 5 -> kini 5.
4. **Pendapatan/biaya** hanya "bulan ini/tahun ini"; portal juga menampilkan total keseluruhan -> kini ketiganya (bulan ini, tahun ini, total).
5. Kata "paling"/"dibooking" ikut dicari sebagai nama produk ("produk apa yang paling mahal" kosong) -> dibuang dari pencarian.
6. "barang yang hampir habis" salah masuk ke produk marketplace -> kini ke stok barang gudang (data latih ditambah).
7. Perintah mengubah data ("ubah harga ... jadi 100 ribu") sebelumnya hanya menampilkan harga -> kini ditolak dengan jelas bahwa chatbot hanya-baca.

## Yang sengaja tidak diubah / perlu keputusan tim

- "Pendapatan" = jumlah_kg x harga_per_kg dari **hasil panen** (sama dengan portal), bukan penjualan marketplace/pesanan.
- Stok produk "menipis" = stok 1-5 (sama dengan portal manajemen).
- Pesanan, pembayaran, dan data pengguna lain tidak dijangkau chatbot.
