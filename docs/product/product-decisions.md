# Keputusan Produk BookQu

Dokumen ini berisi keputusan yang perlu divalidasi Product Lead, dan catatan keputusan produk yang sudah diambil. Setiap entri berisi masalah singkat dan usulan keputusan dari Tech Lead.

**Cara menjawab:** balas dengan nomor entri dan poinnya, misalnya "D-001 setuju semua" atau "D-001 setuju kecuali poin 3: …". Setelah disetujui, Tech Lead membuat pekerjaannya. Keputusan yang sudah diambil bisa dibuka lagi kapan saja dengan menyebut nomornya.

Terakhir diperbarui: 28 Desember 2026

---

## Menunggu keputusan

### D-003 · Apa saja yang bisa dilakukan admin platform di v1

*Status:* Menunggu · *Diajukan:* 30 Okt 2026 · *Menahan rilis:* tidak

*Masalah*
Halaman admin saat ini hanya menampilkan ringkasan dan memproses permintaan pencairan saldo owner. Belum ditentukan apa lagi yang perlu dilakukan admin, misalnya mengurus refund atau membantu bisnis yang bermasalah.

*Usulan keputusan*
1. Admin v1 bisa: memproses pencairan saldo (sudah ada), memproses refund (kalau D-001 poin 7 disetujui), dan melihat daftar bisnis beserta status langganannya.
2. Menonaktifkan bisnis, masuk sebagai owner, dan mengubah langganan secara manual ditunda setelah rilis.

*Catatan 4 Nov 2026:* D-001 sudah disetujui, jadi pemrosesan refund oleh admin ikut dikerjakan sebagai bagian dari D-001. Yang masih menunggu di sini hanya fitur admin di luar pencairan saldo dan refund. Product Lead sengaja menunda entri ini.

*Catatan 28 Des 2026:* tugas admin tetap seperti sekarang untuk sementara (pencairan saldo dan refund). Entri ini dibahas lagi nanti.

*Jawaban Product Lead:* —

---

## Sudah dijawab, dengan isi lengkap

Tidak ada yang perlu dijawab di bagian ini. Entrinya disimpan utuh karena dokumen lain merujuk ke nomor poinnya.

### D-031 · Verifikasi dua langkah untuk admin platform

*Status:* Disetujui · *Diajukan:* 7 Des 2026 · *Diputuskan:* 7 Des 2026 · *Menahan rilis:* tidak

*Masalah*
Admin platform masuk hanya dengan email dan password. Dari halaman admin, admin bisa melihat data semua bisnis dan pendaftar early access, melihat rekening tujuan refund, serta menyetujui dan menyelesaikan pencairan saldo owner. Kalau password admin bocor, semua itu terbuka. Temuan SEC-3 audit 7 Des 2026.

*Usulan keputusan*
1. Admin wajib memakai verifikasi dua langkah: setelah password benar, admin memasukkan kode 6 digit dari aplikasi authenticator di HP (Google Authenticator, Microsoft Authenticator, atau Authy).
2. Saat pertama kali masuk setelah fitur ini dirilis, admin memindai kode QR lalu mendapat 8 kode cadangan sekali pakai untuk dipakai kalau HP hilang.
3. Kode diminta setiap kali admin masuk, termasuk saat memakai "Ingat saya".
4. Kalau HP hilang dan kode cadangan juga hilang, Tech Lead mereset verifikasi admin itu langsung di server.
5. Admin mendapat email setiap kali verifikasi dua langkah diaktifkan, direset, atau kode cadangannya diganti.
6. Owner dan anggota tim tidak berubah. Verifikasi dua langkah untuk owner bisa diajukan terpisah nanti.

*Jawaban Product Lead:* Disetujui sesuai usulan; Tech Lead juga menyetujui BQ-177 (dikonfirmasi melalui developer, 7 Des 2026).

*Diubah 24 Des 2026:* Verifikasi dua langkah menjadi pilihan, menggantikan poin 1 dan 2. Admin masuk dengan password saja sampai ia mengaktifkannya sendiri di menu Keamanan; setelah aktif, poin 3 berlaku. Mengaktifkan meminta password, menonaktifkan meminta password dan kode, dan email poin 5 juga dikirim saat dinonaktifkan. Risiko yang diterima: selama belum aktif, password admin yang bocor membuka semua halaman admin. Disetujui Product Lead dan Tech Lead (dikonfirmasi melalui developer, BQ-193).

### D-028 · Template tampilan siap pakai di menu Tampilan

*Status:* Disetujui · *Diajukan:* 21 Nov 2026 · *Diputuskan:* 21 Nov 2026 · *Menahan rilis:* tidak (hanya sesi 7 BQ-165)

*Masalah*
Owner sudah bisa memilih bentuk tombol (pil, membulat, kotak), gaya kartu (terangkat, garis tepi, lembut), dan huruf di Halaman Booking → Tampilan. Ada 9 kombinasi bentuk dan kartu, ditambah 6 huruf. Owner baru sering tidak tahu kombinasi mana yang cocok, padahal halaman pelanggan yang baru (BQ-165) berubah total mengikuti pilihan itu.

*Usulan keputusan*
1. Menu Tampilan menyediakan 3 template siap pakai: **Modern** (pil + terangkat + Plus Jakarta Sans), **Rapi** (membulat + garis tepi + Inter), dan **Tegas** (kotak + lembut + Outfit).
2. Memilih template hanya mengisi ketiga pengaturan itu di formulir. Warna merek, logo, banner, dan deskripsi tidak berubah. Owner tetap menekan Simpan.
3. Setelah memilih template, owner tetap bebas mengubah tiap pengaturan. Bila kombinasinya tidak sama dengan template mana pun, label menjadi "Kustom".
4. Berlaku untuk semua paket, sama seperti pengaturan Tampilan saat ini (D-009). Tidak ada data baru yang disimpan.

*Jawaban Product Lead:* Disetujui sesuai usulan (dikonfirmasi lewat Tech Lead, 21 Nov 2026).

### D-032 · Paket langganan baru: Basic gratis, Basic+, dan Premium

*Status:* Dijawab Product Lead, dikerjakan lewat BQ-181 · *Diajukan:* 8 Des 2026 · *Dijawab:* 15 Des 2026 · *Menahan rilis:* ya (harga dan isi paket tampil di halaman utama, pendaftaran, dan checkout)

*Masalah*
Paket sekarang mengikuti D-017: Small Rp149.000, Medium Rp299.000, dan Pro Rp499.000 per bulan, semuanya berbayar setelah trial 7 hari. Saat langganan habis, bisnis tidak menerima booking baru (D-002). Product Lead menyusun struktur freemium baru di RAB BookQu (tab "Paket & Fitur", 7 Des 2026). Struktur ini menggantikan D-017, mengubah sebagian D-002, dan memuat beberapa fitur yang belum ada di BookQu. Dasar: temuan SUB-1 sampai SUB-7 audit 7 Des 2026.

