@php
    $isAuthPage = request()->routeIs('filament.dashboard.auth.*');
    $companyName = (string) config('app.name', 'PT Bintang Mandiri Cendrawasih');
@endphp

@if ($isAuthPage)
    <div style="display: flex; flex-direction: column; align-items: center; gap: 0.5rem;">
        <img
            src="{{ asset('images/bmc-logo.png') }}"
            alt="{{ $companyName }}"
            style="height: 3.75rem; width: auto; object-fit: contain;"
        >
        <span style="font-size: 1.05rem; font-weight: 700; color: #18181b; text-align: center; line-height: 1.25;">
            {{ $companyName }}
        </span>
    </div>
@else
    <div style="display: inline-flex; align-items: center; justify-content: center; background: #ffffff; padding: 0.25rem 0.65rem; border-radius: 0.5rem;">
        <img
            src="{{ asset('images/bmc-logo.png') }}"
            alt="{{ $companyName }}"
            style="height: 2rem; width: auto; object-fit: contain; display: block;"
        >
    </div>
@endif
