
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'Dashboard POS')</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    <script>
        if (localStorage.getItem('pos-theme') === 'dark') {
            document.documentElement.classList.add('dark-mode');
        }
    </script>

    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #f4f6fa;
            font-family: Arial, sans-serif;
            color: #263248;
        }

        .sidebar {
            width: 250px;
            height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            background: #172238;
            color: white;
            padding: 22px 15px;
            overflow-y: auto;
        }

        .brand {
            font-size: 23px;
            font-weight: bold;
            padding: 10px 12px 30px;
        }

        .menu-title {
            font-size: 11px;
            color: #91a0b8;
            margin: 20px 12px 10px;
            text-transform: uppercase;
        }

        .menu-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            margin-bottom: 5px;
            color: #cbd5e1;
            text-decoration: none;
            border-radius: 7px;
            font-size: 14px;
        }

        .menu-link:hover,
        .menu-link.active {
            background: #2563eb;
            color: white;
        }

        .main-content {
            margin-left: 250px;
            min-height: 100vh;
        }

        .topbar {
            height: 70px;
            background: white;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 30px;
            box-shadow: 0 2px 8px rgba(0,0,0,.04);
        }

        .content {
            padding: 30px;
        }

        .stat-card {
            background: white;
            border: none;
            border-radius: 10px;
            padding: 22px;
            height: 100%;
            box-shadow: 0 2px 12px rgba(0,0,0,.04);
        }

        .stat-icon {
            width: 45px;
            height: 45px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            font-size: 21px;
        }

        .table-card {
            background: white;
            padding: 22px;
            border-radius: 10px;
            box-shadow: 0 2px 12px rgba(0,0,0,.04);
        }

        .table th {
            font-size: 13px;
            color: #64748b;
            font-weight: 600;
        }

        .table td {
            font-size: 13px;
            vertical-align: middle;
        }

        .theme-button {
            border: 1px solid #dbe1ea;
            background: white;
            color: #263248;
            border-radius: 8px;
            padding: 8px 12px;
            cursor: pointer;
        }

        .theme-button:hover {
            background: #edf2f7;
        }

        /* TEMA GELAP */

        html.dark-mode body {
            background: #101827;
            color: #e2e8f0;
        }

        html.dark-mode .topbar,
        html.dark-mode .stat-card,
        html.dark-mode .table-card,
        html.dark-mode .card,
        html.dark-mode .modal-content,
        html.dark-mode .dropdown-menu {
            background: #1e293b !important;
            color: #e2e8f0 !important;
        }

        html.dark-mode .topbar {
            box-shadow: 0 2px 8px rgba(0,0,0,.2);
        }

        html.dark-mode .table {
            color: #e2e8f0;
            --bs-table-bg: #1e293b;
            --bs-table-color: #e2e8f0;
            --bs-table-border-color: #334155;
        }

        html.dark-mode .table th {
            color: #cbd5e1;
        }

        html.dark-mode .text-muted {
            color: #aab6c8 !important;
        }

        html.dark-mode .form-control,
        html.dark-mode .form-select {
            background-color: #263449;
            border-color: #475569;
            color: #e2e8f0;
        }

        html.dark-mode .form-control::placeholder {
            color: #94a3b8;
        }

        html.dark-mode .theme-button {
            background: #263449;
            border-color: #475569;
            color: white;
        }

        html.dark-mode .theme-button:hover {
            background: #334155;
        }

        html.dark-mode .btn-close {
            filter: invert(1);
        }

        @media (max-width: 768px) {
            .sidebar {
                width: 70px;
                padding: 20px 8px;
            }

            .brand {
                font-size: 12px;
                padding: 10px 2px 25px;
                text-align: center;
            }

            .menu-link {
                justify-content: center;
                font-size: 0;
                gap: 0;
            }

            .menu-link i {
                font-size: 19px;
            }

            .menu-title {
                display: none;
            }

            .main-content {
                margin-left: 70px;
            }

            .content {
                padding: 15px;
            }

            .topbar {
                padding: 0 15px;
            }
        }
    </style>

    @stack('styles')
</head>

