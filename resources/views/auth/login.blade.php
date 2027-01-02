<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Login | Yunus Fotocopy</title>

    <link rel="stylesheet"
          href="{{ asset('css/app.css') }}">
</head>

<body class="login-body">

    <div class="login-card">

        {{-- <div class="login-logo">YF</div> --}}

        <h1>Yunus Fotocopy</h1>

        <p class="login-subtitle">
            Sistem Informasi Manajemen Operasional
        </p>

        @include('partials.alert')

        <form action="{{ route('login.process') }}"
              method="POST">

            @csrf

            <div class="form-group">
                <label for="username">Username</label>

                <input type="text"
                       id="username"
                       name="username"
                       value="{{ old('username') }}"
                       placeholder="Masukkan username"
                       autocomplete="username"
                       required
                       autofocus>
            </div>

            <div class="form-group">
                <label for="password">Password</label>

                <input type="password"
                       id="password"
                       name="password"
                       placeholder="Masukkan password"
                       autocomplete="current-password"
                       required>
            </div>

            <label class="show-password">
                <input type="checkbox"
                       onchange="document.getElementById('password').type = this.checked ? 'text' : 'password'">

                Tampilkan password
            </label>

            <button type="submit"
                    class="btn btn-primary btn-block">
                Masuk
            </button>

        </form>

        <div class="login-footer">
            &copy; {{ date('Y') }} Yunus Fotocopy
        </div>

    </div>

</body>
</html>