*Usulan keputusan*
1. Ada tiga paket: **Basic** gratis, **Basic+** Rp149.000 per bulan, dan **Premium** Rp349.000 per bulan. Paket ini menggantikan Small, Medium, Pro, dan D-017.
2. Batas per paket:

   | Batas | Basic | Basic+ | Premium |
   |---|---|---|---|
   | Booking per bulan | 50 | tanpa batas | tanpa batas |
   | Layanan | 5 | tanpa batas | tanpa batas |
   | Staf | 1 | sampai 3 | sampai 10 |
   | Lokasi | 1 | 1 | multi-cabang |

3. Semua paket mendapat:
   - sistem booking dengan kalender dan slot otomatis, dan halaman booking pelanggan;
   - pembayaran online lewat SingaPay; customer membayar penuh atau DP sesuai pengaturan owner;
   - tandai "Lunas" secara manual untuk pembayaran tunai atau transfer langsung;
   - invoice atau bukti bayar otomatis;
   - logo, warna merek, dan foto sampul di halaman booking (identitas merek, jawaban n);
   - notifikasi email;
   - tombol "Kirim pengingat" yang membuka WhatsApp milik owner sendiri (wa.me, dikirim manual).
4. Basic: halaman booking menampilkan badge "Dibuat dengan BookQu", dashboard dasar (booking hari ini), bantuan lewat panduan dan FAQ.
5. Basic+ mendapat semua isi Basic, ditambah:
   - halaman booking tanpa badge
   - pelanggan bisa memilih barber
   - dashboard lengkap
   - laporan jam ramai dan pelanggan setia
   - ekspor Excel/CSV
   - CRM (riwayat dan catatan pelanggan)
   - promo dan voucher
   - Kasir, maksimal 2 akun (poin 13)
   - Google Calendar, Google Analytics, dan Meta Pixel (jawaban n)
   - bantuan lewat WhatsApp
6. Premium mendapat semua isi Basic+, ditambah:
   - domain sendiri
   - multi-cabang
   - dashboard lanjutan
   - laporan per staf dan per cabang
   - Kasir dan Manajer tanpa batas jumlah akun (poin 13)
   - landing page builder, white-label, dan automation
   - bantuan WhatsApp prioritas
   - pesan promo WhatsApp sebagai add-on berbayar terpisah (sekitar Rp650 per pesan, sudah termasuk PPN)
7. Reminder WhatsApp otomatis (Basic+ 100 pesan per bulan, Premium 300 pesan per bulan, top-up Rp50.000 per 100 pesan) ditampilkan sebagai "Segera hadir". Fitur ini tidak dipasarkan sebagai fitur aktif sampai integrasinya ada. D-021 tetap berlaku untuk integrasi WhatsApp.
8. **Pembayaran dan biaya** (jawaban b):
   - Customer membayar sesuai harga layanan, tanpa biaya tambahan. Biaya tidak boleh dibebankan ke customer, karena aturan Bank Indonesia melarang biaya QRIS ditarik dari konsumen.
   - Biaya SingaPay (0,7%, jawaban r) dan platform fee BookQu dipotong dari dana yang diterima owner. Rincian potongan tampil di dashboard owner.
   - Platform fee per transaksi online: Basic Rp1.000. Basic+ dan Premium tanpa platform fee.
   - Pembayaran langganan: biaya SingaPay ditanggung owner dan ditambahkan ke tagihan langganan.
9. **Batas staf** (jawaban d):
   - Batas staf (Basic 1, Basic+ 3, Premium 10) menghitung staf aktif yang bisa dibooking, yaitu staf yang punya jadwal dan bisa dipilih customer.
   - Akun owner tidak dihitung, kecuali owner juga terdaftar sebagai staf yang bisa dibooking.
   - Staf yang dinonaktifkan atau diarsipkan tidak dihitung.
   - Akun yang tidak bisa dibooking (misalnya kasir) tidak dihitung. Akun seperti ini hanya tersedia di Basic+ dan Premium.
10. **Fitur yang sudah ada tetapi tidak disebut di tabel** (jawaban g) dibagi dengan aturan ini:
    - fitur inti alur booking (customer membuat, mengubah, atau membatalkan booking; owner melihat jadwal; pembayaran online) masuk semua paket;
    - fitur operasional dan pengelolaan bisnis (laporan, data pelanggan, pengaturan per staf) masuk Basic+;
    - fitur skala, branding, dan otomasi (multi-cabang, kustomisasi tampilan, integrasi) masuk Premium;
    - kalau ragu, masuk Basic+;
    - pengecualian (jawaban n): fitur yang berkaitan dengan identitas merek bisnis tetap tersedia di semua paket.

    Pemetaan fitur yang sudah ada. Jawaban n mengoreksi baris tampilan dan integrasi; baris lain tidak dikoreksi Product Lead:

    | Fitur yang sudah ada | Paket sekarang | Paket baru |
    |---|---|---|
    | Kapasitas per slot, walk-in, tidak datang, kebijakan booking, slot otomatis | semua | semua |
    | Link, QR, dan materi promosi (D-010) | semua | semua |
    | Ulasan pelanggan | semua | Basic+ (ragu) |
    | Selesai otomatis, tandai selesai sekaligus, ringkasan mingguan email (D-026) | semua | Basic+ (ragu: bisa juga dianggap otomasi Premium) |
    | Logo, warna merek, dan foto sampul (D-009) | semua | semua (identitas merek) |
    | Menghilangkan badge "Dibuat dengan BookQu" | — | Basic+ |
    | Template tampilan, bentuk tombol, gaya kartu, dan huruf (D-028) | semua | semua (jawaban s) |
    | Domain sendiri dan landing page builder (D-005) | Pro | Premium |
    | Google Calendar, Google Analytics, Meta Pixel (D-019) | semua | Basic+ |
    | Add-on layanan (D-015) | Medium ke atas | Basic+ |
    | Laporan dan ekspor | Medium ke atas | Basic+ |
    | Unit (D-012) | Pro | Basic+ (ragu) |
    | Landing page dan domain sendiri (D-005) | Pro | Premium |
    | API dan webhook | Pro | Premium |

11. **Akun baru** (jawaban h):
    - Selama periode early access, akun yang mendaftar lewat halaman early access langsung mendapat Premium gratis 30 hari, tanpa kartu kredit. Setelah 30 hari berlaku poin 12.
    - Selama trial, kuota reminder WhatsApp dibatasi 50 pesan. Kalau habis, owner bisa membeli top-up. Ini berlaku setelah reminder WhatsApp otomatis tersedia (poin 7).
    - Setelah early access ditutup, akun baru mulai di Basic. Trial hanya bisa didapat lewat kode promo dari tim.