<body>

    <aside class="sidebar">

        <div class="brand">
            <i class="bi bi-shop"></i> POS APP
        </div>

        <div class="menu-title">Menu Utama</div>

        {{-- DASHBOARD --}}
        <a href="{{ route('dashboard') }}"
           data-shortcut="1"
           class="menu-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
            <i class="bi bi-speedometer2"></i>
            Dashboard
        </a>


        {{-- MASTER DATA ADMIN --}}
        @if(auth()->user()->role === 'admin')

            <div class="menu-title">Master Data</div>

            <a href="{{ route('admin.products.index') }}"
               data-shortcut="3"
               class="menu-link {{ request()->routeIs('admin.products.*') ? 'active' : '' }}">
                <i class="bi bi-box-seam"></i>
                Data Barang
            </a>

            <a href="{{ route('admin.users.index') }}"
               class="menu-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                <i class="bi bi-person-gear"></i>
                Pengguna
            </a>

            <a href="{{ route('admin.customers.index') }}"
               class="menu-link {{ request()->routeIs('admin.customers.*') ? 'active' : '' }}">
                <i class="bi bi-people"></i>
                Customer
            </a>

            <a href="{{ route('admin.suppliers.index') }}"
               class="menu-link {{ request()->routeIs('admin.suppliers.*') ? 'active' : '' }}">
                <i class="bi bi-truck"></i>
                Supplier
            </a>

            <a href="{{ route('admin.purchases.index') }}"
               class="menu-link {{ request()->routeIs('admin.purchases.*') ? 'active' : '' }}">
                <i class="bi bi-cart-plus"></i>
                Pembelian
            </a>

            {{-- PERBANDINGAN HARGA SUPPLIER --}}
            <a href="{{ route('admin.purchase-price-comparison') }}"
               class="menu-link {{ request()->routeIs('admin.purchase-price-comparison') ? 'active' : '' }}">
                <i class="bi bi-arrow-left-right"></i>
                Perbandingan Harga Supplier
            </a>

            {{-- RETUR PEMBELIAN --}}
            <a href="{{ route('admin.purchase-returns.index') }}"
               class="menu-link {{ request()->routeIs('admin.purchase-returns.*') ? 'active' : '' }}">
                <i class="bi bi-arrow-return-left"></i>
                Retur Pembelian
            </a>

        @endif


        {{-- TRANSAKSI PENJUALAN --}}
        @if(in_array(auth()->user()->role, ['admin', 'kasir']))

            <div class="menu-title">Penjualan</div>

            <a href="{{ route('transactions.index') }}"
               data-shortcut="2"
               class="menu-link {{ request()->routeIs('transactions.*') ? 'active' : '' }}">
                <i class="bi bi-cart"></i>
                Transaksi
            </a>

        @endif


        {{-- LAPORAN ADMIN DAN MANAGER --}}
        @if(in_array(auth()->user()->role, ['admin', 'manager']))

            <div class="menu-title">Laporan</div>

            <a href="{{ route('reports.stock-minimum') }}"
               class="menu-link {{ request()->routeIs('reports.stock-minimum') ? 'active' : '' }}">
                <i class="bi bi-exclamation-triangle"></i>
                Laporan Stok Minimum
            </a>

            {{-- LAPORAN RETUR PEMBELIAN --}}
            <a href="{{ route('reports.purchase-returns') }}"
               class="menu-link {{ request()->routeIs('reports.purchase-returns') ? 'active' : '' }}">
                <i class="bi bi-clipboard-data"></i>
                Laporan Retur Pembelian
            </a>

            <a href="{{ route('reports.history') }}"
               data-shortcut="4"
               class="menu-link {{ request()->routeIs('reports.history') ? 'active' : '' }}">
                <i class="bi bi-receipt"></i>
                Riwayat Transaksi
            </a>

            {{-- PENJUALAN PER KASIR --}}
            <a href="{{ route('reports.sales-by-cashier') }}"
               class="menu-link {{ request()->routeIs('reports.sales-by-cashier') ? 'active' : '' }}">
                <i class="bi bi-person-lines-fill"></i>
                Penjualan per Kasir
            </a>

            <a href="{{ route('reports.chart') }}"
               class="menu-link {{ request()->routeIs('reports.chart') ? 'active' : '' }}">
                <i class="bi bi-bar-chart"></i>
                Grafik Penjualan
            </a>

            <a href="{{ route('reports.analysis') }}"
               class="menu-link {{ request()->routeIs('reports.analysis') ? 'active' : '' }}">
                <i class="bi bi-graph-up"></i>
                Laporan Analisis
            </a>

            <a href="{{ route('reports.audit') }}"
               class="menu-link {{ request()->routeIs('reports.audit') ? 'active' : '' }}">
                <i class="bi bi-shield-check"></i>
                Audit Transaksi
            </a>

        @endif


        {{-- AKUN --}}
        <div class="menu-title">Akun</div>

        <a href="{{ route('profile.edit') }}"
           class="menu-link {{ request()->routeIs('profile.*') ? 'active' : '' }}">
            <i class="bi bi-person-circle"></i>
            Profil
        </a>

        <form action="{{ route('logout') }}" method="POST">
            @csrf

            <button type="submit"
                    class="menu-link border-0 bg-transparent w-100 text-start">
                <i class="bi bi-box-arrow-right"></i>
                Logout
            </button>
        </form>

    </aside>


    <main class="main-content">

        <nav class="topbar">

            <div>
                <strong>@yield('page-title', 'Dashboard')</strong>
            </div>

            <div class="d-flex align-items-center gap-3">

                {{-- GANTI TEMA --}}
                <button type="button"
                        class="theme-button"
                        id="themeToggle"
                        title="Ganti tema">
                    <i class="bi bi-moon-stars" id="themeIcon"></i>
                    <span class="d-none d-md-inline" id="themeText">Gelap</span>
                </button>

                {{-- INFORMASI PENGGUNA --}}
                <div class="d-flex align-items-center gap-2">

                    <i class="bi bi-person-circle fs-4 text-primary"></i>

                    <div>
                        <div class="fw-bold small">
                            {{ auth()->user()->name }}
                        </div>

                        <div class="text-muted small">
                            {{ ucfirst(auth()->user()->role) }}
                        </div>
                    </div>

                </div>

            </div>

        </nav>


        <section class="content">
            @yield('content')
        </section>

    </main>


    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        // FITUR GANTI TEMA

        const themeToggle = document.getElementById('themeToggle');
        const themeIcon = document.getElementById('themeIcon');
        const themeText = document.getElementById('themeText');

        function updateThemeButton() {
            const isDark = document.documentElement.classList.contains('dark-mode');

            themeIcon.className = isDark
                ? 'bi bi-sun'
                : 'bi bi-moon-stars';

            themeText.textContent = isDark ? 'Terang' : 'Gelap';
        }

        updateThemeButton();

        themeToggle.addEventListener('click', function () {
            document.documentElement.classList.toggle('dark-mode');

            const isDark = document.documentElement.classList.contains('dark-mode');

            localStorage.setItem('pos-theme', isDark ? 'dark' : 'light');

            updateThemeButton();
        });


        // FITUR NAVIGASI KEYBOARD

        document.addEventListener('keydown', function (event) {
            const target = event.target;
            const isTyping = target.matches(
                'input, textarea, select, [contenteditable="true"]'
            );

            // ALT + ANGKA UNTUK PINDAH MENU
            if (event.altKey && !event.ctrlKey && !event.shiftKey) {
                const shortcut = document.querySelector(
                    '[data-shortcut="' + event.key + '"]'
                );

                if (shortcut) {
                    event.preventDefault();
                    window.location.href = shortcut.href;
                }
            }

            // CTRL + K UNTUK FOKUS PENCARIAN
            if (event.ctrlKey && event.key.toLowerCase() === 'k') {
                const searchInput = document.querySelector(
                    'input[type="search"], input[name="search"], input[name="keyword"]'
                );

                if (searchInput) {
                    event.preventDefault();
                    searchInput.focus();
                    searchInput.select();
                }
            }

            // ESC UNTUK KELUAR DARI INPUT
            if (event.key === 'Escape' && isTyping) {
                target.blur();
            }
        });
    </script>

    @stack('scripts')

</body>
</html>
