@php
    $foundationName = \App\Models\CooperativeSetting::foundationName();
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - {{ $foundationName }}</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('images/logo-isvill.jpg') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4">
    <div class="w-full max-w-4xl grid grid-cols-1 md:grid-cols-2 bg-white rounded-2xl shadow-lg overflow-hidden border border-slate-200">
        <div class="bg-emerald-900 text-white p-6 sm:p-8 flex flex-col justify-between">
            <div>
                <div class="flex items-center gap-3.5 mb-5">
                    <img src="{{ asset('images/logo-isvill.jpg') }}" alt="Logo {{ $foundationName }}" class="w-14 h-14 rounded-2xl bg-white p-1 object-contain shrink-0 shadow-md">
                    <div>
                        <span class="inline-block px-2.5 py-0.5 rounded-full bg-emerald-800 text-emerald-200 text-[11px] font-semibold">Koperasi Pondok Pesantren</span>
                        <p class="mt-1 text-sm font-bold text-white leading-snug">{{ $foundationName }}</p>
                    </div>
                </div>
                <h1 class="text-2xl sm:text-3xl font-bold leading-tight">Sistem Donasi, Uang Saku & POS Koperasi Santri</h1>
                <p class="mt-3 text-sm text-emerald-100/90 leading-relaxed">
                    Kelola titipan wali santri via QRIS/VA, penyaluran berkala ke e-wallet (DANA, GoPay, ShopeePay), ACC pengurus, hingga belanja koperasi dengan barcode kartu santri.
                </p>
            </div>

            <div class="mt-6 pt-5 border-t border-emerald-800">
                <p class="text-xs font-semibold text-emerald-300 uppercase tracking-wider mb-2">Akun Demo Cepat (Password: password)</p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 text-xs">
                    @foreach([
                        ['email' => 'admin@pesantren.test', 'label' => 'Admin Keuangan'],
                        ['email' => 'pengurus@pesantren.test', 'label' => 'Pengurus Santri'],
                        ['email' => 'kasir@pesantren.test', 'label' => 'Kasir Koperasi'],
                        ['email' => 'wali@pesantren.test', 'label' => 'Wali / Donatur'],
                        ['email' => 'santri@pesantren.test', 'label' => 'Santri (Ahmad)'],
                        ['email' => 'website@pesantren.test', 'label' => 'Admin Website'],
                    ] as $demo)
                        <button type="button" onclick="fillDemo('{{ $demo['email'] }}')" class="text-left px-3 py-2 rounded-lg bg-emerald-800/70 hover:bg-emerald-700 transition cursor-pointer">
                            <div class="font-semibold text-white">{{ $demo['label'] }}</div>
                            <div class="text-emerald-200 truncate">{{ $demo['email'] }}</div>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="p-6 sm:p-8 flex flex-col justify-center">
            <h2 class="text-xl font-bold text-slate-900">Masuk ke Akun Anda</h2>
            <p class="text-sm text-slate-500 mt-1">Gunakan email dan kata sandi sesuai peran Anda.</p>

            @if($errors->any())
                <div class="mt-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 px-4 py-3 text-sm">
                    {{ $errors->first() }}
                </div>
            @endif

            <form action="{{ route('login.submit') }}" method="POST" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                    <input id="login-email" type="email" name="email" value="{{ old('email') }}" required autofocus class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Kata Sandi</label>
                    <input id="login-password" type="password" name="password" required class="w-full rounded-xl border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-emerald-500">
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-emerald-600">
                    <span>Ingat saya</span>
                </label>

                <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-emerald-700 hover:bg-emerald-800 text-white font-semibold text-sm transition cursor-pointer">
                    Masuk
                </button>
            </form>

            <p class="mt-6 text-center text-sm text-slate-600">
                Wali santri / donatur baru?
                <a href="{{ route('register') }}" class="text-emerald-700 font-semibold hover:underline">Daftar di sini</a>
            </p>
        </div>
    </div>

    <script>
        function fillDemo(email) {
            document.getElementById('login-email').value = email;
            document.getElementById('login-password').value = 'password';
        }
    </script>
</body>
</html>
