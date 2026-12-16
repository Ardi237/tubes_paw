<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Dashboard') | Yunus Fotocopy</title>

    <link rel="stylesheet"
          href="{{ asset('css/app.css') }}">

    @stack('styles')
</head>
<body>

    <div class="app-layout">

        @include('partials.sidebar')

        <div class="main-content">

            @include('partials.navbar')

            <main class="content">

                @include('partials.alert')

                @yield('content')

            </main>

            <footer class="footer">
                &copy; {{ date('Y') }} Yunus Fotocopy
            </footer>

        </div>

    </div>

    @stack('scripts')

</body>
</html>
