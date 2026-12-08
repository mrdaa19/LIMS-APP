---
name: token-efficient-ai
description: Gunakan untuk mengelola pekerjaan dengan AI agent/model secara hemat token harian dan sesi, sambil menjaga ketepatan, keamanan, serta kualitas perubahan LIMS-APP.
---

# Token-Efficient AI — LIMS-APP

## Tujuan
Gunakan konteks dan panggilan model seperlunya agar kuota harian bertahan, tanpa mengorbankan pemahaman kode, kualitas tes, tinjauan keamanan, atau instruksi pengguna. Hemat berarti menghindari kerja ulang dan konteks berulang—bukan sekadar membuat jawaban pendek.

## Sebelum memulai sesi
1. Rumuskan satu hasil yang ingin dicapai, ruang lingkup, kriteria selesai, dan batasan. Jika tugas terlalu besar, pecah menjadi tahapan yang dapat ditinjau.
2. Pilih model/agent paling ringan yang memenuhi kebutuhan. Gunakan model lebih kuat untuk keputusan arsitektur, debugging rumit, atau risiko tinggi bila tersedia. Jangan mengklaim dapat mengubah kuota, harga, batas harian, atau perilaku platform yang berada di luar kontrol agent.
3. Periksa konteks repo dan dokumentasi yang relevan saja. Hindari membaca ulang file besar atau menyalin seluruh riwayat sesi jika ringkasan dan referensi file sudah cukup.
4. Jangan pernah mengirim secret, kredensial, data pasien/laboratorium, atau data sensitif ke prompt. Gunakan contoh minimal yang sudah disanitasi.

## Selama bekerja
- Berikan instruksi spesifik: file/area, perilaku yang diinginkan, larangan, dan cara memverifikasi.
- Minta agent menelusuri simbol dan alur relevan sebelum mengusulkan perubahan; jangan meminta dump seluruh repository.
- Kerjakan satu perubahan koheren dalam satu sesi. Kelompokkan panggilan independen bila alat mendukungnya, tetapi jangan mengulang pencarian atau verifikasi yang sama tanpa alasan.
- Batasi output: minta ringkasan, diff/berkas yang berubah, hasil tes, serta risiko. Hindari penjelasan panjang yang tidak membantu keputusan.
- Pertahankan tes, validasi keamanan, dan review yang proporsional. Jangan menghemat token dengan melewatkan tes penting atau menyembunyikan ketidakpastian.
- Jika konteks mulai panjang, buat checkpoint singkat: tujuan, keputusan, file yang berubah, pemeriksaan, blocker, dan langkah berikutnya. Mulai sesi baru dengan checkpoint itu, bukan seluruh transkrip.
- Hentikan eksplorasi ketika bukti cukup untuk menyelesaikan tugas; jangan memperluas ruang lingkup tanpa persetujuan.

## Strategi penghematan harian
- Prioritaskan tugas berdasarkan dampak dan tenggat; gabungkan pekerjaan kecil yang berkaitan, tetapi pisahkan perubahan yang berisiko atau tidak terkait.
- Gunakan dokumentasi dan ringkasan yang sudah ada; catat keputusan berulang sekali agar tidak perlu meminta analisis ulang.
- Untuk debugging, kirim error lengkap yang relevan, langkah reproduksi, dan bagian kode terkait—bukan log tak terbatas. Redaksi secret dan data sensitif.
- Untuk perubahan kode, minta diff terkecil yang memenuhi acceptance criteria, lalu jalankan pemeriksaan terarah yang relevan.
- Pantau penggunaan di dashboard/fitur resmi penyedia bila tersedia. Atur limit atau notifikasi hanya melalui kontrol resmi; biaya dan kuota bergantung pada penyedia serta model.

## Penutupan sesi
Tutup dengan ringkasan singkat yang mencakup apa yang selesai, file/perilaku terkait, verifikasi yang benar-benar dijalankan, hasilnya, keputusan yang masih diperlukan, dan risiko tersisa. Simpan checkpoint hanya bila pekerjaan akan berlanjut. Jangan menyatakan perubahan tersimpan atau tes lulus tanpa bukti.

## Templat prompt ringkas

> Tujuan: [hasil yang diinginkan]. Ruang lingkup: [fitur/file]. Ikuti pola repo dan buat perubahan sekecil mungkin. Jangan ubah [batasan]. Verifikasi dengan [tes/perintah yang tersedia]. Laporkan perubahan, hasil pemeriksaan aktual, dan risiko/ketidakpastian. Gunakan data sintetis; jangan tampilkan secret atau data sensitif.
