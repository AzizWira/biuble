<section id="pengaturan" class="panel payment-settings"><h2>Metode pembayaran dan biaya admin</h2>
<p>Aktifkan metode yang sudah tersedia pada akun DOKU toko. Biaya admin dapat berbeda untuk setiap metode, serta antara pembelian dan isi saldo.</p>
<form class="stack" method="post" action="{{ route('staff.settings') }}">@csrf
<div class="notice">Berlaku untuk transaksi baru dan penggantian metode. Tagihan yang sudah dibuat tetap mengikuti rincian sebelumnya. Saldo toko dan top-up manual tetap tanpa biaya admin.</div>
<p>QRIS dapat dibayar dari aplikasi pendukung QRIS, termasuk GoPay. Mengaktifkan metode di sini tidak mengaktifkan layanan merchant di DOKU.</p>
@php($paymentSettings = \App\Services\PaymentSettings::all())
<label class="field">Cari metode<input type="search" placeholder="Cari bank, dompet digital, atau gerai…" data-channel-search></label>
<div class="payment-channel-grid">
@foreach(config('doku.channels') as $key=>$label)
@php($row = old('channels.'.$key, $paymentSettings[$key]))
<fieldset class="payment-channel-card" data-channel-name="{{ $label }}"><legend>{{ $label }}</legend>
<label class="channel-enable"><input type="checkbox" name="channels[{{ $key }}][enabled]" value="1" @checked($row['enabled'] ?? false)> Tampilkan di website</label>
@foreach(['checkout'=>'Biaya admin pembelian','topup'=>'Biaya admin isi saldo'] as $flow=>$text)
<div class="channel-fee-row"><label class="field">{{ $text }}<select name="channels[{{ $key }}][{{ $flow }}_type]">@foreach(['fixed'=>'Rupiah (Rp)','percent'=>'Persentase (%)'] as $type=>$title)<option value="{{ $type }}" @selected(($row[$flow.'_type'] ?? 'fixed')===$type)>{{ $title }}</option>@endforeach</select></label>
<label class="field">Nilai<input name="channels[{{ $key }}][{{ $flow }}_value]" type="number" min="0" max="100000" step="0.01" value="{{ $row[$flow.'_value'] ?? 0 }}" required></label></div>
@endforeach
<small>Isi 0 untuk gratis. Persentase mendukung desimal, misalnya 0,7%.</small>
</fieldset>
@endforeach
</div>
<h3>Penarikan dan transfer manual</h3>
<label class="field">Biaya sekali per penarikan yang mencakup refund pesanan<input name="withdraw_fee" type="number" min="0" max="100000" value="{{ old('withdraw_fee', \App\Services\Store::setting('withdraw_fee','1000')) }}" required></label>
<p>Saldo top-up dan dana pembatalan tetap bebas biaya penarikan.</p>
<label class="field">Rekening dan petunjuk top-up manual<textarea name="transfer_instructions" maxlength="2000" required>{{ old('transfer_instructions', \App\Services\Store::setting('transfer_instructions')) }}</textarea></label>
<button class="button">Simpan metode dan biaya admin</button>
</form></section>
@include('staff.whatsapp')
