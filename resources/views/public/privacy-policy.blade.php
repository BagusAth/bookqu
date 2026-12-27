<x-public.landing.layout title="Kebijakan Privasi - BookQu">
    <x-public.landing.legal title="Kebijakan Privasi" updated="28 Desember 2026" picture="perisai" :sections="[
        'Informasi yang Kami Kumpulkan',
        'Penggunaan Informasi',
        'Informasi Pembayaran',
        'Berbagi Informasi',
        'Keamanan Data',
        'Penyimpanan dan Penghapusan Data',
        'Hak Pengguna',
        'Perubahan Kebijakan Privasi',
        'Kontak',
    ]">
        <x-slot:intro>
            <p>BookQu menghargai privasi pengguna dan berkomitmen untuk melindungi informasi yang diberikan saat menggunakan layanan BookQu.</p>
            <p>Kebijakan Privasi ini menjelaskan bagaimana BookQu mengumpulkan, menggunakan, menyimpan, dan melindungi informasi pengguna saat mengakses platform dan layanan kami.</p>
            <p>Untuk data pelanggan yang memesan di sebuah bisnis, bisnis itulah yang menentukan penggunaannya. BookQu menyimpan dan memprosesnya agar booking, pembayaran, dan pemberitahuan dapat berjalan.</p>
        </x-slot:intro>

        <x-public.landing.legal-section :number="1" title="Informasi yang Kami Kumpulkan">
            <p>BookQu dapat mengumpulkan beberapa informasi yang diperlukan untuk menyediakan layanan, termasuk:</p>
            <ul>
                <li>Nama pengguna atau pelanggan</li>
                <li>Nomor telepon dan alamat email</li>
                <li>Informasi bisnis</li>
                <li>Informasi booking atau reservasi</li>
                <li>Data layanan yang dipilih</li>
                <li>Informasi pembayaran yang diperlukan untuk memproses transaksi</li>
                <li>Informasi akun dan aktivitas penggunaan platform</li>
                <li>Informasi teknis seperti perangkat, browser, dan alamat IP</li>
                <li>Nama dan alamat email akun Google, bila pengguna memilih masuk dengan Google</li>
                <li>Nama, nama usaha, jenis usaha, email, dan nomor WhatsApp dari pendaftar early access</li>
                <li>Rekening bank pemilik bisnis untuk pencairan saldo, dan rekening bank pelanggan yang mengajukan pengembalian dana</li>
            </ul>
            <p>Pelanggan dapat memesan tanpa membuat akun. Di halaman publik BookQu, kunjungan hanya dihitung sebagai jumlah per hari, tanpa data tentang pengunjungnya.</p>
            <p>BookQu hanya mengumpulkan informasi yang relevan dengan penyediaan dan pengembangan layanan.</p>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="2" title="Penggunaan Informasi">
            <p>Informasi yang dikumpulkan dapat digunakan untuk:</p>
            <ul>
                <li>Memproses dan mengelola booking</li>
                <li>Mengirimkan konfirmasi booking, link untuk mengelola booking, dan pengingat sehari sebelum jadwal lewat email</li>
                <li>Membantu pemilik bisnis mengelola pelanggan dan jadwal</li>
                <li>Memproses pembayaran, pengembalian dana, dan pencairan saldo pemilik bisnis</li>
                <li>Menghubungi pendaftar early access tentang early access</li>
                <li>Meningkatkan fitur dan kualitas layanan BookQu</li>
                <li>Menjaga keamanan platform</li>
                <li>Menghubungi pengguna terkait layanan atau transaksi</li>
                <li>Memenuhi kewajiban hukum yang berlaku</li>
            </ul>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="3" title="Informasi Pembayaran">
            <p>Pembayaran online diproses oleh penyedia pembayaran pihak ketiga, yaitu SingaPay atau Midtrans.</p>
            <h3>Keamanan Data Pembayaran</h3>
            <p>BookQu tidak menyimpan nomor kartu pembayaran. BookQu menyimpan jumlah, waktu, metode, dan status pembayaran. Pemrosesan data pembayaran mengikuti kebijakan dan ketentuan penyedia pembayaran yang digunakan.</p>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="4" title="Berbagi Informasi">
            <p>BookQu tidak menjual informasi pribadi pengguna kepada pihak lain.</p>
            <p>Informasi dapat dibagikan kepada pihak ketiga apabila diperlukan untuk:</p>
            <ul>
                <li>Menyediakan layanan BookQu</li>
                <li>Memproses pembayaran melalui SingaPay atau Midtrans</li>
                <li>Menyediakan infrastruktur teknologi, seperti server dan pengiriman email</li>
                <li>Masuk dengan akun Google, bila pengguna memilihnya</li>
                <li>Memenuhi kewajiban hukum atau permintaan pihak berwenang</li>
                <li>Melindungi keamanan pengguna dan platform</li>
            </ul>
            <p>Pihak ketiga tersebut hanya memperoleh informasi yang diperlukan untuk menjalankan fungsi terkait.</p>
            <h3>Integrasi yang Dipilih Pemilik Bisnis</h3>
            <p>Pemilik bisnis dapat menghubungkan layanan lain. Bila dihubungkan, data berikut ikut dikirim ke layanan tersebut:</p>
            <ul>
                <li>Google Calendar: jadwal booking dicatat di kalender pemilik bisnis</li>
                <li>Google Analytics dan Meta Pixel: kunjungan di halaman booking bisnis itu diukur, dan layanan tersebut dapat memakai cookie</li>
                <li>API dan webhook: data booking dikirim ke sistem yang ditentukan pemilik bisnis</li>
            </ul>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="5" title="Keamanan Data">
            <p>BookQu berupaya menerapkan langkah-langkah teknis dan organisasi yang wajar untuk melindungi informasi pengguna dari akses, perubahan, penggunaan, atau pengungkapan yang tidak sah. Kata sandi disimpan dalam bentuk yang tidak dapat dibaca kembali, dan kunci integrasi disimpan terenkripsi.</p>
            <p>Namun, tidak ada sistem elektronik yang dapat dijamin sepenuhnya bebas dari risiko keamanan.</p>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="6" title="Penyimpanan dan Penghapusan Data">
            <p>Data booking dan pembayaran disimpan selama bisnis memakai BookQu, karena diperlukan sebagai catatan transaksi. Beberapa data teknis yang sudah tidak diperlukan dihapus secara berkala.</p>
            <p>Cookie dipakai untuk menjaga pengguna tetap masuk dan mengingat isian booking yang sedang berjalan. Bila pelanggan memilih untuk diingat, nama, email, dan nomor teleponnya disimpan di perangkatnya sendiri.</p>
            <p>Pemilik bisnis dapat menghapus akunnya di menu Pengaturan setelah saldo, refund, dan booking yang masih berjalan selesai. Salinan cadangan yang masih memuat data itu terhapus mengikuti masa simpan cadangan.</p>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="7" title="Hak Pengguna">
            <p>Pengguna dapat meminta informasi mengenai data pribadi yang dimiliki BookQu dan, sepanjang diperbolehkan oleh hukum yang berlaku, dapat meminta koreksi atau penghapusan data tersebut.</p>
            <p>Permintaan dapat disampaikan melalui kontak resmi BookQu. Untuk data booking di sebuah bisnis, pelanggan juga dapat menghubungi bisnis tersebut.</p>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="8" title="Perubahan Kebijakan Privasi">
            <p>BookQu dapat memperbarui Kebijakan Privasi ini dari waktu ke waktu. Perubahan akan ditampilkan pada halaman ini beserta tanggal pembaruannya.</p>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="9" title="Kontak">
            <p>Jika memiliki pertanyaan mengenai Kebijakan Privasi atau penggunaan data pribadi, silakan menghubungi BookQu melalui:</p>
            <x-public.landing.legal-contact />
        </x-public.landing.legal-section>
    </x-public.landing.legal>
</x-public.landing.layout>
