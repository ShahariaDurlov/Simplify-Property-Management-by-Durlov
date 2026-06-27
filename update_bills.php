<?php
include 'config/db_connect.php';

// Check owner access
if (!isLoggedIn() || !hasRole('owner')) {
    redirect('login.php?role=owner');
}

$owner_id = $_SESSION['user_id'];

// Get owner's renters
$renters = $pdo->prepare("
    SELECT r.id, u.full_name, u.username, p.property_name, r.rent_amount
    FROM renters r
    JOIN users u ON r.user_id = u.id
    JOIN properties p ON r.property_id = p.id
    WHERE p.owner_id = ? AND r.is_active = 1
    ORDER BY u.full_name
");
$renters->execute([$owner_id]);
$renters = $renters->fetchAll();

// Handle bill update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_bill'])) {
    $renter_id = (int)$_POST['renter_id'];
    $month_year = $_POST['month_year'];
    $house_rent = (float)$_POST['house_rent'];
    $electricity = (float)$_POST['electricity'];
    $water = (float)$_POST['water'];
    $gas = (float)($_POST['gas'] ?? 0);
    $maintenance_fee = (float)($_POST['maintenance_fee'] ?? 0);

    try {
        $stmt = $pdo->prepare("
            INSERT INTO bills (renter_id, month_year, house_rent, electricity_bill, water_bill, gas_bill, maintenance_fee)
            VALUES (?, ?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
                house_rent = VALUES(house_rent),
                electricity_bill = VALUES(electricity_bill),
                water_bill = VALUES(water_bill),
                gas_bill = VALUES(gas_bill),
                maintenance_fee = VALUES(maintenance_fee),
                paid = 0,
                payment_date = NULL
        ");
        $stmt->execute([$renter_id, $month_year . '-01', $house_rent, $electricity, $water, $gas, $maintenance_fee]);
        
        redirect('update_bills.php', 'Bill updated successfully!', 'success');
    } catch(Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Handle mark as paid
if (isset($_GET['mark_paid'])) {
    $bill_id = (int)$_GET['mark_paid'];
    $stmt = $pdo->prepare("
        UPDATE bills 
        SET paid = 1, payment_date = CURDATE(), payment_method = 'cash' 
        WHERE id = ?
    ");
    $stmt->execute([$bill_id]);
    redirect('update_bills.php', 'Bill marked as paid!', 'success');
}

// Get recent bills
$recentBills = $pdo->prepare("
    SELECT b.*, u.full_name 
    FROM bills b
    JOIN renters r ON b.renter_id = r.id
    JOIN users u ON r.user_id = u.id
    JOIN properties p ON r.property_id = p.id
    WHERE p.owner_id = ?
    ORDER BY b.created_at DESC 
    LIMIT 20
");
$recentBills->execute([$owner_id]);
$recentBills = $recentBills->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Update Bills</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        .nav-tabs .nav-link.active {
            background: linear-gradient(135deg, #11998e, #38ef7d);
            color: white !important;
            border: none;
        }
        .nav-tabs .nav-link {
            border-radius: 10px;
            padding: 10px 20px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark bg-success shadow">
        <div class="container">
            <span class="navbar-brand fw-bold">
                <i class="bi bi-pencil-square me-2"></i>Update Bills
            </span>
            <div>
                <a href="owner_dashboard.php" class="btn btn-light btn-sm me-2">
                    <i class="bi bi-arrow-left"></i> Back to Dashboard
                </a>
                <a href="logout.php" class="btn btn-danger btn-sm">
                    <i class="bi bi-box-arrow-right"></i> Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container mt-4">
        <?php displayFlashMessage(); ?>
        <?php if(isset($error)): ?>
            <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <ul class="nav nav-tabs mb-4" role="tablist">
            <li class="nav-item">
                <a class="nav-link active" data-bs-toggle="tab" href="#add-bill">
                    <i class="bi bi-plus-circle me-1"></i> Add/Update Bill
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#recent-bills">
                    <i class="bi bi-list me-1"></i> Recent Bills
                </a>
            </li>
        </ul>

        <div class="tab-content">
            <!-- Add Bill Tab -->
            <div class="tab-pane fade show active" id="add-bill">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <?php if(empty($renters)): ?>
                            <div class="alert alert-warning">
                                <i class="bi bi-exclamation-triangle"></i>
                                No active renters found. Please add renters first.
                            </div>
                        <?php else: ?>
                            <form method="POST">
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label>Select Renter</label>
                                        <select name="renter_id" class="form-control" required>
                                            <?php foreach($renters as $r): ?>
                                                <option value="<?= $r['id'] ?>">
                                                    <?= htmlspecialchars($r['full_name']) ?> - 
                                                    <?= htmlspecialchars($r['property_name']) ?> 
                                                    (Room: <?= htmlspecialchars($r['room_number'] ?? 'N/A') ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label>Month</label>
                                        <input type="month" name="month_year" class="form-control" 
                                               value="<?= date('Y-m') ?>" required>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label>House Rent (৳)</label>
                                        <input type="number" step="0.01" name="house_rent" class="form-control" required>
                                        <small class="text-muted">Enter rent amount</small>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label>Electricity (৳)</label>
                                        <input type="number" step="0.01" name="electricity" class="form-control" required>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label>Water (৳)</label>
                                        <input type="number" step="0.01" name="water" class="form-control" required>
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label>Gas (৳)</label>
                                        <input type="number" step="0.01" name="gas" class="form-control" value="0">
                                    </div>
                                    <div class="col-md-3 mb-3">
                                        <label>Maintenance Fee (৳)</label>
                                        <input type="number" step="0.01" name="maintenance_fee" class="form-control" value="0">
                                    </div>
                                    <div class="col-12">
                                        <button type="submit" name="update_bill" class="btn btn-success">
                                            <i class="bi bi-save"></i> Save Bill
                                        </button>
                                        <button type="reset" class="btn btn-secondary">
                                            <i class="bi bi-arrow-counterclockwise"></i> Reset
                                        </button>
                                    </div>
                                </div>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Recent Bills Tab -->
            <div class="tab-pane fade" id="recent-bills">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <?php if(empty($recentBills)): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-receipt fs-1 text-muted"></i>
                                <p class="mt-3">No bills created yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Renter</th>
                                            <th>Month</th>
                                            <th>Rent</th>
                                            <th>Electricity</th>
                                            <th>Water</th>
                                            <th>Total</th>
                                            <th>Status</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($recentBills as $bill): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($bill['full_name']) ?></td>
                                            <td><?= date('M Y', strtotime($bill['month_year'])) ?></td>
                                            <td>৳<?= number_format($bill['house_rent'], 2) ?></td>
                                            <td>৳<?= number_format($bill['electricity_bill'], 2) ?></td>
                                            <td>৳<?= number_format($bill['water_bill'], 2) ?></td>
                                            <td><strong>৳<?= number_format($bill['total_amount'], 2) ?></strong></td>
                                            <td>
                                                <?php if($bill['paid']): ?>
                                                    <span class="badge bg-success">Paid</span>
                                                    <br><small><?= date('M d', strtotime($bill['payment_date'])) ?></small>
                                                <?php else: ?>
                                                    <span class="badge bg-danger">Unpaid</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php if(!$bill['paid']): ?>
                                                    <a href="?mark_paid=<?= $bill['id'] ?>" 
                                                       class="btn btn-success btn-sm"
                                                       onclick="return confirm('Mark this bill as paid?')">
                                                        <i class="bi bi-check-circle"></i> Mark Paid
                                                    </a>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>