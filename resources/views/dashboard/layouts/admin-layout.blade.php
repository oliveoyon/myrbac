<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title')</title>
    <link href="https://fonts.maateen.me/solaiman-lipi/font.css" rel="stylesheet">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome for Icons -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('dashboard/css/style.css') }}">
    <style>
        .notification-link {
            position: relative;
        }

        .notification-badge {
            display: inline-flex;
            min-width: 18px;
            height: 18px;
            align-items: center;
            justify-content: center;
            padding: 0 5px;
            border-radius: 999px;
            background: #dc3545;
            color: #fff;
            font-size: 11px;
            font-weight: 800;
            line-height: 1;
        }

        .topbar-notification {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 34px;
            height: 34px;
            margin-right: 8px;
            border: 1px solid #d7e6dd;
            border-radius: 8px;
            color: #285d49;
            background: #f3faf6;
            text-decoration: none;
            position: relative;
        }

        .topbar-notification .notification-badge {
            position: absolute;
            top: -6px;
            right: -6px;
        }

        .dashboard-search-loader {
            display: none;
            position: fixed;
            inset: 0;
            z-index: 9999;
            align-items: center;
            justify-content: center;
            background: rgba(248, 250, 252, .82);
            backdrop-filter: blur(2px);
        }

        .dashboard-search-loader-box {
            width: min(360px, calc(100vw - 32px));
            padding: 22px;
            border: 1px solid #d8e5df;
            border-radius: 8px;
            background: #fff;
            text-align: center;
            box-shadow: 0 18px 45px rgba(16, 24, 40, .14);
        }

        .dashboard-search-loader-spinner {
            width: 44px;
            height: 44px;
            margin: 0 auto 12px;
            border: 4px solid #e8f5ee;
            border-top-color: #c30f08;
            border-radius: 999px;
            animation: dashboardSearchSpin .8s linear infinite;
        }

        @keyframes dashboardSearchSpin {
            to { transform: rotate(360deg); }
        }
    </style>
    @stack('styles')

</head>

<body>
    <!-- Overlay for Mobile -->
    <div id="overlay"></div>

    <!-- Sidebar -->
    <aside class="sidebar app-sidebar" id="sidebar" aria-label="Main navigation">
        <div class="logo">
            <img class="sidebar-brand-logo" src="{{ asset('logo/giz-logo.png') }}" alt="GIZ">
        </div>
        @can('Search Dashboard Reports')
        <form action="{{ route('dashboard.search') }}" method="POST" class="search-form" id="dashboardSearchForm">
            @csrf
            <input type="text" name="query" placeholder="Central ID..." required>
            <button type="submit" aria-label="Search"><i class="fas fa-search"></i></button>
        </form>
        @endcan
        <ul class="sidebar-nav">
            @can('Admin Dashboard')
            <li><a class="nav-link" href="{{ route('dashboard.index') }}"><i class="fas fa-tachometer-alt"></i><span class="nav-text">Dashboard</span></a></li>
            @endcan
            @can('View Dashboard 2')
            <li><a class="nav-link" href="{{ route('dashboard.two') }}"><i class="fas fa-chart-pie"></i><span class="nav-text">Dashboard 2</span></a></li>
            @endcan
            @can('View ToDo List')
            <li><a class="nav-link" href="{{ route('todos.index') }}"><i class="fas fa-list-check"></i><span class="nav-text">ToDo List</span></a></li>
            @endcan
            @can('View Case Messages')
            @php
                $caseMessageUnreadCount = \App\Models\CaseMessage::where('receiver_id', auth()->id())->whereNull('read_at')->count();
            @endphp
            <li>
                <a class="nav-link notification-link" href="{{ route('case-messages.index') }}">
                    <i class="fas fa-bell"></i><span class="nav-text">Case Messages</span>
                    @if ($caseMessageUnreadCount)
                        <span class="notification-badge">{{ $caseMessageUnreadCount }}</span>
                    @endif
                </a>
            </li>
            @endcan
        
            @canany(['View Districts', 'View PNGOs', 'View Courts', 'View Acts', 'View System Settings'])
            <li class="has-submenu">
                <a class="nav-link submenu-toggle" href="#" aria-expanded="false"><i class="fas fa-cogs"></i><span class="nav-text">General Settings</span><i class="fas fa-chevron-down menu-chevron"></i></a>
                <ul class="submenu">
                    @can('View Districts')
                    <li><a class="nav-link nav-sublink" href="{{ route('dashboard.districts') }}"><i class="fas fa-map-marker-alt"></i><span class="nav-text">District Management</span></a></li>
                    @endcan
                    @can('View PNGOs')
                    <li><a class="nav-link nav-sublink" href="{{ route('dashboard.pngos') }}"><i class="fas fa-handshake"></i><span class="nav-text">PNGOs Management</span></a></li>
                    @endcan
                    @can('View Acts')
                    <li><a class="nav-link nav-sublink" href="{{ route('acts.index') }}"><i class="fas fa-book"></i><span class="nav-text">Act Management</span></a></li>
                    @endcan
                    @can('View Courts')
                    <li><a class="nav-link nav-sublink" href="{{ route('dashboard.courts') }}"><i class="fas fa-gavel"></i><span class="nav-text">Court Management</span></a></li>
                    @endcan
                    @can('View System Settings')
                    <li><a class="nav-link nav-sublink" href="{{ route('system-settings.index') }}"><i class="fas fa-sliders-h"></i><span class="nav-text">System Settings</span></a></li>
                    @endcan
                </ul>
            </li>
            @endcanany
        
            @canany(['View Categories', 'View Roles', 'View Permissions', 'Manage Role Permissions', 'View Users'])
            <li class="has-submenu">
                <a class="nav-link submenu-toggle" href="#" aria-expanded="false"><i class="fas fa-user-shield"></i><span class="nav-text">Roles & Permissions</span><i class="fas fa-chevron-down menu-chevron"></i></a>
                <ul class="submenu">
                    @can('View Categories')
                    <li><a class="nav-link nav-sublink" href="{{ route('dashboard.categories') }}"><i class="fas fa-tags"></i><span class="nav-text">Manage Category</span></a></li>
                    @endcan
                    @can('View Roles')
                    <li><a class="nav-link nav-sublink" href="{{ route('dashboard.roles') }}"><i class="fas fa-user-tag"></i><span class="nav-text">Manage Roles</span></a></li>
                    @endcan
                    @can('View Permissions')
                    <li><a class="nav-link nav-sublink" href="{{ route('permissions.list') }}"><i class="fas fa-key"></i><span class="nav-text">Manage Permissions</span></a></li>
                    @endcan
                    @can('Manage Role Permissions')
                    <li><a class="nav-link nav-sublink" href="{{ route('roles.permissions') }}"><i class="fas fa-users-cog"></i><span class="nav-text">Assign Roles & Permissions</span></a></li>
                    @endcan
                    @can('View Users')
                    <li><a class="nav-link nav-sublink" href="{{ route('users.index') }}"><i class="fas fa-user"></i><span class="nav-text">Users</span></a></li>
                    @endcan
                </ul>
            </li>
            @endcanany

            @canany(['View Case Summary Form', 'View Case Summary Management', 'View CMIS Dashboard'])
            <li class="has-submenu">
                <a class="nav-link submenu-toggle" href="#" aria-expanded="false"><i class="fas fa-folder-open"></i><span class="nav-text">Case Management</span><i class="fas fa-chevron-down menu-chevron"></i></a>
                <ul class="submenu">
                    @can('View Case Summary Form')
                    <li><a class="nav-link nav-sublink" href="{{ route('case-summaries.create') }}"><i class="fas fa-file-alt"></i><span class="nav-text">Case Summary Form</span></a></li>
                    @endcan
                    @can('View CMIS Dashboard')
                    <li><a class="nav-link nav-sublink" href="{{ route('case-summaries.dashboard') }}"><i class="fas fa-chart-column"></i><span class="nav-text">CMIS Dashboard</span></a></li>
                    @endcan
                    @can('View Case Summary Management')
                    <li><a class="nav-link nav-sublink" href="{{ route('case-summaries.index') }}"><i class="fas fa-table-list"></i><span class="nav-text">Case Summary Management</span></a></li>
                    @endcan
                </ul>
            </li>
            @endcanany

            @php
                $canShowCentralIdForm = auth()->user()->can('View Formal Cases Form') && auth()->user()->can('Create Formal Case');
                $canShowLsidRegister = auth()->user()->can('View LSID Register') && auth()->user()->can('Create LSID Register');
                $canShowLsidManagement = auth()->user()->can('View LSID Management');
                $canShowFormalCaseImport = auth()->user()->can('View Formal Case Import Page') && auth()->user()->can('Import Formal Cases');
                $canShowLsidImport = auth()->user()->can('View LSID Import Page') && auth()->user()->can('Import LSID Registers');
                $canShowEndorsedResults = auth()->user()->can('View Endorsed Result Documents');
                $canShowPlcForm = auth()->user()->can('View Formal Cases Form');
                $canShowCentralIdMenu = $canShowCentralIdForm || $canShowPlcForm || $canShowLsidRegister || $canShowLsidManagement || $canShowFormalCaseImport || $canShowLsidImport || $canShowEndorsedResults;
            @endphp
            @if($canShowCentralIdMenu)
            <li class="has-submenu">
                <a class="nav-link submenu-toggle" href="#" aria-expanded="false"><i class="fas fa-cogs"></i><span class="nav-text">Manage Central ID</span><i class="fas fa-chevron-down menu-chevron"></i></a>
                <ul class="submenu">
                    @if($canShowCentralIdForm)
                    <li><a class="nav-link nav-sublink" href="{{ route('form.index') }}"><i class="fas fa-database"></i><span class="nav-text">Central ID Form</span></a></li>
                    @endif
                    @if($canShowPlcForm)
                    <li><a class="nav-link nav-sublink" href="{{ route('plc.form') }}"><i class="fas fa-scale-balanced"></i><span class="nav-text">Paralegal Aid Clinic</span></a></li>
                    @endif
                    @if($canShowLsidRegister)
                    <li><a class="nav-link nav-sublink" href="{{ route('lsid-register.index') }}"><i class="fas fa-info-circle"></i><span class="nav-text">LSID Register</span></a></li>
                    @endif
                    @if($canShowLsidManagement)
                    <li><a class="nav-link nav-sublink" href="{{ route('lsid-register.manage') }}"><i class="fas fa-table-list"></i><span class="nav-text">LSID Management</span></a></li>
                    @endif
                    @if($canShowFormalCaseImport)
                    <li><a class="nav-link nav-sublink" href="{{ route('import.view') }}"><i class="fas fa-database"></i><span class="nav-text">Bulk Central ID</span></a></li>
                    @endif
                    @if($canShowLsidImport)
                    <li><a class="nav-link nav-sublink" href="{{ route('lsid-register.import.view') }}"><i class="fas fa-file-import"></i><span class="nav-text">Bulk LSID Register</span></a></li>
                    @endif
                    @if($canShowEndorsedResults)
                    <li><a class="nav-link nav-sublink" href="{{ route('endorsed-documents.index') }}"><i class="fas fa-file-signature"></i><span class="nav-text">Endorsed Results</span></a></li>
                    @endif
                </ul>
            </li>
            @endif

            @canany(['View Case List Report', 'View Intervention Report Page', 'View LSID Report', 'View District Summary Report', 'View PNGO Summary Report', 'View Institution Wise Report', 'View District Institution Report', 'View Project Achievement Report', 'Export Formal Cases'])
            <li class="has-submenu">
                <a class="nav-link submenu-toggle" href="#" aria-expanded="false"><i class="fas fa-file-alt"></i><span class="nav-text">Reports & Analytics</span><i class="fas fa-chevron-down menu-chevron"></i></a>
                <ul class="submenu">
                    @can('View Case List Report')
                    <li><a class="nav-link nav-sublink" href="{{ route('case_list') }}"><i class="fas fa-chart-bar"></i><span class="nav-text">Case List</span></a></li>
                    @endcan
                    @can('View Intervention Report Page')
                    <li><a class="nav-link nav-sublink" href="{{ route('customReport') }}"><i class="fas fa-chart-bar"></i><span class="nav-text">Intervention Report</span></a></li>
                    @endcan
                    @can('View LSID Report')
                    <li><a class="nav-link nav-sublink" href="{{ route('lsid-register.report') }}"><i class="fas fa-clipboard-list"></i><span class="nav-text">LSID Report</span></a></li>
                    @endcan
                    @can('View District Summary Report')
                    <li><a class="nav-link nav-sublink" href="{{ route('district.summery') }}"><i class="fas fa-user-clock"></i><span class="nav-text">District Summery</span></a></li>
                    @endcan
                    @can('View PNGO Summary Report')
                    <li><a class="nav-link nav-sublink" href="{{ route('pngo.summery') }}"><i class="fas fa-lock"></i><span class="nav-text">PNGO Summery</span></a></li>
                    @endcan
                    @can('View Institution Wise Report')
                    <li><a class="nav-link nav-sublink" href="{{ route('institution.wise.report') }}"><i class="fas fa-building"></i><span class="nav-text">Institution Wise Report</span></a></li>
                    @endcan
                    @can('View District Institution Report')
                    <li><a class="nav-link nav-sublink" href="{{ route('district.institution.report') }}"><i class="fas fa-table-cells-large"></i><span class="nav-text">District Institution Report</span></a></li>
                    @endcan
                    @can('View Project Achievement Report')
                    <li><a class="nav-link nav-sublink" href="{{ route('project.achievement.report') }}"><i class="fas fa-file-signature"></i><span class="nav-text">Achievement Report</span></a></li>
                    @endcan
                    @can('Export Formal Cases')
                    <li><a class="nav-link nav-sublink" href="{{ route('formal.cases.export') }}"><i class="fa fa-download"></i><span class="nav-text">Export Excel</span></a></li>
                    @endcan

                </ul>
            </li>
            @endcanany
        
            <!-- <li><a href="#"><i class="fas fa-bell"></i> Notifications</a></li>
        
            <li class="has-submenu">
                <a href="#"><i class="fas fa-wrench"></i> System Settings</a>
                <ul class="submenu">
                    <li><a href="#"><i class="fas fa-cog"></i> Application Settings</a></li>
                    <li><a href="#"><i class="fas fa-user-lock"></i> Security Settings</a></li>
                </ul>
            </li> -->
    
            <!-- Logout Menu Option for Authenticated Users -->
            @auth
            <li>
                <a class="nav-link" href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                    <i class="fas fa-sign-out-alt"></i><span class="nav-text">Logout</span>
                </a>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                    @csrf
                </form>
            </li>
            @endauth
        </ul>
    </aside>
    
    

    <header class="header app-header">
        <div class="header-left">
            <button id="sidebarToggle" aria-label="Toggle navigation"><i class="fas fa-bars"></i></button>
            <div class="page-title">@yield('title')</div>
        </div>
        <div class="profile-menu">
            @can('View Case Messages')
            @php
                $topbarCaseMessageUnreadCount = $caseMessageUnreadCount ?? \App\Models\CaseMessage::where('receiver_id', auth()->id())->whereNull('read_at')->count();
            @endphp
            <a href="{{ route('case-messages.index') }}" class="topbar-notification" title="Case message notifications">
                <i class="fas fa-bell"></i>
                @if ($topbarCaseMessageUnreadCount)
                    <span class="notification-badge">{{ $topbarCaseMessageUnreadCount }}</span>
                @endif
            </a>
            @endcan
            <button class="profile-button">
                <i class="fas fa-user"></i> {{ Auth::user()->full_name ?: Auth::user()->name }}
            </button>
            <div class="dropdown-menu">
                <a href="{{ route('users.my-profile') }}"><i class="fas fa-user"></i> My Profile</a>
                <a href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
                <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">
                    @csrf
                </form>
            </div>
        </div>
    </header>
    
    

    <!-- Content -->
    <main class="content app-content" id="content">

        @yield('content')
        <div id="loader-overlay">
            <div id="loader"></div>
        </div>

        <div class="dashboard-search-loader" id="dashboardSearchLoader">
            <div class="dashboard-search-loader-box">
                <div class="dashboard-search-loader-spinner"></div>
                <strong>Searching case records</strong>
                <div class="text-muted small mt-1">Please keep this page open.</div>
            </div>
        </div>

    </main>
    <!-- Bootstrap JS & jQuery (optional) -->
    {{-- <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script> <!-- Bootstrap Bundle --> --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script> <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script> <!-- SweetAlert2 -->
    <script src="{{ asset('dashboard/js/custom.js') }}"></script> <!-- Your custom JS file -->

    @stack('scripts')
    <script>
        function hideDashboardSearchLoader() {
            const loader = document.getElementById('dashboardSearchLoader');
            if (loader) {
                loader.style.display = 'none';
            }
        }

        window.addEventListener('pageshow', hideDashboardSearchLoader);

        document.getElementById('dashboardSearchForm')?.addEventListener('submit', function () {
            const loader = document.getElementById('dashboardSearchLoader');
            if (loader) {
                loader.style.display = 'flex';
            }
        });
    </script>
    <script>
        // Pie Chart
        const pieCtx = document.getElementById('pieChart').getContext('2d');
        new Chart(pieCtx, {
            type: 'pie',
            data: {
                labels: ['Completed', 'Pending', 'In Progress'],
                datasets: [{
                    data: [152, 104, 45],
                    backgroundColor: ['#28a745', '#ffc107', '#17a2b8'],
                }]
            }
        });

        // Bar Chart
        const barCtx = document.getElementById('barChart').getContext('2d');
        new Chart(barCtx, {
            type: 'bar',
            data: {
                labels: ['January', 'February', 'March', 'April', 'May'],
                datasets: [{
                    label: 'Interventions',
                    data: [30, 45, 60, 50, 80],
                    backgroundColor: '#007bff',
                }]
            }
        });
    </script>
    
</body>

</html>
