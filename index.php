<?php
include 'config/db_connect.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rental Management System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --primary-gradient: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        }
        body { background: #f0f2f5; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
        .hero-section {
            background: var(--primary-gradient);
            color: white;
            padding: 80px 0;
            position: relative;
            overflow: hidden;
        }
        .hero-section::after {
            content: '';
            position: absolute;
            bottom: -50px;
            right: -50px;
            width: 200px;
            height: 200px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
        }
        .hero-section .container { position: relative; z-index: 1; }
        .role-card {
            transition: all 0.3s ease;
            cursor: pointer;
            border: none;
            border-radius: 15px;
            overflow: hidden;
        }
        .role-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.15);
        }
        .role-card .card-body {
            padding: 2rem;
        }
        .role-icon {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1rem;
            font-size: 2rem;
            color: white;
        }
        .role-icon.admin { background: var(--primary-gradient); }
        .role-icon.owner { background: linear-gradient(135deg, #11998e, #38ef7d); }
        .role-icon.renter { background: linear-gradient(135deg, #2193b0, #6dd5ed); }
        .btn-role {
            border-radius: 25px;
            padding: 10px 30px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .btn-role:hover {
            transform: scale(1.05);
        }
        .stats-section {
            background: white;
            padding: 40px 0;
            margin-top: -30px;
            border-radius: 20px 20px 0 0;
        }
        .stat-item {
            text-align: center;
            padding: 20px;
        }
        .stat-item i {
            font-size: 2.5rem;
            color: #667eea;
        }
        .stat-item h3 {
            font-weight: 700;
            margin: 10px 0 5px;
        }
        .stat-item p {
            color: #6c757d;
            margin: 0;
        }
        .feature-card {
            border: none;
            border-radius: 12px;
            padding: 20px;
            transition: all 0.3s ease;
        }
        .feature-card:hover {
            background: #f8f9fa;
            transform: translateX(5px);
        }
        .feature-card i {
            font-size: 1.5rem;
            color: #667eea;
            margin-right: 15px;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php">
                <i class="bi bi-building me-2"></i>RentalManager
            </a>
            <div class="ms-auto">
                <?php if(isset($_SESSION['user_id'])): ?>
                    <a href="logout.php" class="btn btn-outline-light btn-sm">
                        <i class="bi bi-box-arrow-right"></i> Logout
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </nav>

    <div class="hero-section text-center">
        <div class="container">
            <h1 class="display-3 fw-bold mb-3 animate__animated animate__fadeInUp">
                <i class="bi bi-house-heart"></i> Simplify Property Management by Durlov
            </h1>
            <p class="lead mb-4">Admin · Owner · Renter — all in one platform</p>
            <div class="d-flex justify-content-center gap-3 flex-wrap">
                <span class="badge bg-light text-dark p-2"><i class="bi bi-check-circle-fill text-success"></i> Easy to Use</span>
                <span class="badge bg-light text-dark p-2"><i class="bi bi-shield-fill text-primary"></i> Secure</span>
                <span class="badge bg-light text-dark p-2"><i class="bi bi-clock-fill text-warning"></i> Real-time Updates</span>
            </div>
        </div>
    </div>

    <div class="container mt-4">
        <?php displayFlashMessage(); ?>
        
        <div class="row g-4 justify-content-center">
            <div class="col-md-4">
                <div class="card role-card shadow">
                    <div class="card-body text-center">
                        <div class="role-icon admin">
                            <i class="bi bi-shield-lock"></i>
                        </div>
                        <h4 class="fw-bold">Admin</h4>
                        <p class="text-muted">Full system control & analytics</p>
                        <ul class="list-unstyled text-start small mb-3">
                            <li><i class="bi bi-check-circle-fill text-success me-2"></i>User Management</li>
                            <li><i class="bi bi-check-circle-fill text-success me-2"></i>Property Oversight</li>
                            <li><i class="bi bi-check-circle-fill text-success me-2"></i>Financial Reports</li>
                        </ul>
                        <a href="login.php?role=admin" class="btn btn-role btn-primary w-100">
                            <i class="bi bi-box-arrow-in-right"></i> Login as Admin
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card role-card shadow">
                    <div class="card-body text-center">
                        <div class="role-icon owner">
                            <i class="bi bi-person-badge"></i>
                        </div>
                        <h4 class="fw-bold">Owner</h4>
                        <p class="text-muted">Manage properties & renters</p>
                        <ul class="list-unstyled text-start small mb-3">
                            <li><i class="bi bi-check-circle-fill text-success me-2"></i>Property Management</li>
                            <li><i class="bi bi-check-circle-fill text-success me-2"></i>Renter Tracking</li>
                            <li><i class="bi bi-check-circle-fill text-success me-2"></i>Bill Generation</li>
                        </ul>
                        <a href="login.php?role=owner" class="btn btn-role btn-success w-100">
                            <i class="bi bi-box-arrow-in-right"></i> Login as Owner
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card role-card shadow">
                    <div class="card-body text-center">
                        <div class="role-icon renter">
                            <i class="bi bi-people"></i>
                        </div>
                        <h4 class="fw-bold">Renter</h4>
                        <p class="text-muted">View bills & make payments</p>
                        <ul class="list-unstyled text-start small mb-3">
                            <li><i class="bi bi-check-circle-fill text-success me-2"></i>View Rental Details</li>
                            <li><i class="bi bi-check-circle-fill text-success me-2"></i>Track Bills</li>
                            <li><i class="bi bi-check-circle-fill text-success me-2"></i>Submit Maintenance</li>
                        </ul>
                        <a href="login.php?role=renter" class="btn btn-role btn-info text-white w-100">
                            <i class="bi bi-box-arrow-in-right"></i> Login as Renter
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="alert alert-info mt-4 text-center" role="alert">
            <i class="bi bi-info-circle me-2"></i>
            <strong>Demo Credentials:</strong> 
            admin/admin123 · owner/owner123 · renter/renter123
        </div>
    </div>

    <div class="stats-section">
        <div class="container">
            <div class="row">
                <div class="col-md-3 col-6 stat-item">
                    <i class="bi bi-building"></i>
                    <h3>50+</h3>
                    <p>Properties</p>
                </div>
                <div class="col-md-3 col-6 stat-item">
                    <i class="bi bi-people"></i>
                    <h3>200+</h3>
                    <p>Happy Tenants</p>
                </div>
                <div class="col-md-3 col-6 stat-item">
                    <i class="bi bi-wallet"></i>
                    <h3>৳50K+</h3>
                    <p>Monthly Revenue</p>
                </div>
                <div class="col-md-3 col-6 stat-item">
                    <i class="bi bi-star"></i>
                    <h3>4.8</h3>
                    <p>Rating</p>
                </div>
            </div>
        </div>
    </div>

    <div class="container my-5">
        <h3 class="text-center mb-4">Why Choose RentalManager?</h3>
        <div class="row">
            <div class="col-md-4">
                <div class="feature-card">
                    <i class="bi bi-speedometer2"></i>
                    <strong>Easy Management</strong>
                    <p class="text-muted small">Streamline your property management tasks</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card">
                    <i class="bi bi-shield-check"></i>
                    <strong>Secure Platform</strong>
                    <p class="text-muted small">Your data is safe with us</p>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card">
                    <i class="bi bi-arrow-repeat"></i>
                    <strong>Real-time Updates</strong>
                    <p class="text-muted small">Get instant notifications</p>
                </div>
            </div>
        </div>
    </div>

    <footer class="bg-dark text-white text-center py-3">
        <div class="container">
            <p class="mb-0">&copy; 2026 RentalManager. All rights reserved.Shaharia Durlov</p>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>