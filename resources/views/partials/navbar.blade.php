<header class="navbar">

    <span class="navbar-page">@yield('title', 'Dashboard')</span>

    <div class="navbar-user">

        <div>
            <strong>{{ auth()->user()->username }}</strong>

            <small>
                {{ auth()->user()->hak_akses === 'owner'
                    ? 'Owner'
                    : 'Karyawan' }}
            </small>
        </div>

        <form action="{{ route('logout') }}" method="POST">
            @csrf

            <button type="submit" class="btn btn-secondary btn-sm">
                Keluar
            </button>
        </form>

    </div>

</header>
