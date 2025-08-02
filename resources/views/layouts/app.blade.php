<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sistem Pengolahan Transaksi')</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Sansita+Swashed:wght@400;600;700&family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- CSS dari Bootstrap dan DataTables -->
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.datatables.net/1.11.5/css/jquery.dataTables.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Inter', sans-serif;
            background-color: #f8f9fa;
            overflow-x: hidden;
        }
        
        /* Header Styles */
        .main-header {
            background-color: #4467DC;
            height: 60px;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 20px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        }
        
        .hamburger-btn {
            background: none;
            border: none;
            color: white;
            font-size: 20px;
            cursor: pointer;
            padding: 8px;
            border-radius: 4px;
            transition: background-color 0.3s ease;
        }
        
        .hamburger-btn:hover {
            background-color: rgba(255, 255, 255, 0.1);
        }
        
        .brand-title {
            font-family: 'Sansita Swashed', cursive;
            color: white;
            font-size: 24px;
            font-weight: 600;
            margin: 0;
            text-shadow: 0 1px 2px rgba(0, 0, 0, 0.1);
        }
        
        /* Sidebar Styles */
        .sidebar {
            position: fixed;
            top: 60px;
            left: -280px;
            width: 280px;
            height: calc(100vh - 60px);
            background-color: #4467DC;
            transition: left 0.3s ease;
            z-index: 999;
            overflow-y: auto;
            box-shadow: 2px 0 4px rgba(0, 0, 0, 0.1);
        }
        
        .sidebar.active {
            left: 0;
        }
        
        .sidebar-menu {
            list-style: none;
            padding: 20px 0;
        }
        
        .sidebar-menu li {
            margin: 0;
        }
        
        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 15px 25px;
            color: #FFFFFF;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        
        .sidebar-menu a:hover {
            background-color: rgba(255, 255, 255, 0.1);
            border-left-color: #FFFFFF;
            text-decoration: none;
            color: #FFFFFF;
        }
        
        .sidebar-menu a.active {
            background-color: rgba(255, 255, 255, 0.15);
            border-left-color: #FFFFFF;
        }
        
        .sidebar-menu i {
            margin-right: 15px;
            font-size: 16px;
            width: 20px;
            text-align: center;
        }
        
        /* Overlay for mobile */
        .sidebar-overlay {
            position: fixed;
            top: 60px;
            left: 0;
            width: 100%;
            height: calc(100vh - 60px);
            background-color: rgba(0, 0, 0, 0.5);
            z-index: 998;
            display: none;
        }
        
        .sidebar-overlay.active {
            display: block;
        }
        
        /* Main Content */
        .main-content {
            margin-top: 60px;
            padding: 20px;
            transition: margin-left 0.3s ease;
        }
        
        .main-content.sidebar-open {
            margin-left: 280px;
        }
        
        /* Loading overlay */
        .overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0, 0, 0, 0.7);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }
        
        .overlay.show {
            display: flex;
        }
        
        .spinner-container {
            text-align: center;
            color: white;
        }
        
        /* Toast notification */
        .toast-container {
            position: fixed;
            top: 80px;
            right: 20px;
            z-index: 9999;
        }
        
        .custom-toast {
            min-width: 300px;
            max-width: 500px;
            background-color: #fff;
            box-shadow: 0 0.25rem 0.75rem rgba(0,0,0,0.1);
            border-radius: 0.25rem;
            border-left: 4px solid;
            margin-bottom: 10px;
        }
        
        .toast-success {
            border-left: 4px solid #28a745;
        }
        
        .toast-error {
            border-left: 4px solid #dc3545;
        }
        .toast-warning {
            border-left-color: #ffc107;
        }

        
        .error-text {
            color: #dc3545;
            font-size: 0.875rem;
            margin-top: 0.25rem;
        }
        
        /* Table styles */
        table.dataTable tbody tr:hover {
            background-color: #f5f5f5;
        }
        .sidebar-dropdown {
            position: relative;
        }

        .sidebar-dropdown > a {
            position: relative;
        }

        .sidebar-dropdown > a::after {
            content: '\f107';
            font-family: 'Font Awesome 5 Free';
            font-weight: 900;
            position: absolute;
            right: 25px;
            transition: transform 0.3s ease;
        }

        .sidebar-dropdown.active > a::after {
            transform: rotate(180deg);
        }

        .sidebar-submenu {
            max-height: 0;
            overflow: hidden;
            transition: max-height 0.3s ease;
            background-color: rgba(0, 0, 0, 0.1);
        }

        .sidebar-dropdown.active .sidebar-submenu {
            max-height: 300px;
        }

        .sidebar-submenu a {
            padding-left: 60px !important;
            font-size: 14px;
        }

        .sidebar-submenu a:hover {
            background-color: rgba(255, 255, 255, 0.15);
        }
                
        /* Responsive */
        @media (max-width: 768px) {
            .main-content.sidebar-open {
                margin-left: 0;
            }
            
            .sidebar {
                width: 100%;
                left: -100%;
            }
            
            .sidebar.active {
                left: 0;
            }
            
            .brand-title {
                font-size: 20px;
            }
        }
        
        @media (min-width: 1200px) {
            .main-content {
                margin-left: 280px;
            }
            
            .sidebar {
                left: 0;
            }
            
            .hamburger-btn {
                display: none;
            }
            
            .sidebar-overlay {
                display: none !important;
            }
        }   
        @yield('styles')
    </style>
