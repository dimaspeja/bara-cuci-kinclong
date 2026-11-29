@extends('layouts.app')

@section('title', 'Masuk · Bara Cuci Kinclong')

@section('content')
    {{-- Warna utama: navy #0b2d4b dan cyan #22b5d1. Ganti di sini jika ingin mengubah tema. --}}
    <div class="mx-auto max-w-md rounded-2xl bg-[#0b2d4b] p-5 sm:p-6">
        <div class="rounded-xl bg-white px-6 pb-6 pt-8 sm:px-8">

            {{-- 1. Logo dan judul --}}
            <div class="flex flex-col items-center">
                <a href="{{ route('landing') }}"><x-logo variant="login" /></a>
                <h1 class="mt-3 font-serif text-3xl font-bold text-[#0b2d4b]">Masuk ke Akun</h1>
            </div>

            <form method="POST" action="{{ route('login.attempt') }}" class="mt-6 space-y-4">
                @csrf

                {{-- 2. Kolom email --}}
                <div>
                    <label for="email" class="text-sm font-semibold text-[#0b2d4b]">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus
                           placeholder="nama@email.com"
                           class="mt-1 w-full rounded-md border border-slate-200 bg-slate-100 px-4 py-2.5 text-slate-700 placeholder-slate-400 focus:border-[#22b5d1] focus:outline-none focus:ring-2 focus:ring-[#22b5d1]/30">
                </div>

                {{-- 3. Kolom kata sandi --}}
                <div>
                    <label for="password" class="text-sm font-semibold text-[#0b2d4b]">Kata sandi</label>
                    <div class="relative">
                        <input id="password" name="password" type="password" required placeholder="••••••••"
                               class="mt-1 w-full rounded-md border border-slate-200 bg-slate-100 py-2.5 pl-4 pr-12 text-slate-700 placeholder-slate-400 focus:border-[#22b5d1] focus:outline-none focus:ring-2 focus:ring-[#22b5d1]/30">
                        <button type="button" onclick="var i=document.getElementById('password');var h=i.type==='password';i.type=h?'text':'password';this.setAttribute('aria-label',h?'Sembunyikan kata sandi':'Tampilkan kata sandi');this.querySelector('.eye-on').classList.toggle('hidden',h);this.querySelector('.eye-off').classList.toggle('hidden',!h)"
                                aria-label="Tampilkan kata sandi" class="absolute inset-y-0 right-0 flex items-center px-3 text-slate-500 hover:text-slate-700">
                            <svg class="eye-on h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.04 12.32a1 1 0 0 1 0-.64C3.42 8.2 7.36 5 12 5s8.58 3.2 9.96 6.68a1 1 0 0 1 0 .64C20.58 15.8 16.64 19 12 19s-8.58-3.2-9.96-6.68Z"/><circle cx="12" cy="12" r="3"/></svg>
                            <svg class="eye-off hidden h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.58 10.58a2 2 0 0 0 2.84 2.84M9.88 5.09A9.7 9.7 0 0 1 12 5c4.64 0 8.58 3.2 9.96 6.68a1 1 0 0 1 0 .64 10.5 10.5 0 0 1-2.93 4.04M6.6 6.6A10.5 10.5 0 0 0 2.04 11.68a1 1 0 0 0 0 .64C3.42 15.8 7.36 19 12 19c1.7 0 3.3-.4 4.7-1.1"/></svg>
                        </button>
                    </div>
                </div>

                {{-- 4. Ingat saya (tautan "Lupa kata sandi?" belum ada fiturnya) --}}
                <label class="flex items-center gap-2 text-sm text-slate-700">
                    <input type="checkbox" name="remember" value="1" class="h-5 w-5 rounded border-slate-400 text-[#22b5d1]">
                    Ingat saya
                </label>

                {{-- 5. Tombol Masuk --}}
                <button class="w-full rounded-md bg-[#22b5d1] py-3 text-lg font-bold text-white transition hover:bg-[#1da3be]">
                    Masuk
                </button>
            </form>

            {{-- 6. Tombol Masuk dengan Google (tampil jika GOOGLE_CLIENT_ID terisi) --}}
            @if (config('services.google.client_id'))
                <p class="my-4 text-center text-sm text-slate-400">— atau —</p>
                <a href="{{ route('google.redirect') }}"
                   class="flex w-full items-center justify-center gap-3 rounded-md border border-slate-300 py-3 font-semibold text-[#0b2d4b] hover:bg-slate-50">
                    <span class="text-xl font-bold text-[#4285F4]">G</span> Masuk dengan Google
                </a>
            @endif

            <p class="mt-5 text-center text-sm text-slate-500">
                Belum punya akun?
                <a href="{{ route('register') }}" class="font-semibold text-[#22b5d1] hover:underline">Daftar</a>
            </p>
        </div>
    </div>
@endsection
