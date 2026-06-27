<?php
include 'config/db_connect.php';

// Check renter access
if (!isLoggedIn() || !hasRole('renter')) {
    redirect('login.php?role=renter');
}

$user_id = $_SESSION['user_id'];

// Get renter info
$renter = $pdo->prepare("
    SELECT r.*, p.property_name, p.address, p.id as property_id, u.full_name as owner_name, u.email as owner_email, u.phone as owner_phone
    FROM renters r
    JOIN properties p ON r.property_id = p.id
    JOIN users u ON p.owner_id = u.id
    WHERE r.user_id = ? AND r.is_active = 1
");
$renter->execute([$user_id]);
$renter = $renter->fetch();

if (!$renter) {
    $error = "No active rental found for your account.";
}

// Get bills for this renter
$bills = $pdo->prepare("
    SELECT * FROM bills 
    WHERE renter_id = ? 
    ORDER BY month_year DESC
");
$bills->execute([$renter['id'] ?? 0]);
$bills = $bills->fetchAll();

// Get maintenance requests
$maintenanceRequests = $pdo->prepare("
    SELECT * FROM maintenance_requests 
    WHERE renter_id = ? 
    ORDER BY created_at DESC
");
$maintenanceRequests->execute([$renter['id'] ?? 0]);
$maintenanceRequests = $maintenanceRequests->fetchAll();

// Handle maintenance request submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_maintenance'])) {
    $issue_type = sanitize($_POST['issue_type']);
    $description = sanitize($_POST['description']);
    $priority = sanitize($_POST['priority']);
    
    $stmt = $pdo->prepare("
        INSERT INTO maintenance_requests (renter_id, property_id, issue_type, description, priority, status)
        VALUES (?, ?, ?, ?, ?, 'pending')
    ");
    $stmt->execute([$renter['id'], $renter['property_id'], $issue_type, $description, $priority]);
    redirect('renter_dashboard.php', 'Maintenance request submitted successfully!', 'success');
}

// Handle bill payment (simulated)
if (isset($_GET['pay_bill'])) {
    $bill_id = (int)$_GET['pay_bill'];
    $stmt = $pdo->prepare("
        UPDATE bills 
        SET paid = 1, payment_date = CURDATE(), payment_method = 'mobile_payment'
        WHERE id = ? AND renter_id = ?
    ");
    $stmt->execute([$bill_id, $renter['id']]);
    redirect('renter_dashboard.php', 'Payment successful! Thank you.', 'success');
}

// Calculate totals
$total_due = 0;
$total_paid = 0;
foreach ($bills as $bill) {
    if ($bill['paid']) {
        $total_paid += $bill['total_amount'];
    } else {
        $total_due += $bill['total_amount'];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Renter Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        .nav-tabs .nav-link.active {
            background: linear-gradient(135deg, #2193b0, #6dd5ed);
            color: white !important;
            border: none;
        }
        .nav-tabs .nav-link {
            border-radius: 10px;
            padding: 10px 20px;
        }
        .stat-card {
            border: none;
            border-radius: 15px;
            transition: all 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        .badge-status {
            padding: 8px 15px;
            border-radius: 20px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark bg-info shadow">
        <div class="container">
            <span class="navbar-brand fw-bold">
                <i class="bi bi-people me-2"></i>Renter Panel
            </span>
            <div class="d-flex align-items-center gap-3">
                <span class="text-light">
                    <i class="bi bi-person-circle"></i> <?= htmlspecialchars($_SESSION['full_name'] ?? 'Renter') ?>
                </span>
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

        <?php if($renter): ?>
            <!-- Rental Details -->
            <div class="card shadow-sm mb-4">
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-8">
                            <h4 class="mb-3"><i class="bi bi-house-door"></i> My Rental Details</h4>
                            <div class="row">
                                <div class="col-md-6">
                                    <p><strong>Property:</strong> <?= htmlspecialchars($renter['property_name']) ?></p>
                                    <p><strong>Address:</strong> <?= htmlspecialchars($renter['address']) ?></p>
                                    <p><strong>Room:</strong> <?= htmlspecialchars($renter['room_number']) ?></p>
                                    <p><strong>Monthly Rent:</strong> <strong>৳<?= number_format($renter['rent_amount'], 2) ?></strong></p>
                                </div>
                                <div class="col-md-6">
                                    <p><strong>Owner:</strong> <?= htmlspecialchars($renter['owner_name']) ?></p>
                                    <p><strong>Email:</strong> <?= htmlspecialchars($renter['owner_email']) ?></p>
                                    <p><strong>Phone:</strong> <?= htmlspecialchars($renter['owner_phone']) ?></p>
                                    <p><strong>Deposit:</strong> ৳<?= number_format($renter['deposit_amount'], 2) ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="d-flex gap-2 h-100 align-items-center justify-content-end">
                                <div class="text-center p-3 bg-light rounded">
                                    <div class="text-muted small">Total Due</div>
                                    <h3 class="text-danger">৳<?= number_format($total_due, 2) ?></h3>
                                </div>
                                <div class="text-center p-3 bg-light rounded">
                                    <div class="text-muted small">Total Paid</div>
                                    <h3 class="text-success">৳<?= number_format($total_paid, 2) ?></h3>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <ul class="nav nav-tabs mb-4" role="tablist">
                <li class="nav-item">
                    <a class="nav-link active" data-bs-toggle="tab" href="#bills">
                        <i class="bi bi-receipt me-1"></i> My Bills
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="tab" href="#maintenance">
                        <i class="bi bi-tools me-1"></i> Maintenance
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" data-bs-toggle="tab" href="#new-maintenance">
                        <i class="bi bi-plus-circle me-1"></i> New Request
                    </a>
                </li>
            </ul>

            <div class="tab-content">
                <!-- Bills Tab -->
                <div class="tab-pane fade show active" id="bills">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <?php if(empty($bills)): ?>
                                <div class="text-center py-5">
                                    <i class="bi bi-receipt fs-1 text-muted"></i>
                                    <p class="mt-3">No bills available yet.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Month</th>
                                                <th>House Rent</th>
                                                <th>Electricity</th>
                                                <th>Water</th>
                                                <th>Total</th>
                                                <th>Status</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($bills as $bill): ?>
                                            <tr>
                                                <td><strong><?= date('M Y', strtotime($bill['month_year'])) ?></strong></td>
                                                <td>৳<?= number_format($bill['house_rent'], 2) ?></td>
                                                <td>৳<?= number_format($bill['electricity_bill'], 2) ?></td>
                                                <td>৳<?= number_format($bill['water_bill'], 2) ?></td>
                                                <td><strong>৳<?= number_format($bill['total_amount'], 2) ?></strong></td>
                                                <td>
                                                    <?php if($bill['paid']): ?>
                                                        <span class="badge bg-success badge-status">
                                                            <i class="bi bi-check-circle"></i> Paid
                                                        </span>
                                                        <br><small class="text-muted">
                                                            <?= date('M d, Y', strtotime($bill['payment_date'])) ?>
                                                        </small>
                                                    <?php else: ?>
                                                        <span class="badge bg-danger badge-status">
                                                            <i class="bi bi-x-circle"></i> Unpaid
                                                        </span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if(!$bill['paid']): ?>
                                                        <a href="?pay_bill=<?= $bill['id'] ?>" 
                                                           class="btn btn-success btn-sm"
                                                           onclick="return confirm('Confirm payment of ৳<?= number_format($bill['total_amount'], 2) ?>?')">
                                                            <i class="bi bi-credit-card"></i> Pay Now
                                                        </a>
                                                    <?php else: ?>
                                                        <span class="text-muted"><i class="bi bi-check-circle-fill text-success"></i> Paid</span>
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

                <!-- Maintenance Tab -->
                <div class="tab-pane fade" id="maintenance">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <?php if(empty($maintenanceRequests)): ?>
                                <div class="text-center py-5">
                                    <i class="bi bi-tools fs-1 text-muted"></i>
                                    <p class="mt-3">No maintenance requests submitted.</p>
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th>Issue Type</th>
                                                <th>Description</th>
                                                <th>Priority</th>
                                                <th>Status</th>
                                                <th>Submitted</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach($maintenanceRequests as $request): ?>
                                            <tr>
                                                <td><?= ucfirst(htmlspecialchars($request['issue_type'])) ?></td>
                                                <td><?= htmlspecialchars($request['description']) ?></td>
                                                <td>
                                                    <span class="badge <?= match($request['priority']) {
                                                        'emergency' => 'bg-danger',
                                                        'high' => 'bg-warning',
                                                        'medium' => 'bg-info',
                                                        'low' => 'bg-secondary',
                                                        default => 'bg-secondary'
                                                    } ?>">
                                                        <?= ucfirst($request['priority']) ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <span class="badge <?= match($request['status']) {
                                                        'pending' => 'bg-warning',
                                                        'approved' => 'bg-info',
                                                        'in_progress' => 'bg-primary',
                                                        'completed' => 'bg-success',
                                                        'cancelled' => 'bg-danger',
                                                        default => 'bg-secondary'
                                                    } ?>">
                                                        <?= ucfirst(str_replace('_', ' ', $request['status'])) ?>
                                                    </span>
                                                </td>
                                                <td><small><?= date('M d, Y', strtotime($request['created_at'])) ?></small></td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- New Maintenance Request Tab -->
                <div class="tab-pane fade" id="new-maintenance">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title"><i class="bi bi-tools"></i> Submit Maintenance Request</h5>
                            <form method="POST">
                                <div class="mb-3">
                                    <label>Issue Type</label>
                                    <select name="issue_type" class="form-control" required>
                                        <option value="plumbing">Plumbing</option>
                                        <option value="electrical">Electrical</option>
                                        <option value="hvac">HVAC</option>
                                        <option value="appliance">Appliance</option>
                                        <option value="furniture">Furniture</option>
                                        <option value="pest_control">Pest Control</option>
                                        <option value="other">Other</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label>Priority</label>
                                    <select name="priority" class="form-control" required>
                                        <option value="low">Low</option>
                                        <option value="medium" selected>Medium</option>
                                        <option value="high">High</option>
                                        <option value="emergency">Emergency</option>
                                    </select>
                                </div>
                                <div class="mb-3">
                                    <label>Description</label>
                                    <textarea name="description" class="form-control" rows="3" 
                                              placeholder="Describe the issue in detail..." required></textarea>
                                </div>
                                <button type="submit" name="submit_maintenance" class="btn btn-info text-white">
                                    <i class="bi bi-send"></i> Submit Request
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>