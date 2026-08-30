@php($admin = auth()->user()->isAdmin())
<div class="sidebar-menu">
    <a class="sidebar-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><span class="menu-icon"><i class="bi bi-grid-1x2-fill"></i></span><span>Dashboard</span></a>
    <a class="sidebar-link {{ request()->routeIs('pos') ? 'active' : '' }}" href="{{ route('pos') }}"><span class="menu-icon"><i class="bi bi-upc-scan"></i></span><span>Kasir</span><span class="menu-badge">POS</span></a>
    <a class="sidebar-link {{ request()->routeIs('sales.*') ? 'active' : '' }}" href="{{ route('sales.index') }}"><span class="menu-icon"><i class="bi bi-receipt-cutoff"></i></span><span>Penjualan</span></a>
    @if ($admin)
        <div class="sidebar-section"><span>Produk & Transaksi</span></div>
        <a class="sidebar-link {{ request()->routeIs('products.*') ? 'active' : '' }}" href="{{ route('products.index') }}"><span class="menu-icon"><i class="bi bi-box-seam-fill"></i></span><span>Produk</span></a>
        <a class="sidebar-link {{ request()->is('master/categories*') ? 'active' : '' }}" href="{{ route('master.index', 'categories') }}"><span class="menu-icon"><i class="bi bi-tags-fill"></i></span><span>Kategori</span></a>
        <a class="sidebar-link {{ request()->routeIs('purchases.*') ? 'active' : '' }}" href="{{ route('purchases.index') }}"><span class="menu-icon"><i class="bi bi-bag-check-fill"></i></span><span>Pembelian</span></a>
        <a class="sidebar-link {{ request()->routeIs('stock.*') ? 'active' : '' }}" href="{{ route('stock.index') }}"><span class="menu-icon"><i class="bi bi-arrow-left-right"></i></span><span>Penyesuaian Stok</span></a>
        <div class="sidebar-section"><span>Hutang & Piutang</span></div>
        <a class="sidebar-link {{ request()->routeIs('receivables.*') ? 'active' : '' }}" href="{{ route('receivables.index') }}"><span class="menu-icon"><i class="bi bi-person-lines-fill"></i></span><span>Piutang Pelanggan</span></a>
        <a class="sidebar-link {{ request()->routeIs('payables.*') ? 'active' : '' }}" href="{{ route('payables.index') }}"><span class="menu-icon"><i class="bi bi-truck-front-fill"></i></span><span>Hutang Supplier</span></a>
        <div class="sidebar-section"><span>Master Data</span></div>
        <a class="sidebar-link {{ request()->is('master/customers*') ? 'active' : '' }}" href="{{ route('master.index', 'customers') }}"><span class="menu-icon"><i class="bi bi-people-fill"></i></span><span>Pelanggan</span></a>
        <a class="sidebar-link {{ request()->is('master/suppliers*') ? 'active' : '' }}" href="{{ route('master.index', 'suppliers') }}"><span class="menu-icon"><i class="bi bi-building-fill"></i></span><span>Supplier</span></a>
        <div class="sidebar-section"><span>Laporan</span></div>
        <a class="sidebar-link {{ request()->routeIs('reports.sales') ? 'active' : '' }}" href="{{ route('reports.sales') }}"><span class="menu-icon"><i class="bi bi-graph-up-arrow"></i></span><span>Laporan Penjualan</span></a>
        <a class="sidebar-link {{ request()->routeIs('reports.stock') ? 'active' : '' }}" href="{{ route('reports.stock') }}"><span class="menu-icon"><i class="bi bi-clipboard-data-fill"></i></span><span>Laporan Stok</span></a>
        <a class="sidebar-link {{ request()->is('reports/receivables') ? 'active' : '' }}" href="{{ route('reports.debts', 'receivables') }}"><span class="menu-icon"><i class="bi bi-wallet2"></i></span><span>Laporan Piutang</span></a>
        <a class="sidebar-link {{ request()->is('reports/payables') ? 'active' : '' }}" href="{{ route('reports.debts', 'payables') }}"><span class="menu-icon"><i class="bi bi-cash-coin"></i></span><span>Laporan Hutang</span></a>
    @else
        <div class="sidebar-section"><span>Master Data</span></div>
        <a class="sidebar-link {{ request()->is('master/customers*') ? 'active' : '' }}" href="{{ route('customers.index') }}"><span class="menu-icon"><i class="bi bi-people-fill"></i></span><span>Pelanggan</span></a>
    @endif
</div>
