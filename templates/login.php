<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Nurize Inventory</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Outfit', sans-serif;
            margin: 0;
            padding: 0;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #1e5128 0%, #4facfe 100%);
            background-size: 400% 400%;
            animation: gradientBG 15s ease infinite;
        }

        @keyframes gradientBG {
            0% {
                background-position: 0% 50%;
            }

            50% {
                background-position: 100% 50%;
            }

            100% {
                background-position: 0% 50%;
            }
        }

        .glass-card {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            border-radius: 24px;
            border: 1px solid rgba(255, 255, 255, 0.3);
            box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.37);
            padding: 3rem;
            width: 100%;
            max-width: 420px;
            position: relative;
            overflow: hidden;
        }

        .glass-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 6px;
            background: linear-gradient(90deg, #2D7A3E, #7FD957);
        }

        .logo-container {
            text-align: center;
            margin-bottom: 2rem;
            position: relative;
        }

        .logo-img {
            max-width: 150px;
            height: auto;
            border-radius: 12px;
            /* box-shadow: 0 4px 15px rgba(0,0,0,0.1); */
        }

        /* Form Styles */
        .form-floating>.form-control {
            border-radius: 12px;
            border: 1px solid #e0e0e0;
            background: rgba(255, 255, 255, 0.9);
        }

        .form-floating>.form-control:focus {
            border-color: #2D7A3E;
            box-shadow: 0 0 0 4px rgba(45, 122, 62, 0.1);
        }

        .btn-login {
            background: #2D7A3E;
            border: none;
            padding: 12px;
            font-weight: 600;
            font-size: 1.1rem;
            letter-spacing: 0.5px;
            border-radius: 12px;
            transition: all 0.3s ease;
            margin-top: 1rem;
            width: 100%;
        }

        .btn-login:hover {
            background: #236331;
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(45, 122, 62, 0.3);
        }

        .footer-text {
            text-align: center;
            margin-top: 2rem;
            color: rgba(0, 0, 0, 0.5);
            font-size: 0.85rem;
        }

        .alert-custom {
            border-radius: 12px;
            font-size: 0.9rem;
            margin-bottom: 1.5rem;
            border: none;
            background: #fee2e2;
            color: #991b1b;
            display: flex;
            align-items: center;
            gap: 10px;
        }
    </style>
</head>

<body>

    <div class="glass-card fade-in">
        <div class="logo-container">
            <img src="/assets/images/apss-logo.jpg" alt="APSS TradeSphere LLP" class="logo-img">
            <h4 class="mt-3 mb-0" style="color: #1e5128; font-weight: 700;">Welcome Back</h4>
            <p class="text-muted small">Sign in to access your inventory</p>
        </div>

        <?php if (isset($error)): ?>
            <div class="alert alert-custom p-3" role="alert">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor"
                    class="bi bi-exclamation-circle-fill" viewBox="0 0 16 16">
                    <path
                        d="M16 8A8 8 0 1 1 0 8a8 8 0 0 1 16 0zM8 4a.905.905 0 0 0-.9.995l.35 3.507a.552.552 0 0 0 1.1 0l.35-3.507A.905.905 0 0 0 8 4zm.002 6a1 1 0 1 0 0 2 1 1 0 0 0 0-2z" />
                </svg>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="index.php?action=login">
            <div class="form-floating mb-3">
                <input type="text" class="form-control" id="username" name="username" placeholder="Username" required
                    autofocus>
                <label for="username">Username</label>
            </div>
            <div class="form-floating mb-4">
                <input type="password" class="form-control" id="password" name="password" placeholder="Password"
                    required>
                <label for="password">Password</label>
            </div>

            <button type="submit" class="btn btn-primary btn-login">
                Sign In
            </button>
        </form>

        <div class="footer-text">
            &copy; <?= date('Y') ?> APSS TradeSphere LLP
        </div>
    </div>

</body>

</html>