12. **Saat paket berbayar atau trial berakhir** (jawaban i):
    - Pengingat dikirim H-7, H-3, dan H-1 lewat email dan banner di dashboard. Isinya: tanggal berakhir, fitur yang akan nonaktif, jaminan bahwa semua data tetap aman, dan tombol untuk memilih Basic+ atau Premium.
    - Saat berakhir, akun otomatis turun ke Basic. Semua fitur di luar Basic dinonaktifkan, tidak dihapus, dan semua data tetap tersimpan:
      - booking yang sudah terjadwal tetap berlaku;
      - hanya 1 staf yang tetap aktif (dipilih owner), staf lain dinonaktifkan;
      - booking baru dibatasi 50 per bulan, badge "Dibuat dengan BookQu" muncul lagi, dan platform fee Rp1.000 berlaku untuk transaksi online;
      - laporan, CRM, ekspor, promo, dan pengaturan Premium (multi-cabang, kustomisasi) terkunci dengan isinya tetap tersimpan, dan cabang selain cabang utama menjadi read-only;
      - reminder WhatsApp otomatis berhenti, sedangkan top-up yang sudah dibeli tetap tersimpan.
    - Saat owner upgrade lagi, semua fitur, staf, dan pengaturan aktif kembali persis seperti sebelumnya.

13. **Peran per paket** (jawaban e):
    - Basic: hanya Owner. Owner bisa sekaligus menjadi 1 staf yang bisa dibooking.
    - Basic+: Owner, Staf (bisa dibooking, maksimal 3), dan Kasir (maksimal 2 akun). Kasir tidak bisa dibooking dan tidak dihitung dalam batas staf.
    - Premium: Owner, Staf (maksimal 10), Kasir, dan Manajer, tanpa batas jumlah akun Kasir dan Manajer. Begitu multi-cabang rilis, akses Manajer bisa dibatasi per cabang.
    - Alasan: Kasir dibutuhkan barbershop 1 lokasi yang ramai, sedangkan Manajer baru berguna kalau staf atau cabangnya banyak.
14. **Rilis pertama atau "Segera hadir"** (jawaban f): fitur tidak dipasarkan sebagai aktif sebelum benar-benar rilis. Fitur yang belum ada diberi label "Segera hadir" di halaman harga dan di aplikasi.

    | Fitur | Status | Alasan |
    |---|---|---|
    | Customer memilih staf/barber | Rilis pertama | Inti masalah di lapangan (booking ke barber tertentu), dan pembeda utama Basic+ |
    | Badge "Dibuat dengan BookQu" | Rilis pertama | Sederhana dibuat, dan menjadi pembeda Basic dengan paket berbayar |
    | Kode promo untuk trial | Rilis pertama, tanpa tampilan publik | Cukup dari panel admin internal |
    | DP | Tidak dibuat (D-042) | Pembayaran penuh lewat SingaPay sudah cukup |
    | Multi-cabang | Segera hadir | Paling rumit, dan belum ada pelanggan multi-cabang |
    | White-label | Segera hadir | Prioritas rendah |
    | Automation | Segera hadir | Lihat definisi di bawah |

    "Automation" (Premium) berisi aturan siap pakai dengan template yang sudah disediakan, bukan workflow builder bebas:
    - konfirmasi booking otomatis;
    - pengingat follow-up setelah kunjungan, misalnya "Sudah 4 minggu, waktunya potong lagi" ke pelanggan setia;
    - pembatalan otomatis untuk booking yang DP-nya tidak dibayar dalam batas waktu;
    - pesan promo terjadwal, misalnya ucapan ulang tahun pelanggan.

    Karena multi-cabang, white-label, automation, DP, dan reminder WhatsApp otomatis belum ada, Premium di rilis pertama tetap harus bernilai nyata. Minimal Premium sudah mencakup batas 10 staf, peran Manajer, laporan per staf, domain sendiri, dan landing page builder. Template dan pengaturan tampilan tetap di semua paket (jawaban s), jadi tidak menjadi bagian nilai Premium. Tanpa itu, trial Premium early access akan terasa kosong.
15. **Pelanggan Small, Medium, dan Pro yang sudah ada** (jawaban j): semua dipindahkan otomatis. Tidak ada fitur yang hilang, dan tidak ada yang membayar lebih mahal dari sekarang.

    | Paket lama | Pindah ke | Harga |
    |---|---|---|
    | Small (Rp149.000) | Basic+ | Rp149.000, sama dengan sekarang |
    | Medium (Rp299.000) | Premium | Rp299.000 dikunci 12 bulan, lalu Rp349.000 |
    | Pro (Rp499.000) | Premium | Rp349.000, langsung lebih murah |

    - Pelanggan lama yang sudah punya staf melebihi batas paket barunya tetap bisa memakai semua stafnya. Batas hanya berlaku untuk penambahan staf baru.
    - Pemberitahuan dikirim 30 hari sebelum perubahan. Pelanggan tidak perlu melakukan apa pun.
    - Alasan: pelanggan awal adalah aset paling berharga. Menaikkan harga atau mengurangi fitur mereka berisiko kehilangan testimoni pertama.
16. **Batas 50 booking di Basic** (jawaban k):
    - Yang dihitung adalah booking yang dibuat customer lewat halaman booking dan berstatus terkonfirmasi atau selesai. Booking yang dibatalkan tidak dihitung.
    - Walk-in dan booking yang diinput manual oleh owner di dashboard tidak dihitung dan tidak dibatasi. Owner didorong mencatat semua pelanggannya di BookQu.
    - Saat batas tercapai, halaman booking tidak ditutup total. Halaman menampilkan pesan "Booking online bulan ini sudah penuh" dengan tombol Chat via WhatsApp (wa.me ke nomor bisnis).
    - Booking yang sudah terjadwal tetap berlaku.
    - Owner mendapat notifikasi saat kuota mencapai 40 (80%) dan saat habis, masing-masing dengan ajakan upgrade ke Basic+.
    - Kuota direset setiap tanggal 1 pukul 00.00 WIB.
17. **DP** (jawaban l; **diarsipkan, tidak dibangun, lihat D-042**):
    - Owner memilih satu mode di pengaturan bisnis: persentase 10–100% dari harga layanan, atau nominal tetap (misalnya Rp10.000 atau Rp20.000), paling besar sebesar harga layanan.
    - Pengaturan berlaku untuk semua layanan. Pengaturan per layanan menyusul.
    - Sisa pembayaran dibayar di tempat (tunai, transfer, atau QRIS milik bisnis), lalu owner menandai booking "Lunas".
    - DP dihitung sebagai satu transaksi online, jadi platform fee Basic Rp1.000 berlaku sekali. Sisa pembayaran di tempat tidak kena biaya.
    - Saat pembatalan, DP mengikuti D-001 tanpa aturan khusus (jawaban q):
      - customer hanya bisa mengajukan refund DP bila owner menyalakan refund, sebelum batas waktu di Kebijakan Booking, dan owner memutuskan 100%, 50%, atau tolak;
      - bila refund nonaktif, batas waktu sudah lewat, atau customer tidak datang, DP tetap menjadi milik owner;
      - bisnis yang membatalkan: DP selalu dikembalikan penuh.
18. **Biaya saat refund** (jawaban m): customer selalu menerima kembali 100% dari yang dibayarkan. Biaya ditanggung pihak yang menyebabkan pembatalan.

    | Penyebab refund | Biaya SingaPay | Platform fee (Basic) |
    |---|---|---|
    | Bisnis membatalkan | Ditanggung owner | Tidak dikembalikan ke owner |
    | Customer membatalkan sesuai D-001 | Ditanggung owner | Tidak dikembalikan ke owner |
    | Kesalahan sistem BookQu (booking ganda, error pembayaran) | Ditanggung BookQu | Dikembalikan ke owner |

    Biaya refund dipotong dari saldo owner di BookQu. Refund tetap ditransfer manual oleh admin platform dari rekening platform (FR-REFUND-007), karena dukungan refund QRIS lewat API SingaPay belum dikonfirmasi. Refund lewat API bisa diajukan lagi bila SingaPay mendukungnya.
19. **Early access** (jawaban o):
    - Early access ditutup otomatis pada **31 Januari 2027 pukul 23.59 WIB** (jawaban p). Tanggal dan jam diatur di panel admin, lalu diumumkan di halaman early access dan Instagram. Hanya Product Lead yang bisa mengubah tanggal itu atau menutup lebih awal.
    - Yang berhak atas Premium gratis 30 hari adalah email yang terdaftar early access sebelum tanggal tutup, bukan berdasarkan tanggal pembuatan akun.
    - Pendaftar punya 14 hari setelah undangan aktivasi dikirim untuk membuat akun. Selama masih dalam 14 hari itu, trial Premium tetap berlaku walaupun akun dibuat setelah early access ditutup.
    - Masa 30 hari dihitung sejak akun dibuat, bukan sejak mendaftar early access.
    - Lewat dari 14 hari, akun mulai di Basic. Tim tetap bisa memberi trial lewat kode promo.

*Mengubah keputusan lain bila disetujui*
- **D-001**: tidak berubah. DP mengikuti aturan refund D-001 (poin 17), ditambah pembagian biaya refund (poin 18).
- **D-002**: langganan yang habis tidak lagi menghentikan booking baru, tetapi turun ke Basic. Pengingat menjadi H-7, H-3, dan H-1 (sebelumnya 3 hari, 1 hari, dan saat habis). Satu kali trial per akun tetap berlaku.
- **D-009** dan D-028: logo, warna merek, foto sampul, template tampilan, bentuk tombol, gaya kartu, dan huruf tetap di semua paket.
- **D-011**: muncul konsep "staf yang bisa dibooking" (punya jadwal dan bisa dipilih customer), terpisah dari akun tim. Manajer hanya di Premium, Kasir mulai Basic+.
- **D-017** (dan tabel paket di `docs/product/product.md` §7): digantikan seluruhnya.
- **D-019**: Google Calendar, Google Analytics, dan Meta Pixel pindah dari semua paket ke Basic+.
- **D-021**: uang muka (DP), yang sebelumnya ditunda setelah rilis, dijadwalkan di rilis kedua.
- **D-026**: selesai otomatis, tandai selesai sekaligus, dan ringkasan mingguan pindah ke Basic+ (poin 10).
- **D-030**: pendaftar early access mendapat Premium 30 hari lewat sistem (poin 11 dan 19).
- *Untuk diketahui, 1 Nov 2026:* biaya 0% untuk uang booking diganti dengan potongan biaya SingaPay dan platform fee (poin 8). Tombol "Tandai Lunas" kembali ada untuk pembayaran tunai atau transfer langsung. Booking yang masih menunggu pembayaran online tetap tidak boleh ditandai lunas, supaya customer tidak membayar dua kali.

*Yang perlu dijawab atau dikonfirmasi sebelum dikerjakan*

Semua pertanyaan sudah dijawab Product Lead. a sampai o dijawab pada 8 dan 11 Des 2026 (poin 1 sampai 19). p sampai s dijawab pada 15 Des 2026:

p. ~~**Tanggal tutup early access.**~~ 31 Januari 2027 pukul 23.59 WIB (poin 19).
q. ~~**DP dan D-001.**~~ DP mengikuti D-001 (poin 17).
r. ~~**Konfirmasi ke SingaPay.**~~ Tarif SingaPay 0,7% (poin 8). Dukungan refund QRIS lewat API belum dikonfirmasi, jadi refund tetap manual oleh admin platform (poin 18).
s. ~~**Kustomisasi tampilan lanjutan di Premium.**~~ Template tampilan, bentuk tombol, gaya kartu, dan huruf tetap di semua paket. Alasannya: fitur ini sudah dipakai pengguna, mengambilnya kembali terasa seperti hukuman, dan halaman Basic yang jelek ikut merusak citra BookQu karena memuat badge "Dibuat dengan BookQu".

*Setelah disetujui:* Tech Lead membuat work item heavy lane, lalu memperbarui tabel paket di `docs/product/product.md` §7. Ruang lingkupnya: tabel `plans`, aturan langganan dan EntitlementRules, aktivasi Basic tanpa pembayaran, turun ke Basic, staf yang bisa dibooking, potongan biaya, kuota booking, migrasi pelanggan lama, trial early access, kode promo, dan halaman harga.

*Jawaban Product Lead:* semua poin dijawab melalui developer: a, b, c, d, g, h, dan i pada 8 Des 2026; e, f, j, k, l, m, n, dan o pada 11 Des 2026; p, q, r, dan s pada 15 Des 2026. Jawabannya tertulis di poin 1 sampai 19. Tech Lead mencatat keputusan akhirnya dan membuat work item.

---

## Untuk diketahui (tidak perlu keputusan)

Perubahan teknis yang terlihat oleh owner atau pelanggan, diputuskan Tech Lead:

