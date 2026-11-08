<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Login - AttendanceTrack</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
      body { background:#f5f7fb; min-height:100vh; display:flex; align-items:center; justify-content:center; }
      .login-card { width:100%; max-width:410px; border:0; border-radius:14px; box-shadow:0 10px 35px rgba(26,58,95,.10); }
      .brand { background:#1767b2; color:white; border-radius:14px 14px 0 0; padding:18px; font-weight:700; text-align:center; }
    </style>
</head>
<body>
    <div class="card login-card">
        <div class="brand">AttendanceTrack System</div>
        <div class="card-body p-4">
            <h5 class="text-center mb-4">Sign in to your account</h5>

            @if($errors->any())
                <div class="alert alert-danger" role="alert">
                    @foreach($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            @endif

@env('local')
<div class="alert alert-info mb-3">
    <h6 class="fw-bold">Test Accounts</h6>

    <p class="mb-2">
        <strong>Manager</strong><br>
        Username: manager<br>
        Password: 12345678<br>
        <small>Full management access</small>
    </p>

    <hr>

    <p class="mb-0">
        <strong>Employee</strong><br>
        Username: employee<br>
        Password: 12345678<br>
        <small>Can view, add and edit — cannot delete</small>
    </p>
</div>
@endenv

            <form method="POST" action="{{ route('login.post') }}">
                @csrf
                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <input id="username" type="text" name="username" value="{{ old('username') }}"
                           class="form-control" autocomplete="username" required autofocus>
                </div>
                <div class="mb-3">
                    <label for="password" class="form-label">Password</label>
                    <input id="password" type="password" name="password" class="form-control"
                           autocomplete="current-password" required>
                </div>
                <button type="submit" class="btn btn-primary w-100">Sign in</button>
            </form>
        </div>
    </div>
</body>
</html>
