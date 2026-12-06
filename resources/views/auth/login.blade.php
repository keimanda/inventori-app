<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#ffffff">
    <link rel="manifest" href="/manifest.json">
    <link rel="apple-touch-icon" href="/icons/icon-192.png">
    <title>Masuk - Stockify POS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            background: radial-gradient(circle at top right, #eff6ff 0%, #f6f8fb 48%, #f1f5f9 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            padding: 18px;
            color: #0f172a;
        }
        .login-card {
            width: 100%;
            max-width: 390px;
            background: #ffffff;
            border: 1px solid #e6ecf5;
            border-radius: 20px;
            padding: 32px 28px;
            box-shadow: 0 14px 40px rgba(15, 23, 42, 0.06);
        }
        .brand-mark {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: linear-gradient(135deg, #1a56db, #3b82f6);
            color: #fff;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 22px;
            box-shadow: 0 8px 20px rgba(26, 86, 219, 0.25);
            margin-bottom: 12px;
        }
        .form-control {
            border-radius: 10px;
            border-color: #dce3ee;
            padding: 10px 13px;
            font-size: 14px;
        }
        .form-control:focus {
            border-color: #1a56db;
            box-shadow: 0 0 0 3px rgba(26, 86, 219, 0.12);
        }
        .btn-primary {
            background: #1a56db;
            border-color: #1a56db;
            border-radius: 10px;
            padding: 10px;
            font-weight: 700;
        }
        .btn-primary:hover {
            background: #1546b5;
            border-color: #1546b5;
        }
    </style>
</head>
<body>
    <div class="login-card">
        <div class="text-center mb-4">
            <div class="brand-mark"><i class="bi bi-box-seam"></i></div>
            <h4 class="fw-bold mb-1" style="letter-spacing:-0.02em;">Stockify POS</h4>
            <p class="text-secondary small mb-0">Masuk ke akun Anda</p>
        </div>

        @if($errors->any())
            <div class="alert alert-danger py-2 px-3 small rounded-3">
                {{ $errors->first() }}
            </div>
        @endif

        <form method="POST" action="{{ route('login.post') }}">
            @csrf

            <div class="mb-3">
                <label for="email" class="form-label small fw-semibold">Email</label>
                <input type="email" id="email" name="email" class="form-control"
                       value="{{ old('email') }}" placeholder="Masukkan email" autocomplete="username" required autofocus>
            </div>

            <div class="mb-3">
                <label for="password" class="form-label small fw-semibold">Password</label>
                <div class="input-group">
                    <input type="password" id="password" name="password" class="form-control" placeholder="Masukkan password" autocomplete="current-password" required>
                    <button type="button" class="btn btn-outline-secondary" style="border-color:#dce3ee;border-radius:0 10px 10px 0;" id="togglePwd" aria-label="Tampilkan Password">
                        <i class="bi bi-eye" id="togglePwdIcon"></i>
                    </button>
                </div>
            </div>

            <div class="form-check mb-4">
                <input type="checkbox" name="remember" id="remember" class="form-check-input">
                <label for="remember" class="form-check-label small text-secondary">Ingat saya</label>
            </div>

            <button type="submit" class="btn btn-primary w-100">
                Masuk
            </button>
        </form>
    </div>

    <script>
        document.getElementById('togglePwd').addEventListener('click', () => {
            const input = document.getElementById('password');
            const icon = document.getElementById('togglePwdIcon');
            const isHidden = input.type === 'password';
            input.type = isHidden ? 'text' : 'password';
            icon.className = isHidden ? 'bi bi-eye-slash' : 'bi bi-eye';
        });
    </script>
</body>
</html>