- *1 Nov 2026:* selama pelanggan masih dalam waktu pembayaran online (15 menit), owner tidak bisa membatalkan atau menandai lunas booking itu. Ini mencegah pelanggan membayar dua kali.
- *1 Nov 2026:* tombol "Tandai Lunas" untuk booking yang dibayar online dihapus. Kalau pelanggan membayar tunai di tempat, owner mencatatnya sebagai booking walk-in.
- *1 Nov 2026:* kalau pelanggan sampai membayar dua kali, sistem mencatat refund dan memberi tahu owner, tidak lagi diam saja.
- *1 Nov 2026:* trial atau langganan yang sudah habis tidak lagi mendapat manfaat Pro. Perilaku setelah habis mengikuti D-002.
- *4 Nov 2026:* satu akun hanya untuk satu bisnis. Owner yang ingin membuka bisnis lain mendaftar dengan akun terpisah.
- *16 Nov 2026:* di Beranda, "Tandai selesai" muncul begitu sesi dimulai, sama seperti di panel booking. "Tidak datang" bisa ditandai langsung dari Beranda setelah sesi berakhir. (BQ-160)
- *16 Nov 2026:* tampilan portal owner memakai warna BookQu (ungu dan oranye) dan huruf Plus Jakarta Sans. Jadwal hari ini di Beranda tampil sebagai garis waktu dengan penanda jam sekarang. Tombol tengah di HP bernama "Walk-in". Fitur dan alurnya tidak berubah. (BQ-161)
- *21 Nov 2026:* semua halaman pelanggan (toko, jadwal, pembayaran, kelola reservasi, ubah jadwal, invoice, dan halaman error) mendapat tampilan baru yang sepenuhnya mengikuti warna merek, huruf, bentuk tombol, dan gaya kartu pilihan owner. Banner bisnis menjadi latar sampul toko. Judul toko menjadi "Reservasi di {nama bisnis}". Aturan harga, jadwal, pembayaran, dan refund tidak berubah. (BQ-165)
- *27 Des 2026:* di Pelanggan, satu pelanggan tampil dengan nama dari booking terbarunya, dan pencarian mencocokkan nama serta kontak terbaru itu. Sebelumnya nama yang tampil dipilih menurut abjad dari semua bookingnya. Nama di setiap booking tidak berubah. (BQ-201)

---

## Sudah diputuskan

- D-048 · Demo di halaman depan meniru halaman asli · Usulan bergambar disetujui Tech Lead pada 29 Des 2026; Product Lead bisa membukanya lagi: HP pelanggan dan layar owner di demo mengikuti bentuk aplikasi sekarang. Menu owner menjadi 10, ditambah Layanan dan Ulasan. Cerita enam langkah tetap, dan bagian lain di halaman depan tidak berubah → BQ-217
- D-047 · Halaman pesan sampai kelola untuk pelanggan, dan semua email · Usulan bergambar disetujui Tech Lead pada 29 Des 2026; Product Lead bisa membukanya lagi:
  1. Halaman data, bayar, lunas, kelola, ubah jadwal, dan pengembalian dana memakai bentuk baru di HP, tablet, dan komputer. Harga dan aturan pemesanan tidak berubah → BQ-216
  2. Semua email ke pelanggan, owner, dan tim memakai satu keluarga bentuk. Email ke pelanggan memakai nama, warna, dan foto bisnis → BQ-216
  3. Email baru ke pelanggan: pembayaran terlambat, pengajuan pengembalian dana diterima, dan ajakan memberi ulasan sehari setelah sesi (hanya paket yang punya ulasan) → BQ-216
  4. Alasan pembatalan yang ditulis bisnis dibaca pelanggan, di email dan di halaman kelola. Alasan untuk permintaan batal dari kasir dan alasan lama sebelum aturan ini tetap hanya untuk tim → BQ-216
  5. Saat uang harus dikembalikan (bayar terlambat atau bisnis membatalkan), pelanggan mengisi sendiri rekening tujuannya, satu kali → BQ-216
- D-046 · Bentuk baru untuk lima tampilan owner · Usulan bergambar disetujui Tech Lead pada 29 Des 2026; Product Lead bisa membukanya lagi: kelas berkuota digambar per kursi, pendapatan per hari di HP tampil tujuh hari sekaligus, jam ramai menonjolkan jam sepi, Kalender Minggu di HP memakai satu garis jam, dan pelanggan di HP memakai kartu stempel dengan nomor HP tetap tampil. Aturan bisnis tidak berubah → BQ-215
- D-045 · Aturan kecil hasil audit portal owner · Diputuskan Tech Lead pada 28 Des 2026; Product Lead bisa membukanya lagi: booking yang waktu bayarnya habis tidak dihitung di Kalender dan Beranda, dan masuk tab Dibatalkan. Tab Semua mulai dari hari ini. Promo yang kuotanya habis tidak lagi disebut aktif. Potongan harga akhir pekan paling banyak 99%. Kelas yang masih punya kursi disebut "Terisi sebagian". Selama refund atau permintaan batal menunggu keputusan, panel booking hanya menawarkan keputusan itu. Akun tidak bisa dihapus selama masih ada saldo (sudah berlaku, sekarang tombolnya ikut mati). Tagihan paket tampil 10 per halaman → BQ-214
- D-044 · Kalender dan Papan hari ini untuk hari yang ramai · Usulan bergambar disetujui Tech Lead pada 28 Des 2026; Product Lead bisa membukanya lagi: Kalender Hari menampilkan semua layanan, satu baris per layanan, tanpa batas 6 kolom. Kalender Minggu menjadi satu baris per layanan dengan jumlah booking dan jam kosong per hari; nama pelanggan terbuka saat kotaknya diklik. Papan hari ini mulai dari jam sekarang, dan sesi yang sudah lewat dilipat. Berlaku juga di HP → BQ-213
- D-043 · Tampilan baru semua halaman portal owner · Usulan bergambar disetujui Tech Lead pada 28 Des 2026; Product Lead bisa membukanya lagi: isi dan aturan bisnis tetap, susunan halaman, form, dan dialog diperbarui. Daftar Booking tidak berubah. Di Beranda, peringatan slot hampir habis dan rekening pencairan pindah dari spanduk ke "Perlu Anda". Tambahan dengan stok 3 atau kurang ditandai "Hampir habis" (hanya tampilan) → BQ-212
- D-042 · Tidak ada pembayaran DP · Diputuskan Tech Lead pada 28 Des 2026; Product Lead bisa membukanya lagi: "Pembayaran DP (Segera hadir)" dihapus dari isi paket Basic+ dan DP tidak lagi dijadwalkan di rilis kedua. Pelanggan tetap membayar penuh saat memesan online. Rancangan aturannya di D-032 poin 17 disimpan sebagai arsip dan tidak dibangun. Pilihan "bayar di tempat" (D-040 poin 4) tetap belum diputuskan
- D-041 · Perbaikan kecil dari pemeriksaan sebelum rilis · Diputuskan Tech Lead pada 28 Des 2026; Product Lead bisa membukanya lagi:
  1. Saldo di bawah batas minimal pencairan boleh dicairkan, tetapi harus seluruhnya → BQ-211
  2. Saat owner mengisi jam buka untuk pertama kali, formulir menyarankan slot otomatis untuk semua layanan. Owner tetap bisa memilih lain sebelum menyimpan → BQ-211
