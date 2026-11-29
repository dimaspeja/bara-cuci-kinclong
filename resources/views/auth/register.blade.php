@extends('layouts.app')

@section('title', 'Daftar · Bara Cuci Kinclong')

@section('content')
    <div class="mx-auto max-w-sm rounded-xl border border-slate-200 bg-white p-6">
        <a href="{{ route('landing') }}" class="mb-3 flex justify-center">
            <x-logo variant="login" />
        </a>
        <h1 class="text-xl font-bold">Buat Akun</h1>

        <form method="POST" action="{{ route('register.store') }}" class="mt-5 space-y-4">
            @csrf
            @foreach ([
                ['name', 'Nama lengkap', 'text', true],
                ['email', 'Email', 'email', true],
                ['phone', 'Nomor telepon / WhatsApp (opsional)', 'tel', false],
                ['password', 'Kata sandi (min. 8 karakter)', 'password', true],
                ['password_confirmation', 'Ulangi kata sandi', 'password', true],
            ] as [$field, $label, $type, $required])
                <div>
                    <label for="{{ $field }}" class="text-sm font-medium">{{ $label }}</label>
                    <div class="relative">
                        <input id="{{ $field }}" name="{{ $field }}" type="{{ $type }}"
                               @if ($type !== 'password') value="{{ old($field) }}" @endif
                               @if ($required) required @endif
                               class="mt-1 w-full rounded-md border border-slate-300 py-2 pl-3 {{ $type === 'password' ? 'pr-11' : 'pr-3' }} focus:border-sky-500 focus:outline-none">
                        @if ($type === 'password')
                        <button type="button" onclick="var i=document.getElementById('{{ $field }}');var h=i.type==='password';i.type=h?'text':'password';this.setAttribute('aria-label',h?'Sembunyikan kata sandi':'Tampilkan kata sandi');this.querySelector('.eye-on').classList.toggle('hidden',h);this.querySelector('.eye-off').classList.toggle('hidden',!h)"
                                aria-label="Tampilkan kata sandi" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-500 hover:text-slate-700">
                            <svg class="eye-on h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.04 12.32a1 1 0 0 1 0-.64C3.42 8.2 7.36 5 12 5s8.58 3.2 9.96 6.68a1 1 0 0 1 0 .64C20.58 15.8 16.64 19 12 19s-8.58-3.2-9.96-6.68Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="eye-off hidden h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.58 10.58a2 2 0 0 0 2.84 2.84M9.88 5.09A9.7 9.7 0 0 1 12 5c4.64 0 8.58 3.2 9.96 6.68a1 1 0 0 1 0 .64 10.5 10.5 0 0 1-2.93 4.04M6.6 6.6A10.5 10.5 0 0 0 2.04 11.68a1 1 0 0 0 0 .64C3.42 15.8 7.36 19 12 19c1.7 0 3.3-.4 4.7-1.1"/></svg>
                        </button>
                        @endif
                    </div>
                </div>
            @endforeach
            <button class="w-full rounded-md bg-sky-600 py-2 font-medium text-white hover:bg-sky-700">Daftar</button>
        </form>

        @if (config('services.google.client_id'))
            <div class="my-5 flex items-center gap-3 text-xs text-slate-400">
                <span class="h-px flex-1 bg-slate-200"></span> atau <span class="h-px flex-1 bg-slate-200"></span>
            </div>
            <a href="{{ route('google.redirect') }}"
               class="flex w-full items-center justify-center gap-2 rounded-md border border-slate-300 py-2 text-sm font-medium hover:bg-slate-50">
                <span class="font-bold text-sky-600">G</span> Daftar dengan Google
            </a>
        @endif

        <p class="mt-5 text-center text-sm text-slate-500">
            Sudah punya akun? <a href="{{ route('login') }}" class="text-sky-600 hover:underline">Masuk</a>
        </p>
    </div>
@endsection
