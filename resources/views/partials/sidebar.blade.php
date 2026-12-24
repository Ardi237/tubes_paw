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
            <a href="{{ route('inventory.dashboard') }}"
               class="{{ request()->routeIs('inventory.dashboard', 'inventory.stock-card', 'inventory.low-stock') ? 'active' : '' }}">
                Persediaan
            </a>
            <a href="{{ route('sales.index') }}"
               class="{{ request()->routeIs('sales.*') ? 'active' : '' }}">
                Penjualan
            </a>
            <a href="{{ route('finance.index') }}"
               class="{{ request()->routeIs('finance.*') ? 'active' : '' }}">
                Keuangan
            </a>
            <a href="{{ route('inventory.sales-report') }}"
               class="{{ request()->routeIs('inventory.sales-report', 'inventory.sales-export', 'inventory.product-sales-report') ? 'active' : '' }}">
                Laporan
            </a>

        @else

            <div class="menu-label">OPERASIONAL</div>

            <a href="{{ route('sales.index') }}"
               class="{{ request()->routeIs('sales.*') ? 'active' : '' }}">
                Penjualan
            </a>
            <a href="{{ route('inventory.dashboard') }}"
               class="{{ request()->routeIs('inventory.*') ? 'active' : '' }}">
                Persediaan dan Laporan
            </a>

        @endif

    </nav>

    <div class="sidebar-bottom">
        Sistem Informasi Manajemen Operasional
    </div>

</aside>
