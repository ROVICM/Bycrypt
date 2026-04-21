<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';

requireLogin();

$isAdmin = (currentRole() === 'admin');
$flash   = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Security Guide — HashGuard</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Fira+Code:wght@400;500&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-dark: #0f172a;
            --sidebar-bg: #1e293b;
            --card-bg: #1e293b;
            --accent: #10b981;
            --accent-soft: rgba(16, 185, 129, 0.1);
            --danger: #ef4444;
            --text-main: #f1f5f9;
            --text-muted: #94a3b8;
            --border: #334155;
            --glass: rgba(30, 41, 59, 0.7);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { 
            font-family: 'Inter', sans-serif; 
            background-color: var(--bg-dark); 
            color: var(--text-main);
            display: flex;
            min-height: 100vh;
            line-height: 1.6;
        }

        /* Sidebar (Matching Admin Dashboard) */
        .sidebar {
            width: 260px;
            background: var(--sidebar-bg);
            border-right: 1px solid var(--border);
            display: flex;
            flex-direction: column;
            padding: 1.5rem;
            position: fixed;
            height: 100vh;
        }

        .sidebar-brand {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--accent);
            margin-bottom: 2.5rem;
            display: flex; align-items: center; gap: 10px;
        }

        .sidebar-nav { flex-grow: 1; }
        .nav-item {
            display: flex; align-items: center;
            padding: 0.8rem 1rem;
            color: var(--text-muted);
            text-decoration: none;
            border-radius: 8px;
            margin-bottom: 0.5rem;
            transition: 0.2s;
        }
        .nav-item:hover, .nav-item.active {
            background: var(--accent-soft);
            color: var(--accent);
        }
        .nav-icon { margin-right: 12px; }

        /* Main Layout */
        .main-content {
            margin-left: 260px;
            padding: 3rem;
            width: calc(100% - 260px);
            max-width: 1200px;
        }

        /* Hero Section */
        .guide-hero {
            background: linear-gradient(135deg, #064e3b 0%, #1e293b 100%);
            padding: 3rem;
            border-radius: 16px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 4rem;
            border: 1px solid var(--accent);
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
        }
        .guide-hero h2 { font-size: 2.2rem; margin-bottom: 1rem; color: #fff; }
        .guide-hero p { font-size: 1.1rem; color: #d1d5db; max-width: 600px; }
        .guide-hero-icon { font-size: 5rem; opacity: 0.5; }

        /* Sections */
        .guide-section { margin-bottom: 5rem; }
        .section-label { 
            color: var(--accent); 
            font-weight: 700; 
            text-transform: uppercase; 
            letter-spacing: 2px; 
            font-size: 0.8rem;
            margin-bottom: 0.5rem;
        }
        .section-title { font-size: 2rem; margin-bottom: 1.5rem; border-left: 4px solid var(--accent); padding-left: 1rem; }
        .section-intro { color: var(--text-muted); font-size: 1.1rem; margin-bottom: 2rem; }

        /* Grid Cards */
        .guide-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .guide-card {
            background: var(--card-bg);
            padding: 2rem;
            border-radius: 12px;
            border: 1px solid var(--border);
            transition: transform 0.3s;
        }
        .guide-card:hover { transform: translateY(-5px); border-color: var(--accent); }
        .gc-icon { font-size: 1.5rem; margin-bottom: 1rem; }
        .guide-card h3 { margin-bottom: 0.8rem; color: var(--accent); }

        /* Code Blocks */
        .code-block {
            background: #020617;
            padding: 1.5rem;
            border-radius: 10px;
            font-family: 'Fira Code', monospace;
            border: 1px solid var(--border);
            position: relative;
            margin: 1.5rem 0;
        }
        .code-label {
            position: absolute; top: -10px; right: 20px;
            background: var(--accent); color: #fff;
            font-size: 0.7rem; padding: 2px 10px; border-radius: 4px;
        }
        pre { color: #818cf8; overflow-x: auto; font-size: 0.9rem; }

        /* Algorithm Grid */
        .algo-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
        }
        .algo-card {
            padding: 1.5rem;
            border-radius: 12px;
            border: 1px solid var(--border);
            background: rgba(255,255,255,0.02);
        }
        .algo-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 4px;
            font-size: 0.7rem;
            font-weight: 700;
            margin-bottom: 1rem;
        }
        .danger { background: rgba(239, 68, 68, 0.2); color: var(--danger); }
        .success { background: var(--accent-soft); color: var(--accent); }

        .algo-card ul { list-style: none; margin-top: 1rem; }
        .algo-card li { font-size: 0.85rem; color: var(--text-muted); margin-bottom: 8px; display: flex; gap: 8px; }
        .algo-card li::before { content: "•"; color: var(--accent); }

        /* Best Practice List */
        .tips-list { display: flex; flex-direction: column; gap: 1rem; }
        .tip-item {
            background: var(--card-bg);
            padding: 1.5rem;
            border-radius: 10px;
            display: flex;
            gap: 1.5rem;
            align-items: center;
            border: 1px solid var(--border);
        }
        .tip-num {
            font-size: 1.5rem; font-weight: 800; color: var(--border);
        }
        .tip-item h4 { color: var(--accent); margin-bottom: 4px; }

        .info-box {
            background: var(--accent-soft);
            padding: 1.5rem;
            border-radius: 8px;
            border-left: 4px solid var(--accent);
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }

        @media (max-width: 768px) {
            .sidebar { display: none; }
            .main-content { margin-left: 0; width: 100%; padding: 1.5rem; }
            .guide-hero { flex-direction: column; text-align: center; }
        }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-brand">
        <span>🔐 USER</span>
    </div>
    <nav class="sidebar-nav">
        <?php if ($isAdmin): ?>
        <a href="/hashguard/admin/dashboard.php" class="nav-item">
            <span class="nav-icon">📊</span> Dashboard
        </a>
        <?php endif; ?>
        <a href="/hashguard/user/dashboard.php" class="nav-item active">
            <span class="nav-icon">📖</span> Security Guide
        </a>
    </nav>
    <div style="margin-top: auto; padding-top: 2rem; border-top: 1px solid var(--border);">
        <div class="su-name" style="font-weight: 600; color: var(--accent);"><?= htmlspecialchars($_SESSION['name']) ?></div>
        <div class="su-role" style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 1rem;"><?= ucfirst(currentRole()) ?></div>
        <a href="/hashguard/auth/logout.php" class="nav-item" style="color: var(--danger); padding-left: 0;">
            <span class="nav-icon">🚪</span> Logout
        </a>
    </div>
</aside>

<main class="main-content">
    <header class="page-header" style="margin-bottom: 2rem;">
        <h1>Security Knowledge Base</h1>
        <p class="page-sub">Mastering the art of cryptographic password storage.</p>
    </header>

    <?php if ($flash): ?>
        <div class="alert" style="padding: 1rem; background: var(--accent-soft); color: var(--accent); border-radius: 8px; margin-bottom: 2rem;">
            <?= htmlspecialchars($flash['message']) ?>
        </div>
    <?php endif; ?>

    <div class="guide-hero">
        <div class="guide-hero-text">
            <h2>The Standard of Security</h2>
            <p>Databases are targets. Hashing ensures that even if your data is stolen, your users' passwords remain unreadable and mathematically protected.</p>
        </div>
        <div class="guide-hero-icon">🛡️</div>
    </div>

    <section class="guide-section">
        <div class="section-label">Section 01</div>
        <h2 class="section-title">Fundamental Hashing</h2>
        <div class="guide-grid">
            <div class="guide-card">
                <div class="gc-icon">🔄</div>
                <h3>One-Way Traffic</h3>
                <p>Hash functions are irreversible. You can go from password to hash, but never from hash back to password.</p>
            </div>
            <div class="guide-card">
                <div class="gc-icon">📐</div>
                <h3>Fixed Fingerprint</h3>
                <p>Regardless of input size, the hash is always a fixed length. Perfect for database consistency.</p>
            </div>
            <div class="guide-card">
                <div class="gc-icon">🧪</div>
                <h3>Predictable</h3>
                <p>The same password always results in the same hash, allowing for seamless verification.</p>
            </div>
        </div>
        <div class="code-block">
            <div class="code-label">Bcrypt Visualized</div>
            <pre>Input: "password123" 
Result: $2y$12$R9h/cIPz0gi.URQHeNHypOTmDcQLNTGqDy...</pre>
        </div>
    </section>

    <section class="guide-section">
        <div class="section-label">Section 02</div>
        <h2 class="section-title">Implementation in PHP</h2>
        <p class="section-intro">Utilize high-level abstractions to handle complex cryptography safely.</p>
        <div class="guide-grid">
            <div class="guide-card" style="border-bottom: 4px solid var(--accent);">
                <div class="gc-icon">🔒</div>
                <h3>password_hash()</h3>
                <p>Always use <code>PASSWORD_BCRYPT</code> or <code>PASSWORD_ARGON2I</code>.</p>
            </div>
            <div class="guide-card" style="border-bottom: 4px solid var(--accent);">
                <div class="gc-icon">✅</div>
                <h3>password_verify()</h3>
                <p>Compares the input against the stored hash using timing-safe comparisons.</p>
            </div>
        </div>
        <div class="info-box">
            <span>💡</span>
            <div><strong>Developer Note:</strong> Never use MD5, SHA1, or SHA256 for passwords. They are too fast and easily cracked by modern GPUs.</div>
        </div>
    </section>

    <section class="guide-section">
        <div class="section-label">Section 03</div>
        <h2 class="section-title">Algorithm Comparison</h2>
        <div class="algo-grid">
            <div class="algo-card">
                <div class="algo-badge danger">Legacy / Unsafe</div>
                <h3>MD5 / SHA-1</h3>
                <ul>
                    <li>Extremely Fast</li>
                    <li>No Work Factor</li>
                    <li>Highly Vulnerable</li>
                </ul>
            </div>
            <div class="algo-card" style="border-color: var(--accent);">
                <div class="algo-badge success">Recommended</div>
                <h3>Bcrypt</h3>
                <ul>
                    <li>Industry Standard</li>
                    <li>Built-in Salting</li>
                    <li>Adaptive Cost</li>
                </ul>
            </div>
            <div class="algo-card" style="border-color: var(--accent);">
                <div class="algo-badge success">Modern Elite</div>
                <h3>Argon2id</h3>
                <ul>
                    <li>Winner of PHC</li>
                    <li>Memory-Hard</li>
                    <li>GPU Resistant</li>
                </ul>
            </div>
        </div>
    </section>

    <section class="guide-section">
        <div class="section-label">Section 04</div>
        <h2 class="section-title">Security Check-list</h2>
        <div class="tips-list">
            <div class="tip-item">
                <span class="tip-num">01</span>
                <div>
                    <h4>Zero Plain-Text Policy</h4>
                    <p>Never store, log, or transmit raw passwords.</p>
                </div>
            </div>
            <div class="tip-item">
                <span class="tip-num">02</span>
                <div>
                    <h4>Prepared Statements</h4>
                    <p>Use PDO parameters to prevent SQL Injection.</p>
                </div>
            </div>
            <div class="tip-item">
                <span class="tip-num">03</span>
                <div>
                    <h4>Session Management</h4>
                    <p>Regenerate session IDs upon every login.</p>
                </div>
            </div>
        </div>
    </section>
</main>

<script src="/hashguard/assets/js/dashboard.js"></script>
</body>
</html>