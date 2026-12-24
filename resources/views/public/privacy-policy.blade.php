<x-public.landing.layout title="Kebijakan Privasi - BookQu">
    <x-public.landing.legal title="Kebijakan Privasi" updated="24 September 2026" picture="perisai" :sections="[
        'Informasi yang Kami Kumpulkan',
        'Penggunaan Informasi',
        'Informasi Pembayaran',
        'Berbagi Informasi',
        'Keamanan Data',
        'Hak Pengguna',
        'Perubahan Kebijakan Privasi',
        'Kontak',
    ]">
        <x-slot:intro>
            <p>BookQu menghargai privasi pengguna dan berkomitmen untuk melindungi informasi yang diberikan saat menggunakan layanan BookQu.</p>
            <p>Kebijakan Privasi ini menjelaskan bagaimana BookQu mengumpulkan, menggunakan, menyimpan, dan melindungi informasi pengguna saat mengakses platform dan layanan kami.</p>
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
            </ul>
            <p>BookQu hanya mengumpulkan informasi yang relevan dengan penyediaan dan pengembangan layanan.</p>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="2" title="Penggunaan Informasi">
            <p>Informasi yang dikumpulkan dapat digunakan untuk:</p>
            <ul>
                <li>Memproses dan mengelola booking</li>
                <li>Mengirimkan konfirmasi atau pengingat booking</li>
                <li>Membantu pemilik bisnis mengelola pelanggan dan jadwal</li>
                <li>Memproses pembayaran melalui penyedia pembayaran yang tersedia</li>
                <li>Meningkatkan fitur dan kualitas layanan BookQu</li>
                <li>Menjaga keamanan platform</li>
                <li>Menghubungi pengguna terkait layanan atau transaksi</li>
                <li>Memenuhi kewajiban hukum yang berlaku</li>
            </ul>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="3" title="Informasi Pembayaran">
            <p>BookQu dapat menggunakan pihak ketiga sebagai penyedia layanan pembayaran.</p>
            <h3>Keamanan Data Pembayaran</h3>
            <p>BookQu tidak menyimpan informasi kartu pembayaran secara langsung apabila informasi tersebut diproses oleh penyedia pembayaran pihak ketiga. Pemrosesan data pembayaran mengikuti kebijakan dan ketentuan penyedia pembayaran yang digunakan.</p>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="4" title="Berbagi Informasi">
            <p>BookQu tidak menjual informasi pribadi pengguna kepada pihak lain.</p>
            <p>Informasi dapat dibagikan kepada pihak ketiga apabila diperlukan untuk:</p>
            <ul>
                <li>Menyediakan layanan BookQu</li>
                <li>Memproses pembayaran</li>
                <li>Menyediakan infrastruktur teknologi</li>
                <li>Memenuhi kewajiban hukum atau permintaan pihak berwenang</li>
                <li>Melindungi keamanan pengguna dan platform</li>
            </ul>
            <p>Pihak ketiga tersebut hanya memperoleh informasi yang diperlukan untuk menjalankan fungsi terkait.</p>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="5" title="Keamanan Data">
            <p>BookQu berupaya menerapkan langkah-langkah teknis dan organisasi yang wajar untuk melindungi informasi pengguna dari akses, perubahan, penggunaan, atau pengungkapan yang tidak sah.</p>
            <p>Namun, tidak ada sistem elektronik yang dapat dijamin sepenuhnya bebas dari risiko keamanan.</p>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="6" title="Hak Pengguna">
            <p>Pengguna dapat meminta informasi mengenai data pribadi yang dimiliki BookQu dan, sepanjang diperbolehkan oleh hukum yang berlaku, dapat meminta koreksi atau penghapusan data tersebut.</p>
            <p>Permintaan dapat disampaikan melalui kontak resmi BookQu.</p>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="7" title="Perubahan Kebijakan Privasi">
            <p>BookQu dapat memperbarui Kebijakan Privasi ini dari waktu ke waktu. Perubahan akan ditampilkan pada halaman ini beserta tanggal pembaruannya.</p>
        </x-public.landing.legal-section>

        <x-public.landing.legal-section :number="8" title="Kontak">
            <p>Jika memiliki pertanyaan mengenai Kebijakan Privasi atau penggunaan data pribadi, silakan menghubungi BookQu melalui:</p>
            <x-public.landing.legal-contact />
        </x-public.landing.legal-section>
    </x-public.landing.legal>
</x-public.landing.layout>
