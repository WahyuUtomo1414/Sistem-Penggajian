@php
    $isAuthPage = request()->routeIs('filament.dashboard.auth.*');
    $companyName = (string) config('app.name', 'PT Bintang Mandiri Cendrawasih');
@endphp

@if ($isAuthPage)
    <div style="display: flex; flex-direction: column; align-items: center; gap: 0.5rem;">
        <img
            src="{{ asset('images/bmc-logo.png') }}"
            alt="{{ $companyName }}"
            style="height: 3.75rem; width: auto; object-fit: contain; display: block;"
        >
        <span style="font-size: 1.05rem; font-weight: 700; color: #18181b; text-align: center; line-height: 1.25;">
            {{ $companyName }}
        </span>
    </div>
@else
    <div style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 0.125rem; padding: 0.15rem 0;">
        <img
            src="{{ asset('images/bmc-logo.png') }}"
            alt="{{ $companyName }}"
            style="height: 1.85rem; width: auto; object-fit: contain; display: block;"
        >
        <span style="font-size: 0.65rem; font-weight: 700; color: #18181b; text-align: center; line-height: 1.1; white-space: nowrap;">
            {{ $companyName }}
        </span>
    </div>
@endif
