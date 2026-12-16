<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>403 - Akses Ditolak</title>

    <link rel="stylesheet"
          href="{{ asset('css/app.css') }}">
</head>

<body class="login-body">

    <div class="login-card">

        <h1 style="font-size: 64px;">403</h1>

        <h2>Akses Ditolak</h2>

        <p class="login-subtitle">
            Anda tidak memiliki izin untuk mengakses halaman ini.
        </p>

        <a href="{{ route('dashboard') }}"
           class="btn btn-primary btn-block">
            Kembali ke Dashboard
        </a>

    </div>

</body>
</html>
