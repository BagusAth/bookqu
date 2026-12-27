# Mulai di sini

Peta BookQu. Anda tidak perlu membaca semua dokumen: cari pertanyaan Anda di tabel, lalu buka satu file.

BookQu adalah aplikasi booking untuk banyak bisnis sekaligus. Setiap bisnis (**tenant**) punya halaman booking sendiri. Pemilik mengelola usahanya di `/owner`, pelanggan memesan di `/{nama-bisnis}`, dan admin platform bekerja di `/admin`.

## Empat folder

| Folder | Menjawab | Dibaca saat |
|---|---|---|
| [`product/`](product/product.md) | **Apa** yang dibuat | Menentukan fitur, harga, atau aturan bisnis |
| [`technical/`](technical/peta-kode.md) | **Bagaimana** dibuat | Membaca atau mengubah kode |
| [`operations/`](operations/operations.md) | **Bagaimana dijalankan** | Merilis, menangani masalah, bekerja dalam tim |
| [`work/`](work/ROADMAP.md) | **Apa yang sedang dikerjakan** | Memilih tugas berikutnya |

## Saya ingin tahu…

| Pertanyaan | Buka |
|---|---|
| Apa itu BookQu dan apa isi tiap paket? | [product/product.md](product/product.md) |
| Halaman apa saja di portal owner dan apa isinya? | [product/owner-portal.md](product/owner-portal.md) |
| Apa yang wajib dilakukan sistem? (`FR-`, `BR-`, `NFR-`) | [product/requirements.md](product/requirements.md): panjang, cari nomor atau kata kuncinya |
| Keputusan produk apa yang menunggu atau sudah diambil? (`D-`) | [product/product-decisions.md](product/product-decisions.md) |
| Apa arti `namalayanan`, `idtenant`, `sukses`? | [product/glossary.md](product/glossary.md) |
| **Folder kode ini untuk apa? File mana untuk fitur X?** | [technical/peta-kode.md](technical/peta-kode.md) |
| Bagaimana kode harus disusun? | [technical/architecture.md](technical/architecture.md) |
| Bagaimana booking, pembayaran, jadwal, dan lainnya bekerja sekarang? (`INV-`) | [technical/domains/](technical/domains/README.md), satu file per domain |
| Kenapa dulu diputuskan begitu? (`ADR-`) | [technical/adr/](technical/adr/README.md) |
| Warna apa yang boleh dipakai, termasuk warna lembut? | [product/owner-portal.md](product/owner-portal.md) §9 "Soft colours"; untuk halaman publik juga [public-site](technical/domains/public-site.md) |
| Seperti apa acuan tampilannya? | [portal owner](technical/design/papan-jadwal-keputusan.md), [halaman pelanggan](technical/design/desain-a-sampul-imersif.md) |
| Bagaimana cara merilis, backup, dan menangani insiden? | [operations/operations.md](operations/operations.md) |
| Bagaimana tim merencanakan, meninjau, dan menggabungkan pekerjaan? | [operations/workflow.md](operations/workflow.md) |
| Apa yang tersisa sebelum peluncuran? | [work/ROADMAP.md](work/ROADMAP.md) |
| Apa arti nomor `BQ-NNN` di kode? | Masih dikerjakan: `work/BQ-NNN-*.md`. Sudah selesai: [work/done.md](work/done.md) |
| Apa aturan wajib untuk developer dan agent AI? | [AGENTS.md](../AGENTS.md) dan [.ai/rules/](../.ai/rules/index.md) |

## Aturan menjaga dokumen tetap rapi

- **Satu aturan, satu tempat.** Dokumen lain cukup menautkan.
- **Dokumen baru hanya bila perlu:** tidak ada dokumen lama yang bisa memuatnya, dan isinya berumur panjang. Laporan audit, prototipe, dan rencana sementara tidak disimpan di sini.
- **Tugas selesai menjadi satu baris** di `work/done.md`, lalu file tugasnya dihapus. Rinciannya tetap ada di riwayat Git.
- **Nomor tidak pernah dipakai ulang atau diganti:** `FR-`, `BR-`, `NFR-`, `AC-`, `INV-`, `BQ-`, `ADR-`, `D-`.
- **Bedakan sekarang dan target.** `technical/domains/` menjelaskan yang ada sekarang beserta buktinya; `technical/architecture.md` menjelaskan target; `work/` berisi status dan rencana.
- **Istilah status.** Kemampuan: `Implemented`, `Partial`, `Planned`, `Deprecated`. Tugas: `proposed`, `approved`, `in-progress`, `done`, `rejected`.
- **Bahasa.** Dokumen acuan, aturan, dan ADR berbahasa Inggris. `README.md`, halaman ini, `technical/peta-kode.md`, `product/product-decisions.md`, catatan rilis, dan teks aplikasi berbahasa Indonesia (`operations/workflow.md` §11).
- Dokumen acuan hanya berubah dengan persetujuan Tech Lead (`AGENTS.md` → "Who decides").

## Arsip

Dokumen lama tidak hilang, hanya tidak lagi memenuhi folder ini:

| Git tag | Isi |
|---|---|
| `archive/docs-2026-12` | Rencana dan bukti tugas BQ-000 sampai BQ-173 yang sudah selesai, prototipe Papan Jadwal, dan audit desain |
| `baseline-2026-10-30` | Dokumentasi sebelum 30 Okt 2026 |

Melihat isinya: `git show archive/docs-2026-12:docs/work/done/<nama-file>`. Catatan lama bisa menyebut nama orang atau branch yang sudah tidak berlaku.
