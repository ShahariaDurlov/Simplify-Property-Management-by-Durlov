<?php
include 'config/db_connect.php';

// Check owner access
if (!isLoggedIn() || !hasRole('owner')) {
    redirect('login.php?role=owner');
}

$owner_id = $_SESSION['user_id'];

// Get owner statistics
$stats = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT p.id) as total_properties,
        COUNT(DISTINCT r.id) as total_renters,
        COALESCE(SUM(CASE WHEN b.paid = 0 THEN b.total_amount ELSE 0 END), 0) as pending_amount
    FROM properties p
    LEFT JOIN renters r ON p.id = r.property_id AND r.is_active = 1
    LEFT JOIN bills b ON r.id = b.renter_id
    WHERE p.owner_id = ?
");
$stats->execute([$owner_id]);
$stats = $stats->fetch();

// Handle add property
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_property'])) {
    $property_name = sanitize($_POST['property_name']);
    $address = sanitize($_POST['address']);
    $property_type = sanitize($_POST['property_type']);
    $total_rooms = (int)$_POST['total_rooms'];
    $available_rooms = (int)$_POST['available_rooms'];
    $monthly_rent = (float)$_POST['monthly_rent'];
    $security_deposit = (float)$_POST['security_deposit'];
    $description = sanitize($_POST['description']);

    try {
        $stmt = $pdo->prepare("
            INSERT INTO properties (property_name, address, owner_id, total_rooms, available_rooms, 
                                   property_type, description, monthly_rent, security_deposit, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$property_name, $address, $owner_id, $total_rooms, $available_rooms, 
                        $property_type, $description, $monthly_rent, $security_deposit, 'available']);
        redirect('owner_dashboard.php', 'Property added successfully!', 'success');
    } catch(Exception $e) {
        $error = "Error: " . $e->getMessage();
    }
}

