@php
    $iconCar = '<svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 31v-4.5c0-1.4.9-2.6 2.2-3L11 22.2l3.4-6.1c.5-.9 1.4-1.4 2.4-1.4h14.4c1 0 1.9.5 2.4 1.4l3.4 6.1 3.8 1.3c1.3.4 2.2 1.6 2.2 3V31a1.5 1.5 0 0 1-1.5 1.5H39"/><path d="M9 32.5H6.5A1.5 1.5 0 0 1 5 31"/><path d="M19 32.5h10"/><circle cx="14" cy="32.5" r="4.2"/><circle cx="34" cy="32.5" r="4.2"/><path d="M11 22.2h26"/><path d="M24 14.7v7.5"/></svg>';
    $iconMotor = '<svg viewBox="0 0 48 48" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="10" cy="34" r="5.5"/><circle cx="38" cy="34" r="5.5"/><path d="M4.5 25.5h11l3-4.5h9"/><path d="M15.5 25.5v6.5h13l3.5-6"/><path d="M10 34l5.5-8.5"/><path d="M27.5 21l5 5.5"/><path d="M32 17.5l6 16.5"/><path d="M29 16.5h6"/></svg>';
@endphp

<x-filament-widgets::widget>
    <x-filament::section
        heading="Booking aktif"
        description="Klik kartu untuk melihat alur booking. Hijau = sudah dilewati, abu-abu = belum, merah = dibatalkan."
    >
        <style>
            .bk-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(170px, 1fr)); gap: 14px; }
            .bk-tile { display: flex; flex-direction: column; align-items: center; gap: 10px; padding: 18px 12px; border-radius: 14px; border: 1px solid rgba(128,128,128,.35); background: rgba(128,128,128,.06); cursor: pointer; text-align: center; color: inherit; font: inherit; transition: border-color .15s, background .15s; }
            .bk-tile:hover { border-color: rgb(var(--success-600)); background: rgba(22,163,74,.08); }
            .bk-tile.is-cancelled { border-color: rgb(var(--danger-600)); }
            .bk-tile.is-cancelled:hover { background: rgba(220,38,38,.08); }
            .bk-icon { display: flex; align-items: center; justify-content: center; width: 72px; height: 72px; border-radius: 999px; background: rgba(22,163,74,.14); color: rgb(var(--success-600)); }
            .bk-tile.is-cancelled .bk-icon { background: rgba(220,38,38,.14); color: rgb(var(--danger-600)); }
            .bk-icon svg { width: 44px; height: 44px; }
            .bk-name { font-size: .9rem; font-weight: 600; line-height: 1.3; }

            .bk-overlay { position: fixed; inset: 0; z-index: 60; display: flex; align-items: center; justify-content: center; padding: 16px; background: rgba(0,0,0,.55); }
            .bk-panel { width: 100%; max-width: 440px; max-height: calc(100vh - 32px); overflow-y: auto; border-radius: 20px; background: #fff; color: #111827; box-shadow: 0 20px 60px rgba(0,0,0,.4); }
            .dark .bk-panel { background: #18181b; color: #fafafa; }
            .bk-head { display: flex; align-items: center; justify-content: space-between; padding: 14px 20px; border-bottom: 1px solid rgba(128,128,128,.3); font-weight: 600; }
            .bk-close { border: 0; background: transparent; color: inherit; font-size: 1.1rem; cursor: pointer; padding: 4px 8px; }
            .bk-box { margin: 16px 20px 0; padding: 14px; border: 1px solid rgba(128,128,128,.3); border-radius: 12px; }
            .bk-vrow { display: flex; align-items: center; gap: 14px; padding-bottom: 12px; border-bottom: 1px solid rgba(128,128,128,.25); }
            .bk-vicon { display: flex; align-items: center; justify-content: center; flex-shrink: 0; width: 56px; height: 56px; border-radius: 999px; background: rgba(22,163,74,.14); color: rgb(var(--success-600)); }
            .bk-vicon.is-cancelled { background: rgba(220,38,38,.14); color: rgb(var(--danger-600)); }
            .bk-vicon svg { width: 36px; height: 36px; }
            .bk-chiprow { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; padding-top: 12px; font-size: .75rem; color: rgb(var(--gray-500)); }
            .bk-chip { padding: 2px 10px; border-radius: 999px; font-size: .75rem; font-weight: 600; }
            .bk-chip-pending { background: rgba(245,158,11,.18); color: rgb(var(--warning-600)); }
            .bk-chip-confirmed, .bk-chip-in_progress { background: rgba(14,165,233,.18); color: rgb(var(--info-600)); }
            .bk-chip-cancelled { background: rgba(220,38,38,.15); color: rgb(var(--danger-600)); }
            .bk-steps { padding: 20px 20px 4px; }
            .bk-step { display: flex; gap: 12px; }
            .bk-rail { display: flex; flex-direction: column; align-items: center; width: 28px; flex-shrink: 0; }
            .bk-dot { display: flex; align-items: center; justify-content: center; width: 28px; height: 28px; border-radius: 999px; font-size: .8rem; font-weight: 700; }
            .bk-dot svg { width: 16px; height: 16px; }
            .bk-line { flex: 1; width: 3px; min-height: 22px; }
            .bk-body { flex: 1; padding-bottom: 20px; }
            .bk-title { font-weight: 600; }
            .bk-desc { font-size: .8rem; color: rgb(var(--gray-500)); }
            .bk-badge { display: inline-block; margin-top: 6px; padding: 2px 10px; border-radius: 6px; font-size: .75rem; font-weight: 600; background: rgb(var(--success-600)); color: #fff; }
            .bk-time { font-size: .8rem; color: rgb(var(--gray-500)); white-space: nowrap; }
            .bk-time.is-now { font-weight: 700; color: inherit; }
            .bk-reason { margin: 0 20px 8px; padding: 10px 14px; border-radius: 10px; font-size: .85rem; background: rgba(220,38,38,.12); color: rgb(var(--danger-600)); }
            .bk-foot { display: flex; gap: 10px; padding: 16px 20px 20px; }
            .bk-btn { flex: 1; text-align: center; padding: 9px 12px; border-radius: 8px; font-size: .85rem; font-weight: 600; text-decoration: none; border: 1px solid rgba(128,128,128,.4); color: inherit; }
            .bk-btn.is-main { border-color: rgb(var(--primary-600)); color: rgb(var(--primary-600)); }
        </style>

        <div x-data="{ open: null }" x-on:keydown.escape.window="open = null" wire:poll.10s>
            @if ($cards->isEmpty())
                <p style="color: rgb(var(--gray-500));">Tidak ada booking aktif saat ini.</p>
            @else
                {{-- Kartu kecil: hanya logo dan keterangan kendaraan --}}
                <div class="bk-grid">
                    @foreach ($cards as $card)
                        <button type="button" class="bk-tile {{ $card['cancelled'] ? 'is-cancelled' : '' }}" x-on:click="open = {{ $card['id'] }}" aria-haspopup="dialog">
                            <span class="bk-icon">{!! $card['isMotor'] ? $iconMotor : $iconCar !!}</span>
                            <span class="bk-name">{{ $card['vehicleName'] }} <span style="white-space: nowrap;">({{ $card['plate'] }})</span></span>
                        </button>
                    @endforeach
                </div>

                @if ($total > $limit)
                    <p style="margin-top: 12px; font-size: .85rem; color: rgb(var(--gray-500));">
                        Menampilkan {{ $limit }} dari {{ $total }} booking aktif, urut dari jadwal paling awal.
                    </p>
                @endif

                {{-- Rincian: muncul setelah kartu diklik --}}
                @foreach ($cards as $card)
                    @php $booking = $card['booking']; @endphp
                    <div x-show="open === {{ $card['id'] }}" x-cloak class="bk-overlay" x-on:click.self="open = null">
                        <div class="bk-panel" role="dialog" aria-label="Lacak booking {{ $booking->code }}">
                            <div class="bk-head">
                                <span>Lacak Booking #{{ $booking->code }}</span>
                                <button type="button" class="bk-close" x-on:click="open = null" aria-label="Tutup">✕</button>
                            </div>

                            <div class="bk-box">
                                <div class="bk-vrow">
                                    <span class="bk-vicon {{ $card['cancelled'] ? 'is-cancelled' : '' }}">{!! $card['isMotor'] ? $iconMotor : $iconCar !!}</span>
                                    <div>
                                        <div style="font-weight: 600;">{{ $card['vehicleLabel'] }}</div>
                                        <div style="font-size: .85rem; color: rgb(var(--primary-600));">{{ $booking->service?->name }}</div>
                                        <div style="font-size: .75rem; color: rgb(var(--gray-500));">{{ $card['customer'] }}</div>
                                    </div>
                                </div>
                                <div class="bk-chiprow">
                                    <span class="bk-chip bk-chip-{{ $booking->status->value }}">{{ $booking->status->label() }}</span>
                                    @if ($card['info'])
                                        <span>{{ $card['info'] }}</span>
                                    @endif
                                </div>
                            </div>

                            <div class="bk-steps">
                                @foreach ($card['steps'] as $i => $step)
                                    @php
                                        $color = match ($step['state']) {
                                            'done' => 'rgb(var(--success-600))',
                                            'cancelled' => 'rgb(var(--danger-600))',
                                            default => 'rgb(var(--gray-300))',
                                        };
                                        $reached = $step['state'] !== 'todo';
                                        $next = $card['steps'][$i + 1]['state'] ?? 'todo';
                                        $lineColor = $next === 'todo' ? 'rgb(var(--gray-300))' : $color;
                                        $mark = $step['state'] === 'cancelled' && $i === $card['stopIndex'] ? '✕' : ($reached ? '✓' : $i + 1);
                                    @endphp
                                    <div class="bk-step">
                                        <div class="bk-rail">
                                            <span class="bk-dot" style="background: {{ $color }}; color: {{ $reached ? '#fff' : 'rgb(var(--gray-500))' }}; @if ($step['current']) box-shadow: 0 0 0 5px rgba(22,163,74,.25); @endif">
                                                @if ($step['current'])
                                                    <svg viewBox="0 0 24 24" fill="#fff" aria-hidden="true"><path d="M12 3c3.5 4.2 6 7.2 6 10.2A6 6 0 0 1 6 13.2C6 10.2 8.5 7.2 12 3Z"/></svg>
                                                @else
                                                    {{ $mark }}
                                                @endif
                                            </span>
                                            @if (! $loop->last)
                                                <span class="bk-line" style="background: {{ $lineColor }};"></span>
                                            @endif
                                        </div>
                                        <div class="bk-body">
                                            <div class="bk-title" style="color: {{ $reached ? $color : 'rgb(var(--gray-400))' }};">{{ $step['label'] }}</div>
                                            <div class="bk-desc">{{ $step['text'] }}</div>
                                            @if ($step['current'])
                                                <span class="bk-badge">Sedang dicuci</span>
                                            @endif
                                        </div>
                                        <div class="bk-time {{ $step['current'] ? 'is-now' : '' }}">{{ $step['timeLabel'] }}</div>
                                    </div>
                                @endforeach
                            </div>

                            @if ($card['cancelled'])
                                <div class="bk-reason"><b>Dibatalkan.</b> Alasan: {{ filled($card['reason']) ? $card['reason'] : 'tidak dicatat.' }}</div>
                            @endif

                            <div class="bk-box" style="margin-top: 0; font-size: .85rem;">
                                <b>{{ $booking->service?->name }}</b> · {{ $booking->duration_minutes }} mnt<br>
                                Harga: <b>{{ $card['price'] }}</b> <span style="color: rgb(var(--gray-500));">(estimasi, tanpa pembayaran online)</span>
                            </div>

                            <div class="bk-foot">
                                @if (filled($card['phone']))
                                    <a class="bk-btn" href="tel:{{ $card['phone'] }}">Hubungi Pelanggan</a>
                                @endif
                                <a class="bk-btn is-main" href="{{ $card['detailUrl'] }}">Lihat Rincian Booking</a>
                            </div>
                        </div>
                    </div>
                @endforeach
            @endif
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