</head>
<body>
    <!-- Header -->
    <header class="main-header">
        <button class="hamburger-btn" id="sidebarToggle">
            <i class="fas fa-bars"></i>
        </button>
        <h1 class="brand-title">Kelir Katering</h1>
    </header>
    
    <!-- Sidebar -->
    <nav class="sidebar" id="sidebar">
        <ul class="sidebar-menu">
            <li>
                <a href="{{ route('dashboard') }}" class="{{ Request::is('dashboard*') ? 'active' : '' }}">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </a>
            </li>
           <li class="sidebar-dropdown {{ Request::is('transactions*') || Request::is('categories*') || Request::is('items*') || Request::is('events*') ? 'active' : '' }}">
                <a href="#" class="dropdown-toggle">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Pengelolaan Transaksi</span>
                </a>
                <ul class="sidebar-submenu">
                    <li>
                        <a href="{{ route('categories.index') }}" class="{{ Request::is('categories*') ? 'active' : '' }}">
                            <i class="fas fa-tags"></i>
                            <span>Kategori</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('items.index') }}" class="{{ Request::is('items*') ? 'active' : '' }}">
                            <i class="fas fa-box"></i>
                            <span>Item</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('events.index') }}" class="{{ Request::is('events*') ? 'active' : '' }}">
                            <i class="fas fa-calendar-alt"></i>
                            <span>Acara</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('transactions.index') }}" class="{{ Request::is('transactions*') ? 'active' : '' }}">
                            <i class="fas fa-money-bill-wave"></i>
                            <span>Transaksi</span>
                        </a>
                    </li>
                </ul>
            </li>
                <a href="{{ route('fpgrowth.index') }}" class="{{ Request::is('fpgrowth*') ? 'active' : '' }}">
                    <i class="fas fa-chart-line"></i>
                    <span>FP-Growth Analysis</span>
                </a>
            </li>
            @if(Auth::check() && Auth::user()->role === 'admin')
            <li>
                <a href="{{ route('users.index') }}" class="{{ Request::is('admins/usermanagement*') ? 'active' : '' }}">
                    <i class="fas fa-users-cog"></i>
                    <span>Manajemen Akun</span>
                </a>
            </li>
            @endif

            <!-- Divider -->
            <li style="margin-top: 20px; border-top: 1px solid rgba(255,255,255,0.1); padding-top: 20px;">
                <form action="{{ route('logout') }}" method="POST" style="margin: 0;">
                    @csrf
                    <button type="submit" style="background: none; border: none; color: #FFFFFF; width: 100%; text-align: left; padding: 15px 25px; cursor: pointer; transition: all 0.3s ease; display: flex; align-items: center;">
                        <i class="fas fa-sign-out-alt" style="margin-right: 15px; font-size: 16px; width: 20px; text-align: center;"></i>
                        <span>Logout</span>
                    </button>
                </form>
            </li>
        </ul>
    </nav>
    
    <!-- Sidebar Overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    <!-- Main Content -->
    <main class="main-content" id="mainContent">
        @yield('content')
    </main>
    <!-- Loading Overlay -->
    <!-- Toast Container -->
    <div class="toast-container"></div>
    
    <!-- Scripts -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/3.9.1/chart.min.js"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.11.5/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script> 
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://d3js.org/d3.v7.min.js"></script>
    <script>
        $(document).ready(function() {
            // Sidebar toggle functionality
            const sidebarToggle = $('#sidebarToggle');
            const sidebar = $('#sidebar');
            const sidebarOverlay = $('#sidebarOverlay');
            const mainContent = $('#mainContent');
            
            function toggleSidebar() {
                sidebar.toggleClass('active');
                sidebarOverlay.toggleClass('active');
                
                // Only add margin on desktop
                if ($(window).width() >= 1200) {
                    mainContent.toggleClass('sidebar-open');
                }
            }
            // Dropdown menu functionality
            $('.dropdown-toggle').on('click', function(e) {
                e.preventDefault();
                const dropdown = $(this).parent('.sidebar-dropdown');
                
                // Toggle current dropdown
                dropdown.toggleClass('active');
                
                // Close other dropdowns
                $('.sidebar-dropdown').not(dropdown).removeClass('active');
            });

            // Auto-open dropdown if current page is in submenu
            if ($('.sidebar-dropdown.active').length > 0) {
                $('.sidebar-dropdown.active').addClass('active');
            }
                        
            function closeSidebar() {
                sidebar.removeClass('active');
                sidebarOverlay.removeClass('active');
                mainContent.removeClass('sidebar-open');
            }
            
            // Toggle sidebar when hamburger is clicked
            sidebarToggle.on('click', toggleSidebar);
            
            // Close sidebar when overlay is clicked (mobile)
            sidebarOverlay.on('click', closeSidebar);
            
            // Handle window resize
            $(window).on('resize', function() {
                if ($(window).width() >= 1200) {
                    sidebar.addClass('active');
                    sidebarOverlay.removeClass('active');
                    mainContent.addClass('sidebar-open');
                } else {
                    closeSidebar();
                }
            });
            
            // Initialize sidebar state based on screen size
            if ($(window).width() >= 1200) {
                sidebar.addClass('active');
                mainContent.addClass('sidebar-open');
            }
            
            // Global loading overlay functions
            window.showLoading = function() {
                $('#loading-overlay').addClass('show');
            };
            
            window.hideLoading = function() {
                $('#loading-overlay').removeClass('show');
            };
            
            // Global toast notification function
            window.showToast = function(message, type = 'success', duration = 2000) {
                const toastId = 'toast-' + Date.now();
                const iconClass = type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle';
                const toastClass = type === 'success' ? 'toast-success' : 'toast-error';
                
                const toastHtml = `
                    <div class="custom-toast ${toastClass}" id="${toastId}">
                        <div class="toast-header">
                            <i class="fas ${iconClass} mr-2"></i>
                            <strong class="mr-auto">${type === 'success' ? 'Berhasil' : 'Error'}</strong>
                            <button type="button" class="close" onclick="closeToast('${toastId}')">
                                <span>&times;</span>
                            </button>
                        </div>
                        <div class="toast-body">
                            ${message}
                        </div>
                    </div>
                `;
                
                $('.toast-container').append(toastHtml);
                
                // Auto remove toast after duration
                setTimeout(function() {
                    closeToast(toastId);
                }, duration);
            };
            
            // Global close toast function
            window.closeToast = function(toastId) {
                $('#' + toastId).fadeOut(100, function() {
                    $(this).remove();
                });
            };
        });
    </script>
    
    @yield('scripts')
</body>
</html>