- D-040 · Keputusan sebelum rilis pertama · Disetujui Product Lead dan Tech Lead pada 28 Des 2026, disampaikan Tech Lead:
  1. Rilis pertama diuji di situs percobaan (staging) dulu, baru ke situs asli → BQ-017
  2. Saldo bisnis yang minus karena biaya refund tertutup dari booking berikutnya. Kalau bisnis itu berhenti memakai BookQu, sisanya ditanggung BookQu
  3. "Pendapatan bersih" di Laporan, ekspor, dan email ringkasan mingguan dikurangi biaya layanan pembayaran online → BQ-209
  4. Pilihan "bayar di tempat" saat booking online belum diputuskan. Dibahas lagi bersama DP setelah rilis pertama dan belum pasti dibuat, jadi jangan dijanjikan
  5. Pelanggan paket lama tidak diberi pemberitahuan khusus karena belum ada yang berlangganan. Daftarnya tetap dicek sekali saat rilis
  6. Kebijakan Privasi dan Syarat & Ketentuan dicocokkan dengan fitur sekarang; naskahnya disetujui dulu sebelum tayang → BQ-210
  7. Durasi layanan tetap bebas dalam menit, dan satu pembayaran tetap mendapat satu ulasan → BQ-171 ditutup
- D-039 · Halaman depan baru, jalan ke early access, dan pengingat lewat email · Disetujui pada 28 Des 2026, disampaikan Tech Lead: halaman depan memuat demo yang bisa dicoba, juga di alamat `/demo`. Selama early access dibuka, tombol "Mulai gratis" menuju pendaftaran early access supaya akun baru langsung mendapat Premium; setelah ditutup, tombol kembali menjadi "Buat akun gratis" dan menuju pendaftaran biasa. Tombol paket di daftar harga tetap menuju pendaftaran biasa. Pendaftar early access menerima satu email konfirmasi berisi langkah berikutnya. Pelanggan menerima satu email pengingat sehari sebelum jadwalnya, untuk semua paket; pengingat WhatsApp otomatis tetap ditunda (D-021). Lama pencairan dan nama tim ditunda dan belum tampil di halaman → BQ-207, BQ-208
- D-037 · Sewa per jam untuk lapangan dan studio · Disetujui pada 28 Des 2026, disampaikan Tech Lead: owner memilih cara jual tiap layanan, disewa satu pihak dengan satu harga atau dipakai bersama dengan harga per orang, dan layanan lama tidak berubah sampai owner memilih; jam tutup boleh 24.00 atau lewat tengah malam, dan slot dihitung pada tanggal mulainya; booking beberapa jam dipindah sekaligus; owner bisa mencatat beberapa jam berurutan dengan satu pembayaran, dan booking mingguan 2 sampai 12 pertemuan; semua paket, tanpa uang muka → BQ-194
- D-034 · Pola header halaman booking · Disetujui pada 28 Des 2026, disampaikan Tech Lead: delapan pola garis; bawaannya mengikuti jenis bisnis, owner bisa memilih sendiri dengan pratinjau langsung, dan foto sampul tetap menggantikan pola di halaman utama; semua paket
- D-033 · Bunyi penawaran early access · Disetujui pada 28 Des 2026, disampaikan Tech Lead: "Premium gratis 30 hari, tanpa kartu kredit", lalu bisnis lanjut di Basic yang gratis. Janji harga spesial dihapus dari halaman. Tanggal tutup tetap 31 Januari 2027 pukul 23.59 WIB
- D-038 · Cara masuk ke akun, dan early access untuk akun lama · Disetujui Product Lead dan Tech Lead pada 27 Des 2026: akun yang dibuat lewat Google bisa membuat kata sandi langsung di Pengaturan → Akun setelah mengonfirmasi akun Google yang sama, atau lewat link di email; Google tetap terhubung dan keduanya bisa dipakai. Akun Google bisa diputus kalau kata sandi sudah ada. Email akun baru berganti setelah email baru dikonfirmasi oleh pemilik akun, dan link verifikasi mengaktifkan akun setelah pemiliknya masuk. Percobaan kata sandi dibatasi per akun. Undangan tim bisa diterima dengan Google. Pemilik diberi tahu lewat email saat cara masuknya berubah. Akun lama yang mendaftar early access boleh memulai Premium 30 hari sekali dari halaman Langganan, walau dulu pernah memakai masa percobaan paket lama. Langganan aktif tanpa tanggal akhir berakhir pada tanggal akhir masa percobaannya. Mengubah D-029 dan D-032 → BQ-204, BQ-205, BQ-206
- D-036 · Empat template halaman depan dan layar pengaturannya · Disetujui pada 24 Des 2026, disampaikan developer setelah melihat keempat contoh tampilan: Arena (tegas), Etalase (seperti depan toko), Teduh (tenang), dan Bingkai (gambar jadi bintang) menggantikan tiga template lama. Halaman terisi otomatis dari data bisnis, lalu owner bisa mengganti warna, huruf, sudut, tombol, latar, urutan dan isi tiap bagian, serta menambah sampai 3 bagian bebas, sambil melihat pratinjaunya. Perubahan tersimpan otomatis sebagai draf; pelanggan baru melihatnya setelah owner menekan Terbitkan. Bagian tanpa data tidak tampil. Ulasan yang tampil adalah tiga terbaru yang tidak disembunyikan, dengan nama belakang disingkat; nilai rata-ratanya menghitung semua ulasan. Promo tampil hanya kalau dipilih owner dan masih berlaku. Halaman depan lama yang sudah terbit otomatis memakai template baru yang paling mirip. Hak paket tidak berubah: Premium. Mengganti pilihan template di D-009 → BQ-196
- D-035 · Halaman depan di domain sendiri, terpisah dari halaman booking · Disetujui Product Lead dan dikonfirmasi Tech Lead pada 24 Des 2026: alamat utama domain bisnis membuka halaman depan, dan pemesanan ada di alamat yang sama dengan akhiran /booking. Link BookQu hanya membuka halaman booking, untuk semua paket. Kalau halaman depan belum diterbitkan atau paketnya tidak termasuk, domain bisnis langsung membuka halaman booking. Halaman depan yang sudah diterbitkan tanpa domain yang terhubung belum terlihat pelanggan, tetapi isinya tetap tersimpan dan owner bisa melihat pratinjaunya. Bagian bawah halaman depan memuat "© tahun dan nama bisnis · Didukung oleh BookQu"; badge di halaman booking tetap mengikuti D-032. Hak paket tidak berubah: Premium. Melengkapi D-005 dan D-009. Template dan pengaturan tampilan yang baru menyusul lewat keputusan terpisah → BQ-195
- D-027 · Sesi lama saat fitur selesai otomatis pertama kali berjalan · Disetujui Product Lead dan Tech Lead pada 19 Nov 2026, dikonfirmasi melalui developer. Usulan utama diterapkan, mulai dari sesi yang berakhir sejak fitur diaktifkan, termasuk saat diaktifkan kembali. Sesi lama bisa ditutup manual → BQ-163
- D-030 · Halaman pendaftaran early access · Disetujui Product Lead pada 23 Nov 2026 (persetujuan Tech Lead untuk tabel baru dicatat di BQ-175): halaman publik `bookqu.my.id/early-access` mengajak bisnis mendaftar early access (gratis 1 bulan, dibantu setup, masukan didengar, harga spesial); formulir meminta nama lengkap, nama bisnis, jenis bisnis (teks bebas), email, dan nomor WhatsApp, semuanya wajib dan divalidasi; satu email hanya bisa mendaftar sekali; data disimpan dan hanya dipakai untuk menghubungi pendaftar; admin platform melihat daftar pendaftar di tab "Early access" dengan pencarian, dan jumlahnya di dashboard; menandai pendaftar sudah dihubungi dan export CSV belum termasuk → BQ-175
- D-029 · Masuk dan daftar dengan akun Google · Disetujui Product Lead dan Tech Lead pada 22 Nov 2026, dikonfirmasi melalui developer: tombol "Masuk dengan Google" di halaman masuk dan daftar; bisa dipakai pemilik dan anggota tim (Manajer, Kasir), admin platform tetap memakai email dan password; daftar baru lewat Google mengambil nama dan email dari Google, lalu pemilik tetap mengisi nomor HP, nama, jenis, dan alamat bisnis serta menyetujui ketentuan, mendapat trial 7 hari seperti biasa, dan emailnya langsung terverifikasi; akun lama dengan email yang sama otomatis terhubung saat pertama kali masuk dengan Google, hanya bila Google menyatakan email itu terverifikasi; akun yang dibuat lewat Google belum punya password, jadi untuk mengubah email, menghapus akun, dan mengubah rekening penarikan (D-004) pemilik membuat password dulu lewat link email; pelanggan tetap tidak perlu login → BQ-172

