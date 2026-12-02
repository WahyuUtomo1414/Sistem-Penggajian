@php
    $isAuthPage = request()->routeIs('filament.dashboard.auth.*');
    $companyName = (string) config('app.name', 'PT Bintang Mandiri Cendrawasih');
@endphp

@if ($isAuthPage)
    <div style="display: flex; flex-direction: column; align-items: center; gap: 0.5rem;">
        <img
            src="{{ asset('images/bmc-logo.png') }}"
            alt="{{ $companyName }}"
            style="height: 4rem; width: auto; object-fit: contain; display: block;"
        >
        <span style="font-size: 1.1rem; font-weight: 700; color: #18181b; text-align: center; line-height: 1.25;">
            {{ $companyName }}
        </span>
    </div>
@else
    <div class="bmc-brand-header" style="display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 0.2rem; width: 100%; padding: 0.25rem 0;">
        <img
            src="{{ asset('images/bmc-logo.png') }}"
            alt="{{ $companyName }}"
            style="height: 2.45rem; width: auto; object-fit: contain; display: block;"
        >
        <span style="font-size: 0.8rem; font-weight: 700; color: #18181b; text-align: center; line-height: 1.15; white-space: nowrap;">
            {{ $companyName }}
        </span>
    </div>
@endif
