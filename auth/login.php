<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';

if (isLoggedIn()) {
    header('Location: ' . BASE_PATH . '/' . currentRole() . '/dashboard.php');
    exit;
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email']    ?? '');
    $password = $_POST['password']      ?? '';

    if ($email === '' || $password === '') {
        $error = 'Please fill in both fields.';
    } else {
        $db   = getDB();
        $stmt = $db->prepare('SELECT * FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);

            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name']    = $user['name'];
            $_SESSION['email']   = $user['email'];
            $_SESSION['role']    = $user['role'];

            setFlash('success', 'Welcome back, ' . $user['name'] . '!');

            if ($user['role'] === 'admin') {
                header('Location: ' . BASE_PATH . '/admin/dashboard.php');
            } else {
                header('Location: ' . BASE_PATH . '/user/dashboard.php');
            }
            exit;
        } else {
            $error = 'Invalid email or password.';
        }
    }
}

$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login — HashGuard</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-dark: #0f172a;
            --card-bg: #1e293b;
            --accent: #10b981;
            --accent-glow: rgba(16, 185, 129, 0.3);
            --danger: #ef4444;
            --text-main: #f1f5f9;
            --text-muted: #94a3b8;
            --border: #334155;
            --input-bg: #0f172a;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { 
            font-family: 'Inter', sans-serif; 
            background: radial-gradient(circle at top right, #1e293b, #0f172a);
            color: var(--text-main);
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            overflow: hidden;
        }

        .auth-wrapper {
            width: 100%;
            max-width: 420px;
            padding: 20px;
            animation: fadeIn 0.6s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .auth-brand {
            text-align: center;
            margin-bottom: 2rem;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
        }

        .brand-icon { font-size: 3rem; text-shadow: 0 0 20px var(--accent-glow); }
        .brand-name { font-size: 1.8rem; font-weight: 700; color: var(--accent); letter-spacing: -1px; }

        .auth-card {
            background: var(--card-bg);
            padding: 2.5rem;
            border-radius: 20px;
            border: 1px solid var(--border);
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.5);
        }

        h1 { font-size: 1.5rem; margin-bottom: 0.5rem; text-align: center; }
        .auth-subtitle { color: var(--text-muted); text-align: center; margin-bottom: 2rem; font-size: 0.9rem; }

        .form-group { margin-bottom: 1.5rem; }
        label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.5rem; color: var(--text-muted); }

        input {
            width: 100%;
            padding: 12px 16px;
            background: var(--input-bg);
            border: 1px solid var(--border);
            border-radius: 8px;
            color: var(--text-main);
            font-size: 1rem;
            transition: all 0.2s;
        }

        input:focus {
            outline: none;
            border-color: var(--accent);
            box-shadow: 0 0 0 4px var(--accent-glow);
        }

        .input-wrap { position: relative; }
        .toggle-pw {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: var(--text-muted);
            cursor: pointer;
            font-size: 1.2rem;
        }

        .btn-primary {
            width: 100%;
            padding: 12px;
            background: var(--accent);
            color: #fff;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: 0.2s;
            margin-top: 1rem;
        }

        .btn-primary:hover { background: #059669; transform: translateY(-1px); }

        .auth-switch { text-align: center; margin-top: 1.5rem; font-size: 0.9rem; color: var(--text-muted); }
        .auth-switch a { color: var(--accent); text-decoration: none; font-weight: 600; }
        .auth-switch a:hover { text-decoration: underline; }

        .alert {
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            font-size: 0.85rem;
            border-left: 4px solid;
        }
        .alert-success { background: rgba(16, 185, 129, 0.1); color: var(--accent); border-color: var(--accent); }
        .alert-error { background: rgba(239, 68, 68, 0.1); color: var(--danger); border-color: var(--danger); }

        .demo-box {
            margin-top: 2rem;
            padding: 1rem;
            background: rgba(15, 23, 42, 0.5);
            border-radius: 8px;
            font-size: 0.75rem;
            color: var(--text-muted);
            border: 1px dashed var(--border);
        }
        .demo-title { font-weight: 700; color: var(--accent); margin-bottom: 4px; text-transform: uppercase; }
    </style>
</head>
<body>

<div class="auth-wrapper">
    <div class="auth-brand">
        <span class="brand-icon">🔐</span>
        <span class="brand-name">LOGIN</span>
    </div>

    <div class="auth-card">
        <h1>Welcome Back</h1>
        <p class="auth-subtitle">Enter your credentials to access the vault.</p>

        <?php if ($flash): ?>
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>">
                <?= htmlspecialchars($flash['message']) ?>
            </div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST" action="" novalidate>
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email"
                       value="<?= htmlspecialchars($email) ?>"
                       placeholder="admin@hashguard.com" required autofocus>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <div class="input-wrap">
                    <input type="password" id="password" name="password" placeholder="••••••••" required>
                    <button type="button" class="toggle-pw" id="togglePw">👁</button>
                </div>
            </div>

            <button type="submit" class="btn-primary">Sign In to Dashboard</button>
        </form>

        <p class="auth-switch">New to the platform? <a href="/hashguard/auth/register.php">Create Account</a></p>

        <div class="demo-box">
            <p class="demo-title">Debug Credentials</p>
            <p><strong>Admin:</strong> admin@hashguard.com / <em>Admin@1234</em></p>
        </div>
    </div>
</div>

<script>
    // Password Toggle Logic
    document.getElementById('togglePw').addEventListener('click', function() {
        const pwInput = document.getElementById('password');
        if (pwInput.type === 'password') {
            pwInput.type = 'text';
            this.textContent = '🔒';
        } else {
            pwInput.type = 'password';
            this.textContent = '👁';
        }
    });
</script>
</body>
</html>