### Keputusan sebelum dokumen ini dibuat

Diambil Tech Lead sebelum peran Product Lead ditetapkan. Product Lead bisa membuka lagi keputusan mana pun.

- *18 Okt 2026 · Rilis fitur bertahap:* analitik, laporan jadwal, dan integrasi tampil tetapi terkunci. Voucher, item tambahan, staf dan sumber daya, tampilan toko, pembayaran langsung, aset, dan landing page disembunyikan sampai siap. (ADR-0002, ADR-0011)
- *18 Okt 2026 · Pembayaran:* SingaPay menjadi gateway utama dan Midtrans sebagai alternatif. (ADR-0001)
- *30 Okt 2026 · Link kelola booking pelanggan:* pelanggan mengelola booking lewat link aman yang dikirim ke email dan punya masa berlaku. Link lama yang memakai token di alamatnya tidak berlaku lagi. (ADR-0006)
- *30 Okt 2026 · Batas waktu pembayaran:* pelanggan punya 15 menit untuk membayar booking; owner punya 60 menit untuk membayar langganan. Slot dipegang selama waktu itu. (ADR-0009)
- *1 Nov 2026 · Semua pembayaran lewat rekening platform:* mode owner memakai akun Midtrans sendiri dimatikan untuk v1. (BQ-079)
- *1 Nov 2026 · Saldo dan pencairan:* uang booking masuk sebagai saldo owner tanpa potongan (biaya 0% di v1). Owner meminta pencairan, admin memeriksa dan mentransfer manual. (BQ-015)
- *1 Nov 2026 · Saldo awal:* saldo owner mulai dari 0 saat rilis; pembayaran sebelum rilis tidak dihitung. (BQ-015)
- *1 Nov 2026 · Cek status ke SingaPay:* selain menunggu notifikasi, sistem bisa menanyakan status pembayaran langsung ke SingaPay. (BQ-074)
- *1 Nov 2026 · Booking 3 langkah:* alur booking pelanggan menjadi Layanan → Jadwal → Data & Pembayaran, dari desain baru. (BQ-084)

### Keputusan lewat dokumen ini

