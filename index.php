<?php

session_start();

require_once __DIR__ . '/src/Database.php';
require_once __DIR__ . '/src/functions.php';

// Authentication Check
if (!isset($_SESSION['user'])) {
    // Check for login submission
    if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_GET['action']) && $_GET['action'] === 'login') {
        $username = $_POST['username'] ?? '';
        $password = $_POST['password'] ?? '';

        // HARDCODED CREDENTIALS as requested
        if ($username === 'ssingh84' && $password === 'ssingh84') {
            $_SESSION['user'] = [
                'username' => 'ssingh84',
                'name' => 'Sujit Singh',
                'role' => 'admin'
            ];
            // Redirect to remove POST data and query params
            header("Location: index.php");
            exit;
        } else {
            $error = "Invalid username or password";
            require __DIR__ . '/templates/login.php';
            exit;
        }
    } else {
        // Show login page
        require __DIR__ . '/templates/login.php';
        exit;
    }
}



// Handle Logout
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    session_destroy();
    header("Location: index.php");
    exit;
}

// Handle Admin Login
if (isset($_GET['action']) && $_GET['action'] === 'admin_login' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    if ($username === 'ssingh84' && $password === 'OmSaiRam@2025') {
        $_SESSION['admin_unlocked'] = true;
        header("Location: index.php?page=admin");
        exit;
    } else {
        echo "<script>alert('Invalid Admin Credentials'); window.location.href='index.php?page=dashboard';</script>";
        exit;
    }
}

// Handle Flush Data
if (isset($_GET['action']) && $_GET['action'] === 'flush_data' && $_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['admin_unlocked']) || $_SESSION['admin_unlocked'] !== true) {
        die("Unauthorized");
    }

    try {
        $db = Database::getInstance()->getConnection();

        // Disable foreign key checks
        $db->exec("SET FOREIGN_KEY_CHECKS = 0");

        // Get all tables
        $tables = [];
        $stmt = $db->query("SHOW TABLES");
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            $tables[] = $row[0];
        }

        // Truncate each table
        foreach ($tables as $table) {
            $db->exec("TRUNCATE TABLE `$table`");
        }

        // Enable foreign key checks
        $db->exec("SET FOREIGN_KEY_CHECKS = 1");

        $_SESSION['flash_message'] = "All data has been successfully flushed.";
        header("Location: index.php?page=admin");
        exit;

    } catch (Exception $e) {
        $_SESSION['flash_error'] = "Error flashing data: " . $e->getMessage();
        header("Location: index.php?page=admin");
        exit;
    }
}

// Handle Get Quotation Details (API)
if (isset($_GET['action']) && $_GET['action'] === 'get_quotation_details') {
    // Ensure no header output
    ob_end_clean();
    header('Content-Type: application/json');

    if (!isset($_SESSION['user'])) {
        echo json_encode(['error' => 'Unauthorized']);
        exit;
    }

    $id = $_GET['id'] ?? 0;
    if (!$id) {
        echo json_encode(['error' => 'Missing ID']);
        exit;
    }

    try {
        require_once __DIR__ . '/src/QuotationModel.php';
        $model = new QuotationModel();
        $quotation = $model->getQuotationById($id);

        if (!$quotation) {
            echo json_encode(['error' => 'Quotation not found']);
            exit;
        }

        echo json_encode($quotation);
        exit;

    } catch (Exception $e) {
        echo json_encode(['error' => $e->getMessage()]);
        exit;
    }
}

// Simple routing
$page = $_GET['page'] ?? 'dashboard';

// Allowed pages whitelist
$allowed_pages = ['dashboard', 'items', 'item_form', 'stock', 'stock_details', 'inventory', 'purchases', 'purchase_form', 'sales', 'customers', 'suppliers', 'purchase_costing', 'purchase_costing_form', 'export_invoices', 'export_invoice_form', 'quotations', 'quotation_form', 'shipments', 'shipment_form', 'admin', 'payment_form', 'outstanding_report'];

if (!in_array($page, $allowed_pages)) {
    $page = 'dashboard';
}

// Buffer output to catch any errors before headers
ob_start();

// Include the specific page template
$template_path = __DIR__ . '/templates/' . $page . '.php';

if (file_exists($template_path)) {
    require $template_path;
} else {
    echo "<h2>404 - Page Not Found</h2>";
    echo "<p>The requested page '$page' does not exist.</p>";
}

$content = ob_get_clean();

// Render the main layout
require __DIR__ . '/templates/layout.php';
