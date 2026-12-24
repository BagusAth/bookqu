<x-public.landing.layout title="Syarat & Ketentuan - BookQu">
    <x-public.landing.legal title="Syarat & Ketentuan" updated="24 September 2026" picture="dokumen" :sections="[
        'Tentang BookQu',
        'Akun Pengguna',
        'Penggunaan Layanan',
        'Booking dan Transaksi',
        'Pembayaran',
        'Paket dan Biaya Layanan',
        'Konten dan Data Pengguna',
        'Hak Kekayaan Intelektual',
        'Ketersediaan Layanan',
        'Batasan Tanggung Jawab',
        'Penghentian Akun',
        'Perubahan Syarat & Ketentuan',
        'Kontak',
    ]">
        <x-slot:intro>
            <p>Selamat datang di BookQu.</p>
            <p>Syarat &amp; Ketentuan ini mengatur penggunaan platform BookQu oleh pemilik bisnis, staf, pelanggan, dan pengguna lainnya.</p>
            <p>Dengan menggunakan layanan BookQu, pengguna dianggap telah membaca dan menyetujui Syarat &amp; Ketentuan ini.</p>
        </x-slot:intro>

        <x-public.landing.legal-section :number="1" title="Tentang BookQu">
            <p>BookQu adalah platform SaaS yang membantu bisnis berbasis jasa mengelola booking, jadwal, pelanggan, pembayaran, dan aktivitas operasional melalui satu platform.</p>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="2" title="Akun Pengguna">
            <p>Pengguna bertanggung jawab untuk:</p>
            <ul>
                <li>Memberikan informasi yang benar dan akurat</li>
                <li>Menjaga keamanan akun dan kredensial login</li>
                <li>Tidak memberikan akses akun kepada pihak yang tidak berwenang</li>
                <li>Segera menghubungi BookQu apabila terjadi penggunaan akun yang tidak sah</li>
            </ul>
            <p>Pengguna bertanggung jawab atas aktivitas yang dilakukan melalui akunnya.</p>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="3" title="Penggunaan Layanan">
            <p>Pengguna setuju untuk menggunakan BookQu secara sah dan tidak menggunakan platform untuk:</p>
            <ul>
                <li>Melakukan aktivitas ilegal</li>
                <li>Menipu atau merugikan pihak lain</li>
                <li>Mengganggu keamanan atau operasional platform</li>
                <li>Mengakses data pengguna lain tanpa izin</li>
                <li>Mengunggah konten yang melanggar hukum atau hak pihak lain</li>
            </ul>
            <p>BookQu berhak membatasi atau menghentikan akses terhadap akun yang terbukti melakukan pelanggaran.</p>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="4" title="Booking dan Transaksi">
            <p>Pemilik bisnis bertanggung jawab atas:</p>
            <ul>
                <li>Informasi layanan yang ditampilkan</li>
                <li>Harga layanan</li>
                <li>Ketersediaan jadwal</li>
                <li>Kebijakan pembatalan</li>
                <li>Pelaksanaan layanan kepada pelanggan</li>
            </ul>
            <p>BookQu menyediakan teknologi untuk membantu proses booking, tetapi tidak menjadi pihak yang menyediakan layanan utama antara bisnis dan pelanggan.</p>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="5" title="Pembayaran">
            <p>Pembayaran yang dilakukan melalui BookQu dapat diproses oleh penyedia pembayaran pihak ketiga.</p>
            <p>Biaya transaksi, refund, settlement, dan ketentuan pembayaran mengikuti ketentuan penyedia pembayaran yang digunakan serta paket atau layanan BookQu yang berlaku.</p>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="6" title="Paket dan Biaya Layanan">
            <p>BookQu dapat menyediakan beberapa paket layanan berbayar.</p>
            <p>Harga, fitur, batas penggunaan, dan ketentuan masing-masing paket dapat berubah dari waktu ke waktu.</p>
            <p>Setiap perubahan harga atau fitur akan diinformasikan melalui kanal resmi BookQu.</p>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="7" title="Konten dan Data Pengguna">
            <p>Pengguna tetap bertanggung jawab atas data, informasi, gambar, deskripsi layanan, dan konten lain yang dimasukkan ke dalam platform.</p>
            <p>Pengguna memberikan BookQu izin yang diperlukan untuk menyimpan dan memproses data tersebut sejauh diperlukan untuk menyediakan layanan.</p>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="8" title="Hak Kekayaan Intelektual">
            <p>Seluruh elemen BookQu, termasuk nama, logo, desain, kode program, tampilan, fitur, dan materi yang dikembangkan oleh BookQu merupakan milik BookQu atau pihak yang memberikan lisensi kepada BookQu.</p>
            <p>Pengguna tidak diperbolehkan menyalin, memodifikasi, menjual kembali, atau menggunakan bagian dari platform BookQu tanpa izin tertulis.</p>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="9" title="Ketersediaan Layanan">
            <p>BookQu berupaya menjaga agar platform dapat digunakan dengan baik.</p>
            <p>Namun, BookQu tidak menjamin layanan akan selalu tersedia tanpa gangguan. Gangguan dapat terjadi karena pemeliharaan, masalah infrastruktur, jaringan, penyedia pihak ketiga, atau keadaan lain di luar kendali BookQu.</p>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="10" title="Batasan Tanggung Jawab">
            <p>BookQu menyediakan platform sebagai sarana teknologi untuk membantu pengelolaan booking dan operasional bisnis.</p>
            <p>BookQu tidak bertanggung jawab atas:</p>
            <ul>
                <li>Perselisihan antara pemilik bisnis dan pelanggan</li>
                <li>Kualitas layanan yang diberikan oleh bisnis</li>
                <li>Kesalahan informasi yang dimasukkan oleh pengguna</li>
                <li>Kerugian akibat penggunaan platform yang tidak sesuai</li>
                <li>Gangguan yang disebabkan oleh layanan pihak ketiga di luar kendali BookQu</li>
            </ul>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="11" title="Penghentian Akun">
            <p>BookQu dapat menangguhkan atau menghentikan akun apabila pengguna:</p>
            <ul>
                <li>Melanggar Syarat &amp; Ketentuan</li>
                <li>Menggunakan platform untuk aktivitas ilegal</li>
                <li>Menyalahgunakan layanan</li>
                <li>Melakukan tindakan yang dapat mengganggu keamanan atau pengguna lain</li>
            </ul>
            <p>Pengguna juga dapat mengajukan penghentian akun melalui kontak resmi BookQu.</p>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="12" title="Perubahan Syarat & Ketentuan">
            <p>BookQu dapat memperbarui Syarat &amp; Ketentuan ini apabila terdapat perubahan layanan, fitur, harga, atau ketentuan hukum yang berlaku.</p>
            <p>Versi terbaru akan tersedia pada halaman ini.</p>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="13" title="Kontak">
            <p>Untuk pertanyaan mengenai layanan, akun, pembayaran, atau Syarat &amp; Ketentuan BookQu:</p>
            <x-public.landing.legal-contact />
        </x-public.landing.legal-section>
    </x-public.landing.legal>
</x-public.landing.layout>