- D-001 · Refund booking opsional dan diputuskan owner · Disetujui 4 Nov 2026: owner menentukan apakah pelanggan boleh mengajukan refund; pengajuan diputuskan 100%, 50%, atau tolak; uang dikembalikan admin; pembatalan booking berbayar oleh bisnis selalu refund penuh; aturannya diatur di Kebijakan Booking → BQ-138
- D-002 · Saat trial atau langganan berakhir · Disetujui 4 Nov 2026: owner tetap bisa masuk dan mengurus booking yang ada tetapi tidak bisa membuat yang baru; halaman booking tidak menerima booking baru; tanpa masa tenggang; perpanjangan menyambung tanggal berakhir; pengingat 3 hari, 1 hari, dan saat habis; satu kali trial per akun → BQ-139
- D-004 · Rekening penarikan saldo disimpan · Disetujui 4 Nov 2026: sampai 3 rekening dengan 1 rekening utama, konfirmasi password saat menyimpan, mengubah, atau menghapus, dan email setiap ada perubahan → BQ-123, BQ-124, BQ-125
- D-005 · Domain sendiri untuk halaman booking · Disetujui 4 Nov 2026: fitur Pro, diatur di menu Halaman Booking dengan panduan DNS dan pengecekan otomatis → BQ-154
- D-006 · Pindah jadwal ke slot dengan harga berbeda · Disetujui 4 Nov 2026: pelanggan hanya bisa pindah ke slot yang sama atau lebih murah, tanpa pengembalian selisih; owner boleh ke slot mana pun, dan selisihnya ditampilkan serta dicatat → BQ-140
- D-007 · Peta halaman owner · Disetujui 4 Nov 2026 (Revisi 1): 15 menu dalam lima kelompok dengan satu tugas per halaman, satu panel booking yang sama di semua halaman, Kebijakan Booking di Pengaturan, semua fitur lama tetap ada kecuali yang dihapus oleh D-011 dan D-016, alamat lama dialihkan, halaman baru ditulis dulu sebelum dibangun → BQ-128 sampai BQ-145
- D-008 · Daftar fitur paket hanya berisi fitur yang benar-benar ada · Ditutup 4 Nov 2026: digantikan D-017
- D-009 · Logo, sampul, dan warna halaman booking untuk semua paket · Disetujui 4 Nov 2026: semua paket mengatur logo, sampul, warna, dan deskripsi di menu Halaman Booking dengan pratinjau HP; semua gambar dari satu galeri media; landing page lengkap tetap khusus Pro → BQ-142
- D-010 · Link, QR, dan materi promosi untuk semua paket · Disetujui 4 Nov 2026: salin, buka, dan bagikan link ke WhatsApp, QR, poster siap cetak, teks bio Instagram dan pesan WhatsApp siap pakai → BQ-142
- D-011 · Staf adalah akun tim dengan peran Pemilik, Manajer, dan Kasir · Disetujui 4 Nov 2026: staf adalah anggota tim yang login, bukan penyedia layanan; Kasir hanya mengajukan pembatalan; undangan lewat email dan akses bisa dicabut; setiap aksi dicatat dengan nama pelakunya → BQ-131, BQ-146
- D-012 · Unit yang dipakai beberapa layanan · Disetujui 4 Nov 2026: unit tidak bisa terpesan dua kali di jam yang sama walaupun layanannya berbeda; bentrok yang sudah ada ditampilkan; paket Pro → BQ-152
- D-013 · Status booking "Tidak datang" · Disetujui 4 Nov 2026: status akhir baru setelah jadwal lewat; uang tidak dikembalikan otomatis; tampil di Laporan → BQ-153
- D-014 · Lebih dari satu peserta per slot · Disetujui 4 Nov 2026: kapasitas per layanan, awalnya 1; satu booking boleh untuk beberapa peserta selama sisa kapasitas cukup, harga per peserta; semua paket → BQ-151
- D-015 · Promo dan add-on masuk ke total pembayaran · Disetujui 4 Nov 2026: pelanggan memilih add-on dan memakai kode promo saat booking; nominal yang dibayar dicatat tetap; refund dari nominal yang dibayar; paket Medium ke atas → BQ-148, BQ-149, BQ-150
- D-016 · Gateway pembayaran milik bisnis tidak ditawarkan · Disetujui 4 Nov 2026: pilihan dan kredensial gateway milik bisnis dihapus; semua pembayaran lewat BookQu → BQ-157
- D-017 · Pembagian fitur per paket · Disetujui 4 Nov 2026: Small 5 layanan, 300 booking per bulan, tanpa akun tim; Medium layanan tanpa batas, 500 booking, Laporan dan ekspor, promo dan add-on, 2 akun tim; Pro booking tanpa batas, 10 akun tim, Unit, landing page dan domain sendiri, API dan webhook; harga tetap; menggantikan D-008 → BQ-130
- D-018 · Produksi dirilis setelah semua fitur rancangan ulang selesai · Disetujui 4 Nov 2026: rilis setelah semua fitur dalam cakupan selesai dan teruji; perbaikan keamanan yang mendesak boleh dirilis lebih dulu → BQ-158
- D-019 · Integrasi yang bisa dihubungkan owner · Disetujui 4 Nov 2026: Google Calendar, Google Analytics, dan Meta Pixel untuk semua paket; API dan webhook untuk Pro; WhatsApp Business ditunda (D-021) → BQ-155, BQ-156
- D-020 · Aturan pemesanan tambahan di Kebijakan Booking · Disetujui 4 Nov 2026: batas paling lambat memesan, paling jauh hari ke depan, dan jeda antar booking; booking langsung berlaku setelah dibayar, tanpa persetujuan manual → BQ-144
- D-021 · Yang tidak termasuk rilis ini · Disetujui 4 Nov 2026: slot otomatis dari jam buka, tutup otomatis di libur nasional, saran otomatis di Laporan, uang muka, pengingat dan integrasi WhatsApp, serta peran buatan sendiri diajukan lagi setelah rilis
- D-022 · Tiga fitur yang sudah ada tetapi belum diterima resmi · Disetujui 4 Nov 2026: reset password lewat link email sekali pakai yang punya masa berlaku; pembatasan percobaan login, pendaftaran, reset password, dan formulir publik per akun dan per alamat internet; halaman utama BookQu dengan paket dan harga mengikuti D-017 → sudah ada di kode (FR-AUTH-007, FR-AUTH-008, FR-PUBLIC-005)
- D-023 · Durasi layanan dan interval slot kelipatan 5 menit · Disetujui 5 Nov 2026: owner hanya bisa menyimpan durasi layanan dan interval jadwal massal dalam kelipatan 5 menit; layanan lama yang tidak sesuai harus diubah saat diedit → BQ-114
- D-024 · Empat tombol bantu baru di portal owner · Disetujui 16 Nov 2026: tautan ke booking setelah walk-in; tombol "Isi dari jam buka" di form buat slot sekaligus (owner tetap menyimpan sendiri, berbeda dengan slot otomatis D-021); simulasi harga menampilkan aturan yang menentukan harga; uji dan kirim ulang webhook untuk paket Pro → BQ-160
- D-025 · Tampilan portal owner "Papan Jadwal" beserta perubahan isi dan fitur barunya · Disetujui 17 Nov 2026: semua perubahan isi halaman dan fitur baru di prototipe dibangun, termasuk slot otomatis dan kalimat kesimpulan di Laporan yang dibuka kembali dari D-021; dikerjakan dulu di branch tersendiri dan baru masuk ke versi utama setelah Tech Lead memutuskan; daftar lengkapnya di `docs/technical/design/papan-jadwal-keputusan.md` → BQ-162
- D-026 · Aturan rinci fitur baru portal owner (lanjutan D-025) · Disetujui 17 Nov 2026 kecuali sumber booking: slot otomatis dinyalakan per layanan sampai 30 hari ke depan di semua paket; selesai otomatis 6 jam setelah sesi, aktif dan bisa dimatikan, tidak berlaku untuk tidak datang atau minta refund; tutup banyak sekaligus untuk pemilik, manajer dan kasir; ringkasan mingguan email Senin pagi untuk Pemilik, aktif dan bisa dimatikan; promo jam sepi persen atau nominal di hari dan jam pilihan pemilik untuk Medium ke atas, dengan saran jam sepi di Laporan; tabel isi paket di `docs/product/product.md` diperbarui; rilis v1.0.0 menunggu BQ-162. Sumber booking per kanal disembunyikan dulu karena penanda link belum ada; sumber online dan walk-in tetap seperti sekarang → BQ-162
