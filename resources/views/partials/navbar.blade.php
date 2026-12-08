<header class="navbar">

    <div>
        <h3>@yield('title', 'Dashboard')</h3>
    </div>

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

            <button type="submit" class="btn btn-danger">
                Logout
            </button>
        </form>

    </div>

</header>
