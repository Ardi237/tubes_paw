<aside class="sidebar" aria-label="Menu aplikasi">
    <div class="sidebar-top">
        <div class="brand">
            <h2>YUNUS</h2>
            <span>FOTOCOPY</span>
        </div>
        <button class="menu-toggle" type="button" aria-controls="primary-navigation" aria-expanded="false">
            Menu
            <span class="menu-toggle-mark" aria-hidden="true">☰</span>
        </button>
    </div>

    <nav id="primary-navigation" class="sidebar-menu" aria-label="Navigasi utama">
        <div class="menu-group">
            <p class="menu-label">Ringkasan</p>
            <a href="{{ route('dashboard') }}"
               class="{{ request()->routeIs('owner.dashboard', 'karyawan.dashboard', 'dashboard') ? 'active' : '' }}"
               @if(request()->routeIs('owner.dashboard', 'karyawan.dashboard', 'dashboard')) aria-current="page" @endif>
                Dashboard
            </a>
        </div>

        <div class="menu-group">
            <p class="menu-label">Operasional</p>
            <a href="{{ route('sales.index') }}"
               class="{{ request()->routeIs('sales.*') ? 'active' : '' }}"
               @if(request()->routeIs('sales.*')) aria-current="page" @endif>
                Penjualan
            </a>
            @if(auth()->user()->hak_akses === 'owner')
                <a href="{{ route('purchases.index') }}"
                   class="{{ request()->routeIs('purchases.*') && !request()->routeIs('purchases.report', 'purchases.report-export') ? 'active' : '' }}"
                   @if(request()->routeIs('purchases.*') && !request()->routeIs('purchases.report', 'purchases.report-export')) aria-current="page" @endif>
                    Pembelian
                </a>
            @endif
            <a href="{{ route('inventory.dashboard') }}"
               class="{{ request()->routeIs('inventory.dashboard', 'inventory.stock-card', 'inventory.stock-export', 'inventory.low-stock') ? 'active' : '' }}"
               @if(request()->routeIs('inventory.dashboard', 'inventory.stock-card', 'inventory.stock-export', 'inventory.low-stock')) aria-current="page" @endif>
                Persediaan
            </a>
        </div>

        @if(auth()->user()->hak_akses === 'owner')
            <div class="menu-group">
                <p class="menu-label">Data Master</p>
                <a href="{{ route('products.index') }}"
                   class="{{ request()->routeIs('products.*') ? 'active' : '' }}"
                   @if(request()->routeIs('products.*')) aria-current="page" @endif>
                    Produk
                </a>
                <a href="{{ route('suppliers.index') }}"
                   class="{{ request()->routeIs('suppliers.*') ? 'active' : '' }}"
                   @if(request()->routeIs('suppliers.*')) aria-current="page" @endif>
                    Supplier
                </a>
            </div>
        @endif

        <div class="menu-group">
            <p class="menu-label">Keuangan &amp; Laporan</p>
            @if(auth()->user()->hak_akses === 'owner')
                <a href="{{ route('finance.index') }}"
                   class="{{ request()->routeIs('finance.*') ? 'active' : '' }}"
                   @if(request()->routeIs('finance.*')) aria-current="page" @endif>
                    Keuangan
                </a>
            @endif
            <a href="{{ route('inventory.sales-report') }}"
               class="{{ request()->routeIs('inventory.sales-report', 'inventory.sales-export', 'inventory.product-sales-report') ? 'active' : '' }}"
               @if(request()->routeIs('inventory.sales-report', 'inventory.sales-export', 'inventory.product-sales-report')) aria-current="page" @endif>
                Laporan Penjualan
            </a>
            @if(auth()->user()->hak_akses === 'owner')
                <a href="{{ route('purchases.report') }}"
                   class="{{ request()->routeIs('purchases.report', 'purchases.report-export') ? 'active' : '' }}"
                   @if(request()->routeIs('purchases.report', 'purchases.report-export')) aria-current="page" @endif>
                    Laporan Pembelian
                </a>
            @endif
        </div>
    </nav>

    <div class="sidebar-bottom">Sistem Operasional Yunus Fotocopy</div>
</aside>
