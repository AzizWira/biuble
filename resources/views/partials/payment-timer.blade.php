@php
    $remaining = max(0, $deadline->timestamp - now()->timestamp);
    $days = intdiv($remaining, 86400);
    $clockParts = [sprintf('%02d', intdiv($remaining % 86400, 3600)), sprintf('%02d', intdiv($remaining % 3600, 60)), sprintf('%02d', $remaining % 60)];
@endphp
<div class="payment-deadline"><div><strong>Selesaikan pembayaran sebelum</strong><p>{{ \App\Support\StoreLabels::date($deadline) }} WIB</p></div>
<span class="flip-timer payment-timer" data-countdown="{{ $deadline->toIso8601String() }}" data-payment-countdown aria-label="Sisa waktu pembayaran">
<small>Sisa waktu <span data-countdown-days @if(!$days) hidden @endif>· {{ $days }} hari</span></small>
<span class="flip-clock" data-countdown-clock aria-hidden="true">
@foreach($clockParts as $part)
@if(!$loop->first)<span class="flip-colon">:</span>@endif
<span class="flip-unit"><span class="flip-pair">@foreach(str_split($part) as $digit)<span class="flip-digit" data-digit="{{ $digit }}">@foreach(['top','bottom','front','back'] as $half)<span class="flip-half flip-{{ $half }}"><span>{{ $digit }}</span></span>@endforeach</span>@endforeach</span><small>{{ ['jam','mnt','dtk'][$loop->index] }}</small></span>
@endforeach
</span></span></div>
