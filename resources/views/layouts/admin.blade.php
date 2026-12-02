<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Admin Panel') | Pillai Ceramics</title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- FontAwesome 6 CDN (Fallback support for legacy icon classes) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <style>
        :root {
            --sidebar-width: 260px;
            --brand-primary: #0081b8;
            --sidebar-bg: #0f172a;
        }

        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background-color: #f8fafc;
            color: #334155;
        }

        #sidebar {
            width: var(--sidebar-width);
            height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            background-color: var(--sidebar-bg);
            transition: all 0.3s ease-in-out;
            z-index: 1040;
            overflow-y: auto;
        }

        #sidebar .nav-link {
            color: #94a3b8;
            font-size: 0.9rem;
            font-weight: 500;
            padding: 0.75rem 1.25rem;
            border-radius: 0.5rem;
            margin: 0.2rem 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transition: all 0.2s ease;
        }

        #sidebar .nav-link:hover,
        #sidebar .nav-link.active {
            color: #ffffff;
            background-color: rgba(255, 255, 255, 0.1);
        }

        #sidebar .nav-link.active {
            background-color: var(--brand-primary);
        }

        #sidebar .collapse .nav-link {
            padding-left: 2.5rem;
            font-size: 0.85rem;
        }

        #main-content {
            margin-left: var(--sidebar-width);
            transition: all 0.3s ease-in-out;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .admin-header {
            height: 70px;
            background-color: #ffffff;
            border-bottom: 1px solid #e2e8f0;
        }

        .card-custom {
            border: 1px solid #e2e8f0;
            border-radius: 0.75rem;
            box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
        }

        @media (max-width: 991.98px) {
            #sidebar {
                margin-left: calc(-1 * var(--sidebar-width));
            }

            #sidebar.active {
                margin-left: 0;
            }

            #main-content {
                margin-left: 0;
            }
        }
    </style>
    @stack('styles')
</head>

<body>

    <!-- Sidebar Navigation -->
    <aside id="sidebar">
        @php
            $layoutCompany = \App\Models\Company::first();
        @endphp
        <div class="d-flex align-items-center justify-content-between p-3 border-bottom border-secondary border-opacity-25">
            <a href="{{ route('admin.dashboard') }}" class="text-decoration-none d-flex align-items-center justify-content-center w-100 py-1">
                @if($layoutCompany && !empty($layoutCompany->logo))
                    <img src="{{ asset('storage/' . $layoutCompany->logo) }}" alt="{{ $layoutCompany->company_name ?? 'Logo' }}" style="max-height: 65px; width: auto; object-fit: contain;width: 100%;">
                @else
                    <span class="fs-4 fw-bold text-white">{{ $layoutCompany->company_name ?? 'Pillai Ceramics' }}</span>
                @endif
            </a>
            <button class="btn btn-sm text-white d-lg-none position-absolute end-0 me-3" id="sidebarClose"><i class="bi bi-x-lg"></i></button>
        </div>

        <div class="px-3 pt-3 pb-2">
            <span class="text-uppercase text-secondary fw-semibold fs-7 px-3">Main Menu</span>
        </div>

        <ul class="nav flex-column mb-4">

            {{-- ======================================================== --}}
            {{-- 1. SUPER ADMIN & ADMIN MENU                              --}}
            {{-- ======================================================== --}}
            @if(in_array(auth()->user()->role, ['super_admin', 'admin']))

            <li class="nav-item">
                <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <i class="bi bi-grid-1x2-fill"></i>
                    <span>Dashboard</span>
                </a>
            </li>

            <!-- Products Submenu -->
            <li class="nav-item">
                <a href="#productsSubmenu" data-bs-toggle="collapse" class="nav-link d-flex justify-content-between align-items-center {{ request()->routeIs('admin.tile-products.*') ? 'active' : '' }}" aria-expanded="{{ request()->routeIs('admin.tile-products.*') ? 'true' : 'false' }}">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-box-seam-fill"></i>
                        <span>Products</span>
                    </div>
                    <i class="bi bi-chevron-down fs-8"></i>
                </a>
                <div class="collapse {{ request()->routeIs('admin.tile-products.*') ? 'show' : '' }}" id="productsSubmenu">
                    <ul class="nav flex-column ps-2">
                        <li class="nav-item">
                            <a href="{{ route('admin.tile-products.index') }}" class="nav-link {{ request()->routeIs('admin.tile-products.index') ? 'active' : '' }}">
                                <i class="bi bi-list-ul"></i>
                                <span>All Products</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('admin.tile-products.create') }}" class="nav-link {{ request()->routeIs('admin.tile-products.create') ? 'active' : '' }}">
                                <i class="bi bi-plus-circle-fill"></i>
                                <span>Add Product</span>
                            </a>
                        </li>
                        <li class="nav-item">
    <a class="nav-link {{ request()->routeIs('admin.tile-catalogue-pdf.*') ? 'active' : '' }}"
       href="{{ route('admin.tile-catalogue-pdf.index') }}">
        <i class="bi bi-file-earmark-pdf-fill me-2"></i>
        <span>Tile Catalogue PDF</span>
    </a>
