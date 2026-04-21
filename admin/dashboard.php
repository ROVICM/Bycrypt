<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/session.php';

requireAdmin();

$db = getDB();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $del_id = (int) $_POST['delete_id'];
    if ($del_id !== (int)$_SESSION['user_id']) {
        $db->prepare("DELETE FROM users WHERE id = ? AND role != 'admin'")->execute([$del_id]);
        setFlash('success', 'User removed successfully.');
    } else {
        setFlash('error', 'You cannot delete your own account.');
    }
    header('Location: ' . BASE_PATH . '/admin/dashboard.php');
    exit;
}

$total       = (int) $db->query('SELECT COUNT(*) FROM users')->fetchColumn();
$totalUsers  = (int) $db->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();
$totalAdmins = (int) $db->query("SELECT COUNT(*) FROM users WHERE role='admin'")->fetchColumn();
$users       = $db->query('SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC')->fetchAll();
$flash       = getFlash();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard — HashGuard</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;600;700&display=swap" rel="stylesheet">
    <style>
        :root {
            --bg-dark: #0f172a;
            --sidebar-bg: #1e293b;
            --card-bg: #1e293b;
            --accent: #10b981;
            --accent-hover: #059669;
            --danger: #ef4444;
            --text-main: #f1f5f9;
            --text-muted: #94a3b8;
            --border: #334155;
        }

        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { 
            font-family: 'Inter', sans-serif; 
            background-color: var(--bg-dark); 
            color: var(--text-main);
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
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
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-nav { flex-grow: 1; }
        .nav-item {
            display: flex;
            align-items: center;
            padding: 0.8rem 1rem;
            color: var(--text-muted);
            text-decoration: none;
            border-radius: 8px;
            margin-bottom: 0.5rem;
            transition: 0.2s;
        }
        .nav-item:hover, .nav-item.active {
            background: rgba(16, 185, 129, 0.1);
            color: var(--accent);
        }
        .nav-icon { margin-right: 12px; }

        /* Main Content */
        .main-content {
            margin-left: 260px;
            padding: 2.5rem;
            width: calc(100% - 260px);
        }

        .page-header {
            margin-bottom: 2rem;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .page-header h1 { font-size: 1.8rem; margin-bottom: 5px; }
        .page-sub { color: var(--text-muted); font-size: 0.95rem; }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }

        .stat-card {
            background: var(--card-bg);
            padding: 1.5rem;
            border-radius: 12px;
            border: 1px solid var(--border);
            display: flex;
            align-items: center;
            gap: 1.5rem;
        }

        .stat-icon {
            font-size: 2rem;
            background: rgba(16, 185, 129, 0.1);
            padding: 10px;
            border-radius: 10px;
        }

        .stat-num { display: block; font-size: 1.5rem; font-weight: 700; }
        .stat-label { color: var(--text-muted); font-size: 0.85rem; text-transform: uppercase; letter-spacing: 1px; }

        /* Table Card */
        .card {
            background: var(--card-bg);
            border-radius: 12px;
            border: 1px solid var(--border);
            overflow: hidden;
        }

        .card-header {
            padding: 1.5rem;
            border-bottom: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .table-wrap { overflow-x: auto; }
        table {
            width: 100%;
            border-collapse: collapse;
            text-align: left;
        }

        th {
            background: rgba(255,255,255,0.02);
            padding: 1rem 1.5rem;
            color: var(--text-muted);
            font-weight: 600;
            font-size: 0.85rem;
            text-transform: uppercase;
        }

        td {
            padding: 1rem 1.5rem;
            border-bottom: 1px solid var(--border);
            font-size: 0.95rem;
        }

        .user-cell { display: flex; align-items: center; gap: 12px; }
        .mini-avatar {
            width: 32px; height: 32px;
            background: var(--accent);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: bold;
            font-size: 0.8rem;
        }

        .role-badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.75rem;
            font-weight: 600;
        }
        .role-admin { background: rgba(16, 185, 129, 0.2); color: var(--accent); }
        .role-user { background: rgba(148, 163, 184, 0.2); color: var(--text-muted); }

        .btn-delete {
            background: transparent;
            border: 1px solid var(--danger);
            color: var(--danger);
            padding: 6px 12px;
            border-radius: 6px;
            cursor: pointer;
            transition: 0.2s;
        }
        .btn-delete:hover { background: var(--danger); color: white; }

        .alert {
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1.5rem;
            border-left: 4px solid transparent;
        }
        .alert-success { background: rgba(16, 185, 129, 0.1); color: var(--accent); border-color: var(--accent); }
        .alert-error { background: rgba(239, 68, 68, 0.1); color: var(--danger); border-color: var(--danger); }

        @media (max-width: 768px) {
            .sidebar { display: none; }
            .main-content { margin-left: 0; width: 100%; padding: 1rem; }
        }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-brand">
        <span>🔐 ADMIN</span>
    </div>
    <nav class="sidebar-nav">
        <a href="/hashguard/admin/dashboard.php" class="nav-item active">
            <span class="nav-icon">📊</span> Dashboard
        </a>
        <a href="/hashguard/user/dashboard.php" class="nav-item">
            <span class="nav-icon">🛡️</span> Security Guide
        </a>
    </nav>
    <div style="margin-top: auto; padding-top: 2rem; border-top: 1px solid var(--border);">
        <div class="user-cell" style="margin-bottom: 1rem;">
            <div class="mini-avatar"><?= strtoupper(substr($_SESSION['name'], 0, 1)) ?></div>
            <div>
                <div style="font-weight: 600; font-size: 0.9rem;"><?= htmlspecialchars($_SESSION['name']) ?></div>
                <div style="color: var(--text-muted); font-size: 0.75rem;">Administrator</div>
            </div>
        </div>
        <a href="/hashguard/auth/logout.php" class="nav-item" style="color: var(--danger);">
            <span class="nav-icon">🚪</span> Logout
        </a>
    </div>
</aside>

<main class="main-content">
    <header class="page-header">
        <div>
            <h1>System Overview</h1>
            <p class="page-sub">Welcome back, Admin. Here's what's happening today.</p>
        </div>
    </header>

    <?php if ($flash): ?>
        <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>">
            <?= htmlspecialchars($flash['message']) ?>
        </div>
    <?php endif; ?>

    <div class="stats-grid">
        <div class="stat-card">
            <div class="stat-icon">👥</div>
            <div class="stat-info">
                <span class="stat-label">Total Accounts</span>
                <span class="stat-num"><?= $total ?></span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">👤</div>
            <div class="stat-info">
                <span class="stat-label">Users</span>
                <span class="stat-num"><?= $totalUsers ?></span>
            </div>
        </div>
        <div class="stat-card">
            <div class="stat-icon">🛡️</div>
            <div class="stat-info">
                <span class="stat-label">Admins</span>
                <span class="stat-num"><?= $totalAdmins ?></span>
            </div>
        </div>
    </div>

    <section class="card">
        <div class="card-header">
            <h2 style="font-size: 1.2rem;">User Management</h2>
            <span style="font-size: 0.8rem; color: var(--text-muted); background: var(--border); padding: 4px 12px; border-radius: 20px;">
                <?= $total ?> Active
            </span>
        </div>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>User Details</th>
                        <th>Email Address</th>
                        <th>Role</th>
                        <th>Joined Date</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                    <tr>
                        <td><span style="color: var(--text-muted);">#<?= $u['id'] ?></span></td>
                        <td>
                            <div class="user-cell">
                                <span class="mini-avatar"><?= strtoupper(substr($u['name'],0,1)) ?></span>
                                <strong><?= htmlspecialchars($u['name']) ?></strong>
                            </div>
                        </td>
                        <td><?= htmlspecialchars($u['email']) ?></td>
                        <td><span class="role-badge role-<?= $u['role'] ?>"><?= ucfirst($u['role']) ?></span></td>
                        <td style="color: var(--text-muted);"><?= date('M j, Y', strtotime($u['created_at'])) ?></td>
                        <td>
                            <?php if ($u['id'] != $_SESSION['user_id'] && $u['role'] !== 'admin'): ?>
                            <form method="POST" style="display:inline" onsubmit="return confirm('Permanently delete this user?')">
                                <input type="hidden" name="delete_id" value="<?= $u['id'] ?>">
                                <button type="submit" class="btn-delete">Remove</button>
                            </form>
                            <?php else: ?>
                            <span style="color: var(--border);">Locked</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</main>

</body>
</html>