<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, shrink-to-fit=no">
    <meta name="theme-color" content="#0B5D4B">

    <title>Masuk | {{ settings()->company_name }}</title>

    <link rel="icon" href="{{ asset('images/favicon.png') }}">
    @vite('resources/sass/app.scss')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.5.0/font/bootstrap-icons.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/toko-utara.css') }}?v=1">
</head>

<body class="c-app">
<div class="tu-login">
    <div class="tu-login-brand">
        <div>
            <img src="{{ asset('images/logo.png') }}" alt="{{ settings()->company_name }}">
        </div>
        <div>
            <h1>Kelola toko dengan rapi, jujur, dan terpercaya.</h1>
            <p>Sistem informasi manajemen untuk mencatat penjualan, stok, pembelian, dan permohonan barang dalam satu tempat.</p>
            <ul class="tu-points">
                <li><i class="bi bi-cart-check"></i> Kasir cepat dengan stok yang selalu sinkron</li>
                <li><i class="bi bi-boxes"></i> Pantau stok menipis dan riwayat mutasi barang</li>
                <li><i class="bi bi-journal-check"></i> Pembelian dengan persetujuan dan jejak audit</li>
                <li><i class="bi bi-graph-up-arrow"></i> Laporan penjualan, stok, dan permohonan</li>
            </ul>
        </div>
        <small>&copy; {{ date('Y') }} {{ settings()->company_name }}</small>
    </div>

    <div class="tu-login-form">
        <div class="tu-login-card">
            @if(Session::has('account_deactivated'))
                <div class="alert alert-danger" role="alert">
                    {{ Session::get('account_deactivated') }}
                </div>
            @endif

            <form id="login" method="post" action="{{ url('/login') }}">
                @csrf
                <h2>Selamat datang</h2>
                <p class="tu-sub">Masuk untuk melanjutkan ke {{ settings()->company_name }}.</p>

                <div class="form-group">
                    <label for="email">Email</label>
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                        </div>
                        <input id="email" type="email" class="form-control @error('email') is-invalid @enderror"
                               name="email" value="{{ old('email') }}" placeholder="nama@email.com" autocomplete="username" autofocus>
                        @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <div class="form-group mb-4">
                    <label for="password">Kata sandi</label>
                    <div class="input-group">
                        <div class="input-group-prepend">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                        </div>
                        <input id="password" type="password"
                               class="form-control @error('password') is-invalid @enderror"
                               placeholder="Masukkan kata sandi" name="password" autocomplete="current-password">
                        @error('password')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <button id="submit" class="btn btn-primary d-flex align-items-center justify-content-center" type="submit">
                    Masuk
                    <div id="spinner" class="spinner-border spinner-border-sm text-light" role="status"
                         style="margin-left: 8px; display: none;">
                        <span class="sr-only">Memuat...</span>
                    </div>
                </button>

                <div class="text-center mt-3">
                    <a class="btn btn-link" href="{{ route('password.request') }}">Lupa kata sandi?</a>
                </div>
            </form>
        </div>
    </div>
</div>

@vite('resources/js/app.js')
<script>
    let login = document.getElementById('login');
    let submit = document.getElementById('submit');
    let email = document.getElementById('email');
    let password = document.getElementById('password');
    let spinner = document.getElementById('spinner');

    login.addEventListener('submit', (e) => {
        submit.disabled = true;
        email.readOnly = true;
        password.readOnly = true;

        spinner.style.display = 'block';

        login.submit();
    });

    setTimeout(() => {
        submit.disabled = false;
        email.readOnly = false;
        password.readOnly = false;

        spinner.style.display = 'none';
    }, 3000);
</script>
</body>
</html>
