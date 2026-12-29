{{-- The number is never written back into the page after a refused form. --}}
<x-customer.field name="bank_nama" label="Nama bank" data-needed="Tulis nama bank." :value="old('bank_nama')" :error="$errors->first('bank_nama')" maxlength="100" required />
<x-customer.field name="nomor_rekening" label="Nomor rekening" :error="$errors->first('nomor_rekening')" inputmode="numeric" pattern="[0-9]{5,30}" maxlength="30" autocomplete="off" data-needed="Tulis nomor rekening, 5 sampai 30 angka." required />
<x-customer.field name="nama_pemilik_rekening" label="Nama pemilik rekening" data-needed="Tulis nama pemilik rekening." :value="old('nama_pemilik_rekening')" :error="$errors->first('nama_pemilik_rekening')" maxlength="100" required />
