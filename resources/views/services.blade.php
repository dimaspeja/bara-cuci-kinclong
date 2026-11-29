@extends('layouts.app')

@section('title', 'Layanan · Bara Cuci Kinclong')

@section('content')
    <h1 class="text-2xl font-bold">Daftar layanan</h1>
    <p class="text-sm text-slate-500">Harga bersifat informasi. Pembayaran dilakukan langsung di lokasi.</p>

    <div class="mt-4 flex flex-wrap gap-2">
        @php $tabs = ['' => 'Semua'] + $categories; @endphp
        @foreach ($tabs as $key => $label)
            <a href="{{ route('services', array_filter(['q' => $keyword, 'kategori' => $key])) }}"
               class="rounded-full border px-4 py-1 text-sm {{ $category === (string) $key ? 'border-sky-600 bg-sky-600 text-white' : 'border-slate-200 text-slate-600 hover:bg-slate-50' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-2">
        @forelse ($services as $service)
            <div class="flex flex-col rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex items-start justify-between gap-2">
                    <h2 class="text-lg font-semibold">{{ $service->name }}</h2>
                    @if ($service->badge)
                        <span class="shrink-0 rounded-full bg-sky-100 px-2 py-0.5 text-xs font-semibold text-sky-700">{{ $service->badge }}</span>
                    @endif
                </div>
                <p class="text-xs text-slate-400">{{ $service->categoryLabel() }} · {{ $service->vehicleTypeLabel() }}</p>
                <p class="mt-1 flex-1 text-sm text-slate-500">{{ $service->summary() }}</p>
                @if ($service->includesList())
                    <ul class="mt-3 space-y-1 text-sm text-slate-600">
                        @foreach ($service->includesList() as $item)
                            <li>✓ {{ $item }}</li>
                        @endforeach
                    </ul>
                @endif
                <div class="mt-4 flex items-end justify-between">
                    <div>
                        <p class="text-xl font-bold text-sky-600">{{ $service->priceLabel() }}</p>
                        <p class="text-xs text-slate-400">± {{ $service->duration_minutes }} menit</p>
                    </div>
                    @auth
                        @if (! auth()->user()->role?->isBackOffice() || auth()->user()->isAdmin())
                            <a href="{{ route('bookings.create', ['service' => $service->id]) }}"
                               class="rounded-md bg-sky-600 px-4 py-1.5 text-sm text-white hover:bg-sky-700">Booking</a>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="rounded-md border border-sky-600 px-4 py-1.5 text-sm text-sky-600 hover:bg-sky-50">Masuk untuk booking</a>
                    @endauth
                </div>
            </div>
        @empty
            <p class="text-slate-500">Belum ada layanan.</p>
        @endforelse
    </div>
@endsection