// Handle add renter (existing functionality enhanced)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_renter'])) {
    $username = sanitize($_POST['username']);
    $full_name = sanitize($_POST['full_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $password = password_hash('renter123', PASSWORD_DEFAULT);
    $property_id = (int)$_POST['property_id'];
    $room_number = sanitize($_POST['room_number']);
    $rent_amount = (float)$_POST['rent_amount'];
    $deposit_amount = (float)$_POST['deposit_amount'];
    $lease_start = $_POST['lease_start'];
    $lease_end = $_POST['lease_end'];

    try {
        $pdo->beginTransaction();
        
        // Check if username exists
        $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $check->execute([$username]);
        if ($check->fetch()) {
            throw new Exception('Username already exists');
        }

        // Insert user
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role, full_name, email, phone) VALUES (?, ?, 'renter', ?, ?, ?)");
        $stmt->execute([$username, $password, $full_name, $email, $phone]);
        $user_id = $pdo->lastInsertId();

        // Insert renter
        $stmt = $pdo->prepare("
            INSERT INTO renters (user_id, property_id, room_number, rent_amount, deposit_amount, 
                               move_in_date, lease_start_date, lease_end_date)
            VALUES (?, ?, ?, ?, ?, CURDATE(), ?, ?)
        ");
        $stmt->execute([$user_id, $property_id, $room_number, $rent_amount, $deposit_amount, $lease_start, $lease_end]);

        // Update available rooms
        $update = $pdo->prepare("UPDATE properties SET available_rooms = available_rooms - 1 WHERE id = ?");
        $update->execute([$property_id]);

        $pdo->commit();
        redirect('owner_dashboard.php', 'Renter added successfully! Default password: renter123', 'success');
    } catch(Exception $e) {
        $pdo->rollBack();
        $error = "Error: " . $e->getMessage();
    }
}

// Handle remove renter
if (isset($_GET['remove_renter'])) {
    $renter_id = (int)$_GET['remove_renter'];
    try {
        $pdo->beginTransaction();
        
        // Get property_id
        $stmt = $pdo->prepare("SELECT property_id FROM renters WHERE id = ?");
        $stmt->execute([$renter_id]);
        $property_id = $stmt->fetchColumn();
        
        // Deactivate renter
        $stmt = $pdo->prepare("UPDATE renters SET is_active = 0 WHERE id = ?");
        $stmt->execute([$renter_id]);
        
        // Update available rooms
        if ($property_id) {
            $update = $pdo->prepare("UPDATE properties SET available_rooms = available_rooms + 1 WHERE id = ?");
            $update->execute([$property_id]);
        }
        
        $pdo->commit();
        redirect('owner_dashboard.php', 'Renter removed successfully!', 'success');
    } catch(Exception $e) {
        $pdo->rollBack();
        $error = "Error: " . $e->getMessage();
    }
}

// Get owner's properties
$properties = $pdo->prepare("SELECT * FROM properties WHERE owner_id = ? ORDER BY created_at DESC");
$properties->execute([$owner_id]);
$properties = $properties->fetchAll();

// Get all renters for owner's properties
$renters = $pdo->prepare("
    SELECT r.*, u.full_name, u.username, u.email, u.phone, p.property_name 
    FROM renters r
    JOIN users u ON r.user_id = u.id
    JOIN properties p ON r.property_id = p.id
    WHERE p.owner_id = ? AND r.is_active = 1
    ORDER BY r.created_at DESC
");
$renters->execute([$owner_id]);
$renters = $renters->fetchAll();

// Get unpaid bills for owner
$unpaidBills = $pdo->prepare("
    SELECT b.*, u.full_name, p.property_name 
    FROM bills b
    JOIN renters r ON b.renter_id = r.id
    JOIN users u ON r.user_id = u.id
    JOIN properties p ON r.property_id = p.id
    WHERE p.owner_id = ? AND b.paid = 0
    ORDER BY b.month_year DESC
");
$unpaidBills->execute([$owner_id]);
$unpaidBills = $unpaidBills->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Owner Dashboard</title>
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
        .stat-card {
            border: none;
            border-radius: 15px;
            transition: all 0.3s ease;
        }
        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-dark bg-success shadow">
        <div class="container">
            <span class="navbar-brand fw-bold">
                <i class="bi bi-person-badge me-2"></i>Owner Panel
            </span>
            <div class="d-flex align-items-center gap-3">
                <span class="text-light">
                    <i class="bi bi-person-circle"></i> <?= htmlspecialchars($_SESSION['full_name'] ?? 'Owner') ?>
                </span>
                <a href="update_bills.php" class="btn btn-light btn-sm">
                    <i class="bi bi-pencil-square"></i> Update Bills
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
            <div class="alert alert-danger alert-dismissible fade show">
                <?= $error ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <!-- Statistics -->
        <div class="row g-4 mb-4">
            <div class="col-md-4">
                <div class="card stat-card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-0">Properties</p>
                                <h3 class="mb-0"><?= number_format($stats['total_properties'] ?? 0) ?></h3>
                            </div>
                            <div class="bg-success bg-opacity-10 p-3 rounded">
                                <i class="bi bi-building fs-3 text-success"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-0">Active Renters</p>
                                <h3 class="mb-0"><?= number_format($stats['total_renters'] ?? 0) ?></h3>
                            </div>
                            <div class="bg-info bg-opacity-10 p-3 rounded">
                                <i class="bi bi-people fs-3 text-info"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card stat-card shadow-sm">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-center">
                            <div>
                                <p class="text-muted mb-0">Pending Amount</p>
                                <h3 class="mb-0">৳ <?= number_format($stats['pending_amount'] ?? 0, 2) ?></h3>
                            </div>
                            <div class="bg-warning bg-opacity-10 p-3 rounded">
                                <i class="bi bi-clock-history fs-3 text-warning"></i>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabs -->
        <ul class="nav nav-tabs mb-4" role="tablist">
            <li class="nav-item">
                <a class="nav-link active" data-bs-toggle="tab" href="#properties">
                    <i class="bi bi-building me-1"></i> Properties
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#renters">
                    <i class="bi bi-people me-1"></i> Renters
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#unpaid">
                    <i class="bi bi-exclamation-triangle me-1"></i> Unpaid Bills
                    <?php if(count($unpaidBills) > 0): ?>
                        <span class="badge bg-danger ms-1"><?= count($unpaidBills) ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#add-property">
                    <i class="bi bi-plus-circle me-1"></i> Add Property
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link" data-bs-toggle="tab" href="#add-renter">
                    <i class="bi bi-person-plus me-1"></i> Add Renter
                </a>
            </li>
        </ul>

        <div class="tab-content">
            <!-- Properties Tab -->
            <div class="tab-pane fade show active" id="properties">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <?php if(empty($properties)): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-building fs-1 text-muted"></i>
                                <p class="mt-3">No properties added yet.</p>
                                <a href="#add-property" class="btn btn-success" data-bs-toggle="tab">
                                    <i class="bi bi-plus-circle"></i> Add Your First Property
                                </a>
                            </div>
                        <?php else: ?>
                            <div class="row">
                                <?php foreach($properties as $prop): ?>
                                    <div class="col-md-6 col-lg-4 mb-4">
                                        <div class="card h-100 border-0 shadow-sm">
                                            <div class="card-body">
                                                <h5 class="card-title"><?= htmlspecialchars($prop['property_name']) ?></h5>
                                                <p class="text-muted small">
                                                    <i class="bi bi-geo-alt"></i> <?= htmlspecialchars($prop['address']) ?>
                                                </p>
                                                <div class="d-flex justify-content-between mb-2">
                                                    <span>Type:</span>
                                                    <span class="badge bg-info"><?= $prop['property_type'] ?></span>
                                                </div>
                                                <div class="d-flex justify-content-between mb-2">
                                                    <span>Rooms:</span>
                                                    <span><?= $prop['available_rooms'] ?>/<?= $prop['total_rooms'] ?> available</span>
                                                </div>
                                                <div class="d-flex justify-content-between mb-2">
                                                    <span>Monthly Rent:</span>
                                                    <strong>৳ <?= number_format($prop['monthly_rent'], 2) ?></strong>
                                                </div>
                                                <div class="d-flex justify-content-between">
                                                    <span>Status:</span>
                                                    <span class="badge <?= $prop['status'] === 'available' ? 'bg-success' : 'bg-warning' ?>">
                                                        <?= ucfirst($prop['status']) ?>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Renters Tab -->
            <div class="tab-pane fade" id="renters">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <?php if(empty($renters)): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-people fs-1 text-muted"></i>
                                <p class="mt-3">No renters added yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Name</th>
                                            <th>Property</th>
                                            <th>Room</th>
                                            <th>Rent</th>
                                            <th>Contact</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($renters as $renter): ?>
                                        <tr>
                                            <td>
                                                <strong><?= htmlspecialchars($renter['full_name']) ?></strong>
                                                <br><small class="text-muted">@<?= htmlspecialchars($renter['username']) ?></small>
                                            </td>
                                            <td><?= htmlspecialchars($renter['property_name']) ?></td>
                                            <td><?= htmlspecialchars($renter['room_number']) ?></td>
                                            <td>৳<?= number_format($renter['rent_amount'], 2) ?></td>
                                            <td>
                                                <?php if($renter['email']): ?>
                                                    <i class="bi bi-envelope"></i> <?= htmlspecialchars($renter['email']) ?><br>
                                                <?php endif; ?>
                                                <?php if($renter['phone']): ?>
                                                    <i class="bi bi-phone"></i> <?= htmlspecialchars($renter['phone']) ?>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <a href="?remove_renter=<?= $renter['id'] ?>" class="btn btn-danger btn-sm" 
                                                   onclick="return confirm('Remove this renter permanently?')">
                                                    <i class="bi bi-person-x"></i> Remove
                                                </a>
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

            <!-- Unpaid Bills Tab -->
            <div class="tab-pane fade" id="unpaid">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <?php if(empty($unpaidBills)): ?>
                            <div class="text-center py-5">
                                <i class="bi bi-check-circle fs-1 text-success"></i>
                                <p class="mt-3">All bills are paid! 🎉</p>
                            </div>
                        <?php else: ?>
                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>Renter</th>
                                            <th>Property</th>
                                            <th>Month</th>
                                            <th>Total Amount</th>
                                            <th>Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach($unpaidBills as $bill): ?>
                                        <tr>
                                            <td><?= htmlspecialchars($bill['full_name']) ?></td>
                                            <td><?= htmlspecialchars($bill['property_name']) ?></td>
                                            <td><?= date('M Y', strtotime($bill['month_year'])) ?></td>
                                            <td><strong>৳ <?= number_format($bill['total_amount'], 2) ?></strong></td>
                                            <td>
                                                <a href="update_bills.php" class="btn btn-success btn-sm">
                                                    <i class="bi bi-check-circle"></i> Mark Paid
                                                </a>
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

            <!-- Add Property Tab -->
            <div class="tab-pane fade" id="add-property">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title"><i class="bi bi-building-add"></i> Add New Property</h5>
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label>Property Name</label>
                                    <input type="text" name="property_name" class="form-control" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Property Type</label>
                                    <select name="property_type" class="form-control" required>
                                        <option value="apartment">Apartment</option>
                                        <option value="house">House</option>
                                        <option value="commercial">Commercial</option>
                                        <option value="villa">Villa</option>
                                    </select>
                                </div>
                                <div class="col-12 mb-3">
                                    <label>Address</label>
                                    <textarea name="address" class="form-control" rows="2" required></textarea>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label>Total Rooms</label>
                                    <input type="number" name="total_rooms" class="form-control" min="1" required>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label>Available Rooms</label>
                                    <input type="number" name="available_rooms" class="form-control" min="0" required>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label>Monthly Rent (৳)</label>
                                    <input type="number" step="0.01" name="monthly_rent" class="form-control" required>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label>Security Deposit (৳)</label>
                                    <input type="number" step="0.01" name="security_deposit" class="form-control" required>
                                </div>
                                <div class="col-12 mb-3">
                                    <label>Description</label>
                                    <textarea name="description" class="form-control" rows="2"></textarea>
                                </div>
                                <div class="col-12">
                                    <button type="submit" name="add_property" class="btn btn-success">
                                        <i class="bi bi-plus-circle"></i> Add Property
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Add Renter Tab -->
            <div class="tab-pane fade" id="add-renter">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title"><i class="bi bi-person-plus"></i> Add New Renter</h5>
                        <form method="POST">
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label>Username</label>
                                    <input type="text" name="username" class="form-control" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Full Name</label>
                                    <input type="text" name="full_name" class="form-control" required>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Email</label>
                                    <input type="email" name="email" class="form-control">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label>Phone</label>
                                    <input type="text" name="phone" class="form-control">
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label>Property</label>
                                    <select name="property_id" class="form-control" required>
                                        <?php foreach($properties as $prop): ?>
                                            <option value="<?= $prop['id'] ?>">
                                                <?= htmlspecialchars($prop['property_name']) ?> 
                                                (<?= $prop['available_rooms'] ?> available)
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label>Room Number</label>
                                    <input type="text" name="room_number" class="form-control" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label>Rent Amount (৳)</label>
                                    <input type="number" step="0.01" name="rent_amount" class="form-control" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label>Deposit Amount (৳)</label>
                                    <input type="number" step="0.01" name="deposit_amount" class="form-control" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label>Lease Start Date</label>
                                    <input type="date" name="lease_start" class="form-control" required>
                                </div>
                                <div class="col-md-4 mb-3">
                                    <label>Lease End Date</label>
                                    <input type="date" name="lease_end" class="form-control" required>
                                </div>
                                <div class="col-12">
                                    <button type="submit" name="add_renter" class="btn btn-success">
                                        <i class="bi bi-person-plus"></i> Add Renter
                                    </button>
                                    <small class="text-muted ms-3">Default password: renter123</small>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>