</li>
<li class="nav-item">
    <a href="{{ route('admin.tile-products.3d-visualizer') }}"
       class="nav-link {{ request()->routeIs('admin.tile-products.3d-visualizer') ? 'active fw-semibold' : '' }}">
        <i class="bi bi-badge-3d-fill me-2"></i>
        <span>3D Tile Visualizer</span>
    </a>
</li>
<li class="nav-item">
    <a href="{{ route('admin.tile-products.3d-visualizer-new') }}"
       class="nav-link {{ request()->routeIs('admin.tile-products.3d-visualizer-new') ? 'active fw-semibold' : '' }}">
        <i class="bi bi-badge-3d-fill me-2"></i>
        <span>3D Tile Visualizer1</span>
    </a>
</li>
<li class="nav-item">
    <a href="{{ route('admin.bathroom-visualizer.index') }}"
       class="nav-link {{ request()->routeIs('admin.bathroom-visualizer.*') ? 'active fw-semibold' : '' }}">
        <i class="bi bi-badge-3d-fill me-2"></i>
        <span>Bathroom Visualizer</span>
    </a>
</li>
                    </ul>
                </div>
            </li>

            <!-- Daily Sales Submenu -->
            <li class="nav-item">
                <a href="#salesSubmenu" data-bs-toggle="collapse" class="nav-link d-flex justify-content-between align-items-center {{ request()->routeIs('admin.sales.*') ? 'active' : '' }}" aria-expanded="{{ request()->routeIs('admin.sales.*') ? 'true' : 'false' }}">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-cart-check-fill"></i>
                        <span>Daily Sales</span>
                    </div>
                    <i class="bi bi-chevron-down fs-8"></i>
                </a>
                <div class="collapse {{ request()->routeIs('admin.sales.*') ? 'show' : '' }}" id="salesSubmenu">
                    <ul class="nav flex-column ps-2">
                        <li class="nav-item">
                            <a href="{{ route('admin.sales.index') }}" class="nav-link {{ request()->routeIs('admin.sales.index') ? 'active' : '' }}">
                                <i class="bi bi-list-ul"></i>
                                <span>Sales Records</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('admin.sales.reports') }}" class="nav-link {{ request()->routeIs('admin.sales.reports') ? 'active' : '' }}">
                                <i class="bi bi-file-earmark-bar-graph-fill"></i>
                                <span>Sales Reports</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('admin.whole-sales.index') }}" class="nav-link {{ request()->routeIs('admin.whole-sales.*') ? 'active' : '' }}">
                                <i class="bi bi-shop"></i>
                                <span>Whole Sales</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </li>

            <!-- Quotations Submenu -->
            <li class="nav-item">
                <a href="#quotationsSubmenu" data-bs-toggle="collapse" class="nav-link d-flex justify-content-between align-items-center {{ request()->routeIs('admin.quotations.*') ? 'active' : '' }}" aria-expanded="{{ request()->routeIs('admin.quotations.*') ? 'true' : 'false' }}">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-file-earmark-text-fill"></i>
                        <span>Quotations</span>
                    </div>
                    <i class="bi bi-chevron-down fs-8"></i>
                </a>
                <div class="collapse {{ request()->routeIs('admin.quotations.*') ? 'show' : '' }}" id="quotationsSubmenu">
                    <ul class="nav flex-column ps-2">
                        <li class="nav-item">
                            <a href="{{ route('admin.quotations.index') }}" class="nav-link {{ request()->routeIs('admin.quotations.index') ? 'active' : '' }}">
                                <i class="bi bi-list-stars"></i>
                                <span>All Quotations</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('admin.quotations.create') }}" class="nav-link {{ request()->routeIs('admin.quotations.create') ? 'active' : '' }}">
                                <i class="bi bi-file-earmark-plus-fill"></i>
                                <span>Create Quotation</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('admin.quotations.quick-create') }}" class="nav-link {{ request()->routeIs('admin.quotations.quick-create') ? 'active' : '' }}">
                                <i class="bi bi-pencil-square"></i>
                                <span>Quick / Manual Quotation</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </li>

            <li class="nav-item">
                <a href="{{ route('admin.users.index') }}" class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}">
                    <i class="bi bi-people-fill"></i>
                    <span>Users Module</span>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('admin.staff.*') ? 'active' : '' }}" href="{{ route('admin.staff.index') }}">
                    <i class="bi bi-shield-lock-fill"></i>
                    <span>Staff Members</span>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('admin.dealers.*') ? 'active' : '' }}" href="{{ route('admin.dealers.index') }}">
                    <i class="bi bi-shop"></i>
                    <span>Dealers</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="{{ route('admin.locations.index') }}" class="nav-link {{ request()->routeIs('admin.locations.*') ? 'active' : '' }}">
                    <i class="bi bi-geo-alt-fill"></i>
                    <span>Locations</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('admin.godowns.index') }}" class="nav-link {{ request()->routeIs('admin.godowns.*') ? 'active' : '' }}">
                    <i class="bi bi-building-fill"></i>
                    <span>Godowns</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('admin.tile-categories.index') }}" class="nav-link {{ request()->routeIs('admin.tile-categories.*') ? 'active' : '' }}">
                    <i class="bi bi-tags-fill"></i>
                    <span>Tile Categories</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('admin.tile-types.index') }}" class="nav-link {{ request()->routeIs('admin.tile-types.*') ? 'active' : '' }}">
                    <i class="bi bi-layers-fill"></i>
                    <span>Tile Types</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('admin.tile-sizes.index') }}" class="nav-link {{ request()->routeIs('admin.tile-sizes.*') ? 'active' : '' }}">
                    <i class="bi bi-aspect-ratio-fill"></i>
                    <span>Tile Sizes</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('admin.product-types.index') }}" class="nav-link {{ request()->routeIs('admin.product-types.*') ? 'active' : '' }}">
                    <i class="bi bi-collection-fill"></i>
                    <span>Product Types</span>
                </a>
            </li>

            <!-- Settings Section -->
            <div class="px-3 pt-3 pb-2">
                <span class="text-uppercase text-secondary fw-semibold fs-7 px-3">Settings</span>
            </div>

            <li class="nav-item">
                <a href="{{ route('admin.company.index') }}" class="nav-link {{ request()->routeIs('admin.company.*') ? 'active' : '' }}">
                    <i class="bi bi-gear-fill"></i>
                    <span>Company Details</span>
                </a>
            </li>

            <li class="nav-item">
                <a href="{{ route('admin.production-companies.index') }}" class="nav-link {{ request()->routeIs('admin.production-companies.*') ? 'active' : '' }}">
                    <i class="bi bi-buildings-fill"></i>
                    <span>Production Companies</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('admin.dealer-enquiries.index') }}"
                    class="nav-link {{ request()->routeIs('admin.dealer-enquiries.*') ? 'active' : '' }}">
                    <i class="bi bi-shop-window"></i>
                    <span>Dealer Enquiries</span>
                </a>
            </li>
            <li class="nav-item">
                <a href="{{ route('admin.daily-offers.index') }}"
                    class="nav-link {{ request()->routeIs('admin.daily-offers.*') ? 'active' : '' }}">
                    <i class="bi bi-card-image me-2"></i>
                    <span>Daily Offers Banner</span>
                </a>
            </li>

            {{-- ======================================================== --}}
            {{-- 2. STAFF / SALES PERSON MENU                             --}}
            {{-- ======================================================== --}}
            @elseif(in_array(auth()->user()->role, ['staff', 'sales_person']))

            <!-- Staff Sales Dashboard -->
            <li class="nav-item">
                <a href="{{ route('admin.dashboard') }}" class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <i class="bi bi-speedometer2"></i>
                    <span>My Dashboard</span>
                </a>
            </li>

            <!-- Products & Stock Quantities (Read Only View) -->
            <li class="nav-item">
                <a href="{{ route('admin.tile-products.index') }}" class="nav-link {{ request()->routeIs('admin.tile-products.*') ? 'active' : '' }}">
                    <i class="bi bi-boxes"></i>
                    <span>Products & Stock</span>
                </a>
            </li>

            <!-- Daily Sales Submenu for Staff -->
            <li class="nav-item">
                <a href="#staffSalesSubmenu" data-bs-toggle="collapse" class="nav-link d-flex justify-content-between align-items-center {{ request()->routeIs('admin.sales.*') || request()->routeIs('admin.whole-sales.*') ? 'active' : '' }}" aria-expanded="{{ request()->routeIs('admin.sales.*') || request()->routeIs('admin.whole-sales.*') ? 'true' : 'false' }}">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-cart-check-fill"></i>
                        <span>Daily Sales</span>
                    </div>
                    <i class="bi bi-chevron-down fs-8"></i>
                </a>
                <div class="collapse {{ request()->routeIs('admin.sales.*') || request()->routeIs('admin.whole-sales.*') ? 'show' : '' }}" id="staffSalesSubmenu">
                    <ul class="nav flex-column ps-2">
                        <li class="nav-item">
                            <a href="{{ route('admin.sales.index') }}" class="nav-link {{ request()->routeIs('admin.sales.index') ? 'active' : '' }}">
                                <i class="bi bi-list-ul"></i>
                                <span>Sales Records</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('admin.sales.reports') }}" class="nav-link {{ request()->routeIs('admin.sales.reports') ? 'active' : '' }}">
                                <i class="bi bi-file-earmark-bar-graph-fill"></i>
                                <span>Sales Reports</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('admin.whole-sales.index') }}" class="nav-link {{ request()->routeIs('admin.whole-sales.*') ? 'active' : '' }}">
                                <i class="bi bi-shop"></i>
                                <span>Whole Sales</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </li>

            <!-- Quotations Submenu for Staff -->
            <li class="nav-item">
                <a href="#staffQuotationsSubmenu" data-bs-toggle="collapse" class="nav-link d-flex justify-content-between align-items-center {{ request()->routeIs('admin.quotations.*') ? 'active' : '' }}" aria-expanded="{{ request()->routeIs('admin.quotations.*') ? 'true' : 'false' }}">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-file-earmark-text-fill"></i>
                        <span>Quotations</span>
                    </div>
                    <i class="bi bi-chevron-down fs-8"></i>
                </a>
                <div class="collapse {{ request()->routeIs('admin.quotations.*') ? 'show' : '' }}" id="staffQuotationsSubmenu">
                    <ul class="nav flex-column ps-2">
                        <li class="nav-item">
                            <a href="{{ route('admin.quotations.index') }}" class="nav-link {{ request()->routeIs('admin.quotations.index') ? 'active' : '' }}">
                                <i class="bi bi-list-stars"></i>
                                <span>All Quotations</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('admin.quotations.create') }}" class="nav-link {{ request()->routeIs('admin.quotations.create') ? 'active' : '' }}">
                                <i class="bi bi-file-earmark-plus-fill"></i>
                                <span>Create Quotation</span>
                            </a>
                        </li>
                        <li class="nav-item">
                            <a href="{{ route('admin.quotations.quick-create') }}" class="nav-link {{ request()->routeIs('admin.quotations.quick-create') ? 'active' : '' }}">
                                <i class="bi bi-pencil-square"></i>
                                <span>Quick / Manual Quotation</span>
                            </a>
                        </li>
                    </ul>
                </div>
            </li>

            <div class="px-3 pt-3 pb-2">
                <span class="text-uppercase text-secondary fw-semibold fs-7 px-3">My Accounts</span>
            </div>

            <!-- My Wholesale Dealers -->
            <li class="nav-item">
                <a href="{{ route('admin.staff.dealers.index') }}" class="nav-link {{ request()->routeIs('admin.staff.dealers.*') ? 'active' : '' }}">
                    <i class="bi bi-shop-window"></i>
                    <span>My Dealers</span>
                </a>
            </li>

            <!-- My Direct Customers -->
            <li class="nav-item">
                <a href="{{ route('admin.staff.customers.index') }}" class="nav-link {{ request()->routeIs('admin.staff.customers.*') ? 'active' : '' }}">
                    <i class="bi bi-person-badge-fill"></i>
                    <span>My Customers</span>
                </a>
            </li>

            @endif

        </ul>
    </aside>

    <!-- Main Content Wrapper -->
    <div id="main-content">

        <!-- Header -->
        <header class="admin-header d-flex align-items-center justify-content-between px-4 sticky-top">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-light border d-lg-none" id="sidebarToggle">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <h5 class="mb-0 fw-bold d-none d-sm-block">
                    @if(auth()->user()->role === 'staff')
                    Sales Staff Portal
                    @else
                    Admin Portal
                    @endif
                </h5>
            </div>

            <!-- Profile & Logout Dropdown -->
            <div class="d-flex align-items-center gap-3">
                <div class="dropdown">
                    <a href="#" class="d-flex align-items-center gap-2 text-decoration-none dropdown-toggle text-dark" data-bs-toggle="dropdown">
                        <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 38px; height: 38px;">
                            {{ strtoupper(substr(Auth::user()->name ?? 'A', 0, 2)) }}
                        </div>
                        <div class="d-none d-md-block text-start">
                            <div class="fw-bold fs-7 mb-0">{{ Auth::user()->name ?? 'User' }}</div>
                            <small class="text-muted fs-8">{{ strtoupper(str_replace('_', ' ', Auth::user()->role ?? 'STAFF')) }}</small>
                        </div>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 mt-2">
                        <li>
                            <form action="{{ route('admin.logout') }}" method="POST" id="logout-form">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger border-0 bg-transparent">
                                    <i class="bi bi-box-arrow-right me-2"></i> Logout
                                </button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Dynamic Body Content -->
        <main class="p-4 flex-grow-1">
            @yield('content')
        </main>

        <!-- Footer -->
        <footer class="bg-white border-top py-3 px-4 text-center text-muted fs-7">
            &copy; {{ date('Y' )}} Pillai Ceramics. All Rights Reserved.
        </footer>
    </div>

    <!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const sidebar = document.getElementById('sidebar');
        const toggleBtn = document.getElementById('sidebarToggle');
        const closeBtn = document.getElementById('sidebarClose');

        if (toggleBtn) {
            toggleBtn.addEventListener('click', () => sidebar.classList.add('active'));
        }
        if (closeBtn) {
            closeBtn.addEventListener('click', () => sidebar.classList.remove('active'));
        }
    </script>
    @stack('scripts')
</body>

</html>