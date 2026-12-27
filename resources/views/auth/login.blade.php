<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In - AttendanceTrack</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            min-height: 100vh;
        }
        .login-card {
            border: none;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.35);
        }
        .login-brand {
            background: #0f172a;
            color: #ffffff;
            padding: 2rem 1.5rem;
            text-align: center;
        }
    </style>
</head>
<body class="d-flex align-items-center justify-content-center p-3">

<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-5 col-lg-4">
            <div class="card login-card">
                <div class="login-brand">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-3 bg-primary mb-2" style="width: 48px; height: 48px;">
                        <i class="bi bi-mortarboard-fill fs-4 text-white"></i>
                    </div>
                    <h4 class="fw-bold mb-1">AttendanceTrack</h4>
                    <small class="text-secondary">University Lecture &amp; Attendance Portal</small>
                </div>

                <div class="card-body p-4 bg-white">
                    @if(session('success'))
                        <div class="alert alert-success small">
                            <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="alert alert-danger small">
                            <ul class="mb-0 ps-3">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('login.post') }}" method="POST">
                        @csrf
                        <div class="mb-3">
                            <label for="username" class="form-label fw-semibold small">Username</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-person"></i></span>
                                <input type="text" name="username" id="username" class="form-control" value="{{ old('username') }}" placeholder="Enter your username" required autofocus>
                            </div>
                            @error('username')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="password" class="form-label fw-semibold small">Password</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light"><i class="bi bi-lock"></i></span>
                                <input type="password" name="password" id="password" class="form-control" placeholder="Enter your password" required>
                            </div>
                            @error('password')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                            Sign In <i class="bi bi-arrow-right ms-1"></i>
                        </button>
                    </form>

                    <div class="mt-4 p-3 bg-light rounded text-muted small">
                        <strong class="d-block mb-1 text-dark">Test Accounts (Password: <code>12345678</code>)</strong>
                        <div>System Admin: <code>admin</code> <span class="text-secondary">(All Blocks)</span></div>
                        <div>Courses Manager: <code>manager</code> <span class="text-secondary">(Block 2)</span></div>
                        <div>Courses Employee: <code>employee</code> <span class="text-secondary">(Block 2)</span></div>
                        <div>Student: <code>student</code> <span class="text-secondary">(Read-Only)</span></div>
                        <div>Block 3 Manager: <code>manager_m3</code> <span class="text-secondary">(403 Test)</span></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

</body>
</html>