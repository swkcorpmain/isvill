@php
    $foundationName = \App\Models\CooperativeSetting::foundationName();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Donatur / Wali Santri - {{ $foundationName }}</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-isvill.jpg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-md bg-white rounded-2xl shadow-lg p-6 sm:p-8 border border-slate-200">
        <div class="flex items-center gap-3 mb-4">
            <img src="{{ asset('images/logo-isvill.jpg') }}" alt="Logo {{ $foundationName }}" class="w-12 h-12 rounded-xl border border-slate-200 bg-white p-0.5 object-contain shrink-0">
            <div>
                <span class="inline-block px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[11px] font-semibold">Portal Donatur & Wali</span>
                <p class="text-xs font-semibold text-slate-600 mt-0.5">{{ $foundationName }}</p>
            </div>
        </div>
        <h1 class="text-xl font-bold text-slate-900">Buat Akun Baru</h1>
        <p class="text-sm text-slate-500 mt-1">Untuk kirim titipan santri atau donasi umum via QRIS/VA.</p>

        @if($errors->any())
            <div class="mt-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm">
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form action="{{ route('register.submit') }}" method="POST" class="mt-5 space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap</label>
                <input type="text" name="name" value="{{ old('name') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                <input type="email" name="email" value="{{ old('email') }}" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">No. WhatsApp / HP</label>
                <input type="text" name="phone" value="{{ old('phone') }}" placeholder="0812xxxxxxxx" class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Kata Sandi</label>
                <input type="password" name="password" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>
            <div>
                <label class="block text-sm font-medium text-slate-700 mb-1">Konfirmasi Kata Sandi</label>
                <input type="password" name="password_confirmation" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
            </div>
            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-sm transition cursor-pointer">
                Daftar Sekarang
            </button>
        </form>

        <p class="mt-5 text-center text-sm text-slate-600">
            Sudah punya akun?
            <a href="{{ route('login') }}" class="text-emerald-700 font-semibold hover:underline">Masuk</a>
        </p>
    </div>
</body>
</html>
