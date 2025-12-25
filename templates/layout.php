<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nurize Inventory Management</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/custom.css">
    <style>
        /* Override sidebar styles for horizontal navbar */
        body {
            padding-top: 80px;
            /* Space for fixed navbar */
        }

        .top-navbar {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 1000;
            background: linear-gradient(135deg, #2D7A3E 0%, #1e5128 100%);
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 0;
        }

        .navbar-brand-section {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 0.75rem 2rem;
            border-right: 1px solid rgba(255, 255, 255, 0.1);
        }

        .navbar-brand-section .logo-img {
            max-height: 40px;
            width: auto;
            background: white;
            padding: 4px 8px;
            border-radius: 6px;
        }

        .navbar-brand-section .brand-text {
            color: white;
            font-weight: 700;
            font-size: 1.3rem;
            letter-spacing: -0.5px;
            margin: 0;
        }

        .horizontal-nav {
            display: flex;
            align-items: center;
            gap: 0.25rem;
            padding: 0.75rem 0.5rem;
            flex-wrap: nowrap;
            overflow-x: auto;
        }

        .horizontal-nav .nav-link {
            color: rgba(255, 255, 255, 0.9);
            padding: 0.4rem 0.7rem;
            border-radius: 6px;
            transition: all 0.3s ease;
            font-weight: 500;
            font-size: 0.85rem;
            white-space: nowrap;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .horizontal-nav .nav-link:hover {
            background-color: rgba(255, 255, 255, 0.15);
            color: white;
            transform: translateY(-2px);
        }

        .horizontal-nav .nav-link.active {
            background-color: rgba(255, 255, 255, 0.2);
            color: white;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
        }

        .horizontal-nav .nav-link i {
            font-size: 1rem;
        }

        .user-section {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 15px;
            padding-right: 2rem;
        }

        .user-section .date-display {
            color: rgba(255, 255, 255, 0.8);
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .user-section .user-info {
            color: white;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .user-section .user-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: #7FD957;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 14px;
            color: #1e5128;
        }

        .logout-link {
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            font-size: 0.9rem;
            padding: 5px 10px;
            border-radius: 6px;
            transition: all 0.2s;
        }

        .logout-link:hover {
            color: #ffcccc;
            background: rgba(255, 255, 255, 0.1);
        }

        .main-content {
            margin-left: 0;
            padding: 2rem;
            max-width: 100%;
        }

        /* Mobile responsive */
        @media (max-width: 992px) {
            .navbar-brand-section {
                padding: 0.5rem 1rem;
            }

            .horizontal-nav {
                overflow-x: auto;
                flex-wrap: nowrap;
            }

            .user-section {
                padding-right: 1rem;
            }

            .user-section .date-display {
                display: none;
            }
        }

        .footer-logo {
            max-height: 100px;
            width: auto;
        }
    </style>
</head>

<body>

    <!-- Top Horizontal Navbar -->
    <nav class="top-navbar">
        <div class="d-flex align-items-center w-100">
            <!-- Brand Section -->
            <div class="navbar-brand-section">
                <img src="/assets/images/nurize-logo.jpg" alt="Nurize" class="logo-img">
            </div>

            <!-- Horizontal Navigation -->
            <div class="horizontal-nav flex-grow-1">
                <a class="nav-link <?= ($page == 'dashboard') ? 'active' : '' ?>" href="index.php?page=dashboard">
                    <i class="bi bi-speedometer2"></i> Dashboard
                </a>
                <a class="nav-link <?= ($page == 'items' || $page == 'item_form') ? 'active' : '' ?>"
                    href="index.php?page=items">
                    <i class="bi bi-box-seam"></i> Items
                </a>
                <a class="nav-link <?= ($page == 'customers') ? 'active' : '' ?>" href="index.php?page=customers">
                    <i class="bi bi-people"></i> Customers
                </a>
                <a class="nav-link <?= ($page == 'suppliers') ? 'active' : '' ?>" href="index.php?page=suppliers">
                    <i class="bi bi-building"></i> Suppliers
                </a>
                <a class="nav-link <?= ($page == 'inventory') ? 'active' : '' ?>" href="index.php?page=inventory">
                    <i class="bi bi-boxes"></i> Inventory
                </a>
                <a class="nav-link <?= ($page == 'stock') ? 'active' : '' ?>" href="index.php?page=stock">
                    <i class="bi bi-arrow-left-right"></i> Stock Movements
                </a>
                <a class="nav-link <?= ($page == 'export_invoices' || $page == 'export_invoice_form') ? 'active' : '' ?>"
                    href="index.php?page=export_invoices">
                    <i class="bi bi-receipt"></i> Invoices
                </a>
                <a class="nav-link <?= ($page == 'shipments' || $page == 'shipment_form') ? 'active' : '' ?>"
                    href="index.php?page=shipments">
                    <i class="bi bi-truck"></i> Shipments
                </a>
                <a class="nav-link <?= ($page == 'quotations' || $page == 'quotation_form') ? 'active' : '' ?>"
                    href="index.php?page=quotations">
                    <i class="bi bi-file-text"></i> Quotations
                </a>
                <a class="nav-link <?= ($page == 'purchases') ? 'active' : '' ?>" href="index.php?page=purchases">
                    <i class="bi bi-cart"></i> Purchases
                </a>
                <a class="nav-link <?= ($page == 'purchase_costing') ? 'active' : '' ?>"
                    href="index.php?page=purchase_costing">
                    <i class="bi bi-calculator"></i> Costing
                </a>
                <a class="nav-link <?= ($page == 'outstanding_report' || $page == 'payment_form') ? 'active' : '' ?>"
                    href="index.php?page=outstanding_report">
                    <i class="bi bi-cash-coin"></i> Payments
                </a>
                <!-- Admin Tab -->
                <a class="nav-link" href="#" data-bs-toggle="modal" data-bs-target="#adminLoginModal">
                    <i class="bi bi-shield-lock"></i> Admin
                </a>
            </div>

            <!-- User Section -->
            <div class="user-section">
                <div class="user-info">
                    <div class="user-avatar">
                        <?= strtoupper(substr($_SESSION['user']['name'] ?? 'U', 0, 1)) ?>
                    </div>
                    <a href="index.php?action=logout" class="logout-link" title="Logout">
                        <i class="bi bi-box-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid fade-in">
            <!-- Page Content -->
            <?= $content ?>

            <!-- Footer -->
            <div class="app-footer text-center mt-5">
                <div class="mb-3">
                    <img src="/assets/images/apss-logo.jpg" alt="APSS TradeSphere LLP" class="footer-logo">
                </div>
                <p class="text-muted small mb-0">
                    © <?= date('Y') ?> APSS TradeSphere LLP. All rights reserved.
                </p>
                <p class="text-muted small">
                    Powered by Nurize Inventory Management System
                </p>
            </div>
        </div>
    </div>

    <!-- Admin Login Modal -->
    <div class="modal fade" id="adminLoginModal" tabindex="-1">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header bg-dark text-white">
                    <h5 class="modal-title"><i class="bi bi-shield-lock"></i> Admin Login</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="index.php?action=admin_login">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="adminUsername" class="form-label">Username</label>
                            <input type="text" class="form-control" id="adminUsername" name="username" required>
                        </div>
                        <div class="mb-3">
                            <label for="adminPassword" class="form-label">Password</label>
                            <input type="password" class="form-control" id="adminPassword" name="password" required>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-success">Login</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bootstrap Bundle with Popper -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>