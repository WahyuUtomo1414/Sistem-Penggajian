@php
    $companyName = (string) config('app.name', 'PT Bintang Mandiri Cendrawasih');
@endphp

@if (auth()->guest())
    <img
        src="{{ asset('images/bmc-logo.png') }}"
        alt="{{ $companyName }}"
        style="height: 100%; width: auto; object-fit: contain; display: block;"
    >
@else
    <span class="bmc-brand-name">{{ $companyName }}</span>
@endif
