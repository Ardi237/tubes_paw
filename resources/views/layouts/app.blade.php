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

    <a class="skip-link" href="#main-content">Lewati navigasi</a>

    <div class="app-layout">

        @include('partials.sidebar')

        <div class="main-content">

            @include('partials.navbar')

            <main id="main-content" class="content" tabindex="-1">

                @include('partials.alert')

                @yield('content')

            </main>

            <footer class="footer">
                &copy; {{ date('Y') }} Yunus Fotocopy
            </footer>

        </div>

    </div>

    @include('partials.confirm-dialog')

    @stack('scripts')

    <script src="{{ asset('js/confirm-dialog.js') }}" defer></script>

    <script>
        const menuToggle = document.querySelector('.menu-toggle');
        const primaryNavigation = document.getElementById('primary-navigation');

        menuToggle?.addEventListener('click', () => {
            const isOpen = primaryNavigation.classList.toggle('is-open');
            menuToggle.setAttribute('aria-expanded', String(isOpen));
        });

        document.addEventListener('keydown', (event) => {
            if (event.key !== 'Escape' || !primaryNavigation?.classList.contains('is-open') || document.querySelector('dialog[open]')) return;

            primaryNavigation.classList.remove('is-open');
            menuToggle.setAttribute('aria-expanded', 'false');
            menuToggle.focus();
        });
    </script>

</body>
</html>
