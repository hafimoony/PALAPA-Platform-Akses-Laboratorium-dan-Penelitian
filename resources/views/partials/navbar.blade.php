<style>
    .navbar-wrapper {
        padding: 20px 0;
        position: relative;
        z-index: 1001;
    }
    .navbar {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        background: #EBF3FF;
        padding: 8px 16px 8px 24px;
        border-radius: 9999px;
    }
    .nav-brand {
        display: flex;
        align-items: center;
        gap: 10px;
        text-decoration: none;
        flex-shrink: 0;
    }
    .nav-brand img {
        height: 38px;
        width: auto;
        object-fit: contain;
        border-radius: 8px;
    }
    .nav-collapse {
        display: flex;
        align-items: center;
        justify-content: space-between;
        flex: 1;
        gap: 12px;
    }
    .nav-links {
        display: flex;
        align-items: center;
        gap: 6px;
        margin: 0 auto;
    }
    .nav-link {
        padding: 8px 14px;
        border-radius: 12px;
        text-decoration: none;
        color: #1e293b;
        font-size: 13px;
        font-weight: 500;
        transition: all 0.2s;
        white-space: nowrap;
    }
    .nav-link:hover, .nav-link.active {
        background: #334EAC;
        color: #ffffff;
        font-weight: 600;
    }
    .nav-search {
        position: relative;
        display: flex;
        align-items: center;
    }
    .nav-search input {
        background: #DCE8FB;
        padding: 8px 36px 8px 16px;
        border-radius: 20px;
        width: 190px;
        border: none;
        outline: none;
        font-family: inherit;
        font-size: 12px;
        color: #334155;
    }
    .nav-search i {
        position: absolute;
        right: 14px;
        color: #64748b;
        font-size: 12px;
    }
    .nav-actions {
        display: flex;
        align-items: center;
        gap: 8px;
        flex-shrink: 0;
    }
    .btn-login-nav {
        background: #091F5B;
        color: #ffffff !important;
        font-weight: 700;
        border-radius: 999px;
        padding: 8px 18px;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        text-decoration: none;
        font-size: 13px;
        white-space: nowrap;
    }
    .btn-login-nav:hover {
        background: #334EAC;
    }
    .icon-btn {
        width: 34px;
        height: 34px;
        border-radius: 50%;
        background: #091F5B;
        color: #ffffff;
        display: flex;
        align-items: center;
        justify-content: center;
        text-decoration: none;
        font-size: 13px;
        border: none;
        cursor: pointer;
        transition: background 0.2s;
    }
    .icon-btn:hover, .icon-btn.active {
        background: #334EAC;
    }
    .nav-toggle {
        display: none;
        width: 38px;
        height: 38px;
        border-radius: 50%;
        background: #334EAC;
        color: #ffffff;
        border: none;
        font-size: 16px;
        cursor: pointer;
        align-items: center;
        justify-content: center;
    }

    /* =========================================================
       RESPONSIVE NAVBAR (TABLET & MOBILE <= 1024px)
       ========================================================= */
    @media (max-width: 1024px) {
        .navbar-wrapper {
            padding: 14px 0;
        }
        .navbar {
            border-radius: 20px !important;
            padding: 12px 16px !important;
            flex-wrap: wrap !important;
        }
        .nav-toggle {
            display: flex !important;
            margin-left: auto;
        }
        .nav-collapse {
            display: none;
            flex-direction: column;
            align-items: stretch;
            flex-basis: 100%;
            width: 100% !important;
            padding-top: 12px;
            margin-top: 10px;
            border-top: 1px solid #D3E3FD;
            gap: 10px;
        }
        .nav-collapse.show {
            display: flex !important;
        }
        .nav-links {
            flex-direction: column;
            align-items: stretch;
            width: 100%;
            gap: 4px;
            margin: 0;
        }
        .nav-link {
            padding: 10px 14px;
            border-radius: 10px;
        }
        .nav-search {
            width: 100%;
        }
        .nav-search input {
            width: 100%;
            padding: 10px 36px 10px 16px;
        }
        .nav-actions {
            width: 100%;
            justify-content: flex-start;
            padding-top: 4px;
        }
        .btn-login-nav {
            width: 100%;
            justify-content: center;
            padding: 10px 18px;
        }
    }
</style>

<div class="navbar-wrapper">
    <nav class="navbar">
        <a href="{{ route('home') }}" class="nav-brand">
            <img src="{{ asset('images/logo-palapa.jpg') }}" alt="PALAPA Logo">
        </a>

        <!-- Tombol Hamburger Khusus Layar HP & Tablet -->
        <button type="button" class="nav-toggle" id="palapaNavToggle" aria-label="Buka Menu">
            <i class="fa-solid fa-bars"></i>
        </button>

        <div class="nav-collapse" id="palapaNavCollapse">
            <div class="nav-links">
                <a href="{{ route('home') }}" class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}">Beranda</a>
                <a href="{{ route('labs.index') }}" class="nav-link {{ request()->routeIs('labs.*') ? 'active' : '' }}">Katalog Lab</a>
                <a href="{{ route('instruments.index') }}" class="nav-link {{ request()->routeIs('instruments.*') ? 'active' : '' }}">Instrumen Riset</a>
                <a href="{{ route('bantuan') }}" class="nav-link {{ request()->routeIs('bantuan') ? 'active' : '' }}">Pusat Bantuan</a>
                <a href="{{ auth()->check() ? route('riwayat') : route('login') }}" class="nav-link {{ request()->routeIs('riwayat') || request()->routeIs('client.invoice') || request()->routeIs('client.entry-pass') ? 'active' : '' }}">Riwayat Reservasi</a>
            </div>

            <form action="{{ route('labs.index') }}" method="GET" class="nav-search">
                <input type="text" name="search" placeholder="Pencarian">
                <i class="fa-solid fa-magnifying-glass"></i>
            </form>

            <div class="nav-actions">
                @guest
                    <a href="{{ route('login') }}" class="btn-login-nav">
                        <i class="fa-solid fa-right-to-bracket"></i> Masuk / Login
                    </a>
                @else
                    <a href="{{ route('riwayat') }}" class="icon-btn {{ request()->routeIs('riwayat') ? 'active' : '' }}" title="Riwayat Reservasi">
                        <i class="fa-solid fa-cart-shopping"></i>
                    </a>
                    <a href="{{ route('client.profile') }}" class="icon-btn {{ request()->routeIs('client.profile') ? 'active' : '' }}" title="Profil & Pengaturan Akun">
                        <i class="fa-solid fa-user"></i>
                    </a>
                    <form action="{{ route('logout') }}" method="POST" style="display:inline;">
                        @csrf
                        <button type="submit" class="icon-btn" style="background:#DC2626; border:none; cursor:pointer;" title="Keluar Akun">
                            <i class="fa-solid fa-right-from-bracket"></i>
                        </button>
                    </form>
                @endguest
            </div>
        </div>
    </nav>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const toggleBtn = document.getElementById('palapaNavToggle');
        const navCollapse = document.getElementById('palapaNavCollapse');

        if (toggleBtn && navCollapse) {
            toggleBtn.addEventListener('click', function () {
                navCollapse.classList.toggle('show');
                const icon = toggleBtn.querySelector('i');
                if (navCollapse.classList.contains('show')) {
                    icon.classList.remove('fa-bars');
                    icon.classList.add('fa-xmark');
                } else {
                    icon.classList.remove('fa-xmark');
                    icon.classList.add('fa-bars');
                }
            });
        }
    });
</script>
