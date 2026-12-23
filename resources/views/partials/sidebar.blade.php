<aside class="sidebar">

    <div class="brand">
        <h2>YUNUS</h2>
        <span>FOTOCOPY</span>
    </div>

    <div class="menu-label">MENU UTAMA</div>

    <nav class="sidebar-menu">

        <a href="{{ route('dashboard') }}"
           class="{{ request()->routeIs('*.dashboard', 'dashboard') ? 'active' : '' }}">
            Dashboard
        </a>

        @if(auth()->user()->hak_akses === 'owner')

            <div class="menu-label">MANAJEMEN</div>

            <a href="{{ route('products.index') }}"
               class="{{ request()->routeIs('products.*') ? 'active' : '' }}">
                Produk
            </a>
            <a href="{{ route('suppliers.index') }}"
               class="{{ request()->routeIs('suppliers.*') ? 'active' : '' }}">
                Supplier
            </a>
            <a href="{{ route('purchases.index') }}"
               class="{{ request()->routeIs('purchases.*') ? 'active' : '' }}">
                Pembelian
            </a>
            <span class="menu-disabled">Persediaan</span>
            <span class="menu-disabled">Penjualan</span>
            <span class="menu-disabled">Keuangan</span>
            <span class="menu-disabled">Laporan</span>

        @else

            <div class="menu-label">OPERASIONAL</div>

            <span class="menu-disabled">Penjualan</span>
            <span class="menu-disabled">Persediaan</span>

        @endif

    </nav>

    <div class="sidebar-bottom">
        Sistem Informasi Manajemen Operasional
    </div>

</aside>
