<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'Legislative Management System') }}</title>

        <!-- Font Awesome -->
        <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" integrity="sha512-iecdLmaskl7CVkqkXNQ/ZH/XLlvWZOJyj7Yy7tcenmpD1ypASozpmT/E0iPtmFIB46ZmdtAc9eNBvH0H/ZpiBw==" crossorigin="anonymous" referrerpolicy="no-referrer" />

        <!-- Fonts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])

        <!-- CSRF Token -->
        @csrf
    </head>
    <body class="d-flex flex-column min-vh-100 bg-light">
        <div class="d-flex" id="wrapper">
            <!-- Sidebar -->
            <div class="bg-dark border-end" id="sidebar-wrapper">
                <div class="sidebar-heading bg-primary py-4 px-3">
                    <h3 class="fs-5 text-uppercase text-white"><i class="fas fa-user-shield me-2"></i>Legislative Management</h3>
                </div>
                <div class="list-group list-group-flush" style="height: calc(100vh - 200px); overflow-y: auto;">
                    <a href="{{ route('dashboard') }}" class="list-group-item list-group-item-action active" aria-current="true">
                        <i class="fas fa-tachometer-alt me-2"></i>Dashboard
                    </a>
                    <a href="{{ route('hearings.index') }}" class="list-group-item list-group-item-action">
                        <i class="fas fa-calendar-alt me-2"></i>Hearings
                    </a>
                    <a href="{{ route('stakeholders.index') }}" class="list-group-item list-group-item-action">
                        <i class="fas fa-users me-2"></i>Stakeholders
                    </a>
                    <a href="{{ route('hearing-registrations.index') }}" class="list-group-item list-group-item-action">
                        <i class="fas fa-list-check me-2"></i>Hearing Registrations
                    </a>
                    <a href="{{ route('attendance.index') }}" class="list-group-item list-group-item-action">
                        <i class="fas fa-calendar-check me-2"></i>Attendance
                    </a>
                    <!-- Future modules will be added here -->
                    <!--
                    <a href="#" class="list-group-item list-group-item-action">
                        <i class="fas fa-comment-dots me-2"></i>Feedback
                    </a>
                    <a href="#" class="list-group-item list-group-item-action">
                        <i class="fas fa-bug me-2"></i>Issues
                    </a>
                    <a href="#" class="list-group-item list-group-item-action">
                        <i class="fas fa-exchange-alt me-2"></i>Responses & Actions
                    </a>
                    <a href="#" class="list-group-item list-group-item-action">
                        <i class="fas fa-cogs me-2"></i>Automation
                    </a>
                    <a href="#" class="list-group-item list-group-item-action">
                        <i class="fas fa-map-marker-alt me-2"></i>Geofencing
                    </a>
                    <a href="#" class="list-group-item list-group-item-action">
                        <i class="fas fa-chart-bar me-2"></i>Reports
                    </a>
                    <a href="#" class="list-group-item list-group-item-action">
                        <i class="fas fa-user-cog me-2"></i>User Management
                    </a>
                    -->
                </div>
                <div class="mt-auto">
                    <div class="dropdown mx-3 mb-4">
                        <a class="dropdown-toggle d-flex align-items-center text-white text-decoration-none dropdown-toggle-split" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <div class="avatar me-2">
                                <img src="https://ui-avatars.com/api/?name={{ Auth::user()->name ?? 'User' }}&size=40&background=random" alt="{{ Auth::user()->name ?? 'User' }}" class="rounded-circle">
                            </div>
                            <div>
                                <small class="text-muted">{{ Auth::user()->name ?? 'Guest' }}</small>
                                <div class="fw-bold">{{ Auth::user()->email ?? '' }}</div>
                            </div>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end p-2">
                            <li><a class="dropdown-item" href="{{ route('logout') }}"
                                   onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                    <i class="fas fa-sign-out-alt me-2 text-danger"></i>Logout
                                </a>
                                <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                    @csrf
                                </form>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
            <!-- /#sidebar-wrapper -->

            <!-- Page Content -->
            <div id="page-content-wrapper">
                <nav class="navbar navbar-expand-lg navbar-dark bg-primary border-bottom px-4 py-3">
                    <div class="d-flex align-items-center">
                        <button class="btn btn-light me-3" id="menu-toggle"><i class="fas fa-bars"></i></button>
                        <h2 class="fs-4 m-0 text-white">{{ $title ?? 'Legislative Management System' }}</h2>
                    </div>
                    <div class="ms-auto">
                        @auth
                            <div class="dropdown">
                                <a class="dropdown-toggle d-flex align-items-center text-white text-decoration-none" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                    <div class="avatar me-2">
                                        <img src="https://ui-avatars.com/api/?name={{ Auth::user()->name }}&size=32&background=random" alt="{{ Auth::user()->name }}" class="rounded-circle">
                                    </div>
                                    <div>
                                        <small class="text-muted">{{ Auth::user()->name }}</small>
                                    </div>
                                </a>
                                <ul class="dropdown-menu dropdown-menu-end p-2">
                                    <li><a class="dropdown-item" href="{{ route('logout') }}"
                                           onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                                        <i class="fas fa-sign-out-alt me-2 text-danger"></i>Logout
                                    </a>
                                    <form id="logout-form" action="{{ route('logout') }}" method="POST" class="d-none">
                                        @csrf
                                    </form>
                                </ul>
                            </div>
                        @endauth
                    </div>
                </nav>

                <div class="container-fluid px-4 py-3">
                    @if (session('status'))
                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                            {{ session('status') }}
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                            <strong>Whoops!</strong> Something went wrong.
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </div>
            <!-- /#page-content-wrapper -->
        </div>
        <!-- /#wrapper -->

        <footer class="bg-white border-top mt-auto py-3">
            <div class="container-fluid text-center">
                <span class="text-muted">&copy; {{ now()->year }} Legislative Management System. All rights reserved.</span>
            </div>
        </footer>

        <script>
            document.addEventListener('DOMContentLoaded', function() {
                const menuToggle = document.getElementById('menu-toggle');
                const sidebarWrapper = document.getElementById('sidebar-wrapper');
                const pageContentWrapper = document.getElementById('page-content-wrapper');

                menuToggle.addEventListener('click', function() {
                    sidebarWrapper.classList.toggle('active');
                    pageContentWrapper.classList.toggle('active');
                });

                // Close sidebar when clicking outside on mobile
                document.addEventListener('click', function(event) {
                    const isClickInsideSidebar = sidebarWrapper.contains(event.target);
                    const isClickOnMenuToggle = menuToggle.contains(event.target);

                    if (!isClickInsideSidebar && !isClickOnMenuToggle && window.innerWidth < 768) {
                        sidebarWrapper.classList.remove('active');
                        pageContentWrapper.classList.remove('active');
                    }
                });

                // Handle window resize
                window.addEventListener('resize', function() {
                    if (window.innerWidth >= 768) {
                        // On desktop/larger screens, ensure sidebar is visible
                        sidebarWrapper.classList.remove('active');
                        pageContentWrapper.classList.remove('active');
                    } else {
                        // On mobile, we keep the current state (sidebar can be open or closed)
                        // The CSS media query will handle the default hidden state on load
                        // but we don't want to force it closed if the user intentionally opened it
                    }
                });

                // Bootstrap tooltip initialization
                const tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
                const tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
                    return new bootstrap.Tooltip(tooltipTriggerEl)
                })

                // Bootstrap popover initialization
                const popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'))
                const popoverList = popoverTriggerList.map(function (popoverTriggerEl) {
                    return new bootstrap.Popover(popoverTriggerEl)
                })
            });
        </script>
        @stack('scripts')
    </body>
</html>