<?php
include 'config/db_connect.php';

// Check admin access
if (!isLoggedIn() || !hasRole('admin')) {
    redirect('login.php?role=admin');
}

// Get statistics
$stats = [
    'total_users' => $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn(),
    'total_properties' => $pdo->query("SELECT COUNT(*) FROM properties")->fetchColumn(),
    'total_renters' => $pdo->query("SELECT COUNT(*) FROM renters WHERE is_active = 1")->fetchColumn(),
    'unpaid_bills' => $pdo->query("SELECT COUNT(*) FROM bills WHERE paid = 0")->fetchColumn(),
    'pending_maintenance' => $pdo->query("SELECT COUNT(*) FROM maintenance_requests WHERE status IN ('pending', 'approved')")->fetchColumn(),
    'total_income' => $pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM bills WHERE paid = 1")->fetchColumn(),
];

// Get recent activities (combine data from multiple tables)
$recentUsers = $pdo->query("SELECT id, username, full_name, role, created_at FROM users ORDER BY id DESC LIMIT 5")->fetchAll();
$recentBills = $pdo->query("
    SELECT b.*, u.full_name 
    FROM bills b 
    JOIN renters r ON b.renter_id = r.id 
    JOIN users u ON r.user_id = u.id 
    ORDER BY b.created_at DESC LIMIT 5
")->fetchAll();

// Get monthly income data for chart (last 6 months)
$monthlyIncome = $pdo->query("
    SELECT 
        DATE_FORMAT(month_year, '%Y-%m') as month,
        SUM(total_amount) as total
    FROM bills 
    WHERE paid = 1 
    AND month_year >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY month_year
    ORDER BY month_year
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <style>
        .stat-card {
            border: none;
            border-radius: 15px;
            transition: all 0.3s ease;
            overflow: hidden;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            margin: 0;
        }
        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
            margin: 0;
        }
        .table-container {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
        }
        .nav-link.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 10px;
            color: white !important;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow">
        <div class="container">
            <span class="navbar-brand fw-bold">
                <i class="bi bi-shield-lock me-2"></i>Admin Panel
            </span>
            <div class="ms-auto d-flex align-items-center gap-3">
                <span class="text-light">
                    <i class="bi bi-person-circle"></i> <?= htmlspecialchars($_SESSION['full_name'] ?? 'Admin') ?>
                </span>
                <a href="logout.php" class="btn btn-danger btn-sm">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <?php displayFlashMessage(); ?>

        <!-- Statistics Cards -->
        <div class="row g-4 mb-4">
            <div class="col-md-3 col-6">
                <div class="card stat-card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="stat-label">Total Users</p>
                                <p class="stat-value"><?= number_format($stats['total_users']) ?></p>
                            </div>
                            <div class="stat-icon bg-primary bg-opacity-10 text-primary">
                                <i class="bi bi-people"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card stat-card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="stat-label">Properties</p>
                                <p class="stat-value"><?= number_format($stats['total_properties']) ?></p>
                            </div>
                            <div class="stat-icon bg-success bg-opacity-10 text-success">
                                <i class="bi bi-building"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card stat-card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="stat-label">Active Renters</p>
                                <p class="stat-value"><?= number_format($stats['total_renters']) ?></p>
                            </div>
                            <div class="stat-icon bg-info bg-opacity-10 text-info">
                                <i class="bi bi-person-check"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="card stat-card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="stat-label">Unpaid Bills</p>
                                <p class="stat-value">৳<?= number_format($stats['unpaid_bills'], 2) ?></p>
                            </div>
                            <div class="stat-icon bg-danger bg-opacity-10 text-danger">
                                <i class="bi bi-exclamation-triangle"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-6">
                <div class="card stat-card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="stat-label">Pending Maintenance</p>
                                <p class="stat-value"><?= number_format($stats['pending_maintenance']) ?></p>
                            </div>
                            <div class="stat-icon bg-warning bg-opacity-10 text-warning">
                                <i class="bi bi-tools"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card stat-card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start">
                            <div>
                                <p class="stat-label">Total Income</p>
                                <p class="stat-value">৳<?= number_format($stats['total_income'], 2) ?></p>
                            </div>
                            <div class="stat-icon bg-success bg-opacity-10 text-success">
                                <i class="bi bi-cash-stack"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Chart -->
            <div class="col-md-8">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-graph-up"></i> Monthly Income Trend</h5>
                    </div>
                    <div class="card-body">
                        <canvas id="incomeChart" height="200"></canvas>
                    </div>
                </div>
            </div>

            <!-- Recent Users -->
            <div class="col-md-4">
                <div class="card shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0"><i class="bi bi-person-plus"></i> Recent Users</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="list-group list-group-flush">
                            <?php foreach($recentUsers as $user): ?>
                                <div class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <div class="fw-bold"><?= htmlspecialchars($user['full_name'] ?? $user['username']) ?></div>
                                        <small class="text-muted"><?= $user['role'] ?></small>
                                    </div>
                                    <span class="badge bg-secondary"><?= date('M d', strtotime($user['created_at'])) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- All Users Table -->
        <div class="card shadow-sm mt-4">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0"><i class="bi bi-table"></i> All Users</h5>
                <span class="badge bg-primary"><?= $stats['total_users'] ?> total</span>
            </div>
            <div class="card-body table-container">
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Full Name</th>
                                <th>Role</th>
                                <th>Email</th>
                                <th>Created</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $users = $pdo->query("SELECT * FROM users ORDER BY id DESC")->fetchAll();
                            foreach($users as $user):
                            ?>
                            <tr>
                                <td>#<?= $user['id'] ?></td>
                                <td><strong><?= htmlspecialchars($user['username']) ?></strong></td>
                                <td><?= htmlspecialchars($user['full_name'] ?? '-') ?></td>
                                <td>
                                    <span class="badge <?= match($user['role']) {
                                        'admin' => 'bg-danger',
                                        'owner' => 'bg-success',
                                        'renter' => 'bg-info',
                                        default => 'bg-secondary'
                                    } ?>">
                                        <?= $user['role'] ?>
                                    </span>
                                </td>
                                <td><?= htmlspecialchars($user['email'] ?? '-') ?></td>
                                <td><small><?= date('M d, Y', strtotime($user['created_at'])) ?></small></td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Initialize Chart
        const ctx = document.getElementById('incomeChart').getContext('2d');
        const monthlyData = <?= json_encode($monthlyIncome) ?>;
        
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: monthlyData.map(item => item.month),
                datasets: [{
                    label: 'Monthly Income ($)',
                    data: monthlyData.map(item => item.total),
                    borderColor: '#667eea',
                    backgroundColor: 'rgba(102, 126, 234, 0.1)',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                plugins: {
                    legend: {
                        display: false
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return '$' + value;
                            }
                        }
                    }
                }
            }
        });
    </script>
</body>
</html>