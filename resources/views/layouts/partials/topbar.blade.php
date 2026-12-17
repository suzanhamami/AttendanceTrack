<header class="app-topbar">
    <div class="d-flex align-items-center gap-3">
        <button type="button" class="btn btn-outline-secondary btn-sm d-lg-none" id="sidebarToggle">
            <i class="bi bi-list fs-5"></i>
        </button>
        <h6 class="mb-0 fw-bold text-dark">
            @yield('page-title', 'AttendanceTrack Dashboard')
        </h6>
    </div>

    @auth
        <div class="d-flex align-items-center gap-3">
            <div class="d-flex align-items-center gap-2">
                <span class="user-avatar">
                    {{ strtoupper(substr(Auth::user()->full_name ?? 'U', 0, 1)) }}
                </span>
                <div class="d-none d-sm-block lh-sm">
                    <div class="fw-semibold small text-dark">{{ Auth::user()->full_name }}</div>
                    <span class="badge bg-primary-subtle text-primary text-uppercase" style="font-size: 0.68rem;">
                        {{ session('user_role', Auth::user()->role->role_name ?? 'User') }}
                    </span>
                </div>
            </div>

            <form action="{{ route('logout') }}" method="POST" class="m-0">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-box-arrow-right me-1"></i> Logout
                </button>
            </form>
        </div>
    @endauth
</header>