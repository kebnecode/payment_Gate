<?php
session_start();
require_once 'config/database.php';
require_once 'config/translations.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Get filter parameters
$status_filter = isset($_GET['status']) ? $_GET['status'] : '';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build query
$sql = "SELECT i.*, c.first_name, c.last_name, c.email as customer_email
        FROM invoices i
        LEFT JOIN customers c ON i.customer_id = c.id
        WHERE i.user_id = :user_id";

$params = [':user_id' => $_SESSION['user_id']];

if (!empty($status_filter)) {
    $sql .= " AND i.status = :status";
    $params[':status'] = $status_filter;
}

if (!empty($search)) {
    $sql .= " AND (i.invoice_number LIKE :search OR i.title LIKE :search OR c.email LIKE :search OR c.first_name LIKE :search OR c.last_name LIKE :search)";
    $search_param = '%' . $search . '%';
    $params[':search'] = $search_param;
}

$sql .= " ORDER BY i.created_at DESC";

// Get invoices
$stmt = $db->prepare($sql);
foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}
$stmt->execute();
$invoices = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get statistics
$stats_sql = "SELECT 
    COUNT(*) as total_invoices,
    SUM(CASE WHEN status = 'paid' THEN total_amount ELSE 0 END) as paid_amount,
    SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent_invoices,
    SUM(CASE WHEN status = 'paid' THEN 1 ELSE 0 END) as paid_invoices,
    SUM(CASE WHEN status = 'overdue' THEN 1 ELSE 0 END) as overdue_invoices
FROM invoices WHERE user_id = :user_id";

$stats_stmt = $db->prepare($stats_sql);
$stats_stmt->bindParam(':user_id', $_SESSION['user_id']);
$stats_stmt->execute();
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Handle invoice creation
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_invoice'])) {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $customer_email = trim($_POST['customer_email']);
    $customer_name = trim($_POST['customer_name']);
    $items = json_decode($_POST['items'], true);
    $currency = $_POST['currency'];
    $tax_rate = floatval($_POST['tax_rate']);
    $discount_amount = floatval($_POST['discount_amount']);
    $due_date = $_POST['due_date'];
    $notes = trim($_POST['notes']);
    $terms = trim($_POST['terms']);
    
    // Validation
    if (empty($title) || empty($customer_email) || empty($items)) {
        $errors[] = 'Title, customer email, and at least one item are required';
    }
    
    if (!filter_var($customer_email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Invalid email format';
    }
    
    // Calculate totals
    $subtotal = 0;
    foreach ($items as $item) {
        $subtotal += $item['quantity'] * $item['unit_price'];
    }
    
    $tax_amount = $subtotal * ($tax_rate / 100);
    $total_amount = $subtotal + $tax_amount - $discount_amount;
    
    // Create invoice
    if (empty($errors)) {
        try {
            $db->beginTransaction();
            
            // Create or get customer
            $customer_id = createOrUpdateCustomer($db, $_SESSION['user_id'], $customer_email, $customer_name);
            
            // Generate invoice number
            $invoice_number = generateInvoiceNumber($db, $_SESSION['user_id']);
            
            $sql = "INSERT INTO invoices 
                    (user_id, customer_id, invoice_number, title, description, items, subtotal, tax_rate, 
                     tax_amount, discount_amount, total_amount, currency, due_date, notes, terms, status) 
                    VALUES 
                    (:user_id, :customer_id, :invoice_number, :title, :description, :items, :subtotal, :tax_rate, 
                     :tax_amount, :discount_amount, :total_amount, :currency, :due_date, :notes, :terms, 'draft')";
            
            $stmt = $db->prepare($sql);
            $stmt->bindParam(':user_id', $_SESSION['user_id']);
            $stmt->bindParam(':customer_id', $customer_id);
            $stmt->bindParam(':invoice_number', $invoice_number);
            $stmt->bindParam(':title', $title);
            $stmt->bindParam(':description', $description);
            $stmt->bindParam(':items', json_encode($items));
            $stmt->bindParam(':subtotal', $subtotal);
            $stmt->bindParam(':tax_rate', $tax_rate);
            $stmt->bindParam(':tax_amount', $tax_amount);
            $stmt->bindParam(':discount_amount', $discount_amount);
            $stmt->bindParam(':total_amount', $total_amount);
            $stmt->bindParam(':currency', $currency);
            $stmt->bindParam(':due_date', $due_date);
            $stmt->bindParam(':notes', $notes);
            $stmt->bindParam(':terms', $terms);
            
            if ($stmt->execute()) {
                $db->commit();
                $success = 'Invoice created successfully!';
                
                header('Location: invoices.php?success=created');
                exit();
            } else {
                $db->rollback();
                $errors[] = 'Failed to create invoice. Please try again.';
            }
        } catch(PDOException $exception) {
            $db->rollback();
            $errors[] = 'Database error: ' . $exception->getMessage();
        }
    }
}

// Handle invoice actions
if (isset($_GET['action']) && isset($_GET['id'])) {
    $invoice_id = intval($_GET['id']);
    $action = $_GET['action'];
    
    try {
        switch ($action) {
            case 'send':
                $sql = "UPDATE invoices SET status = 'sent' WHERE id = :id AND user_id = :user_id";
                $stmt = $db->prepare($sql);
                $stmt->bindParam(':id', $invoice_id);
                $stmt->bindParam(':user_id', $_SESSION['user_id']);
                $stmt->execute();
                header('Location: invoices.php?success=sent');
                exit();
                
            case 'mark_paid':
                $sql = "UPDATE invoices SET status = 'paid', paid_date = NOW() WHERE id = :id AND user_id = :user_id";
                $stmt = $db->prepare($sql);
                $stmt->bindParam(':id', $invoice_id);
                $stmt->bindParam(':user_id', $_SESSION['user_id']);
                $stmt->execute();
                header('Location: invoices.php?success=paid');
                exit();
                
            case 'download_pdf':
                // Generate PDF and download
                generateInvoicePDF($db, $invoice_id, $_SESSION['user_id']);
                exit();
        }
    } catch(PDOException $exception) {
        $error = 'Error updating invoice: ' . $exception->getMessage();
    }
}

// Helper functions
function createOrUpdateCustomer($db, $user_id, $email, $name, $phone = '') {
    $customer_ref = 'CUST_' . substr(md5($email), 0, 8);
    
    $check_sql = "SELECT id FROM customers WHERE user_id = :user_id AND email = :email";
    $check_stmt = $db->prepare($check_sql);
    $check_stmt->bindParam(':user_id', $user_id);
    $check_stmt->bindParam(':email', $email);
    $check_stmt->execute();
    
    if ($check_stmt->rowCount() > 0) {
        return $check_stmt->fetch()['id'];
    } else {
        $name_parts = explode(' ', $name, 2);
        $first_name = $name_parts[0] ?? '';
        $last_name = $name_parts[1] ?? '';
        
        $insert_sql = "INSERT INTO customers (user_id, customer_ref, email, first_name, last_name, phone) 
                       VALUES (:user_id, :customer_ref, :email, :first_name, :last_name, :phone)";
        
        $insert_stmt = $db->prepare($insert_sql);
        $insert_stmt->bindParam(':user_id', $user_id);
        $insert_stmt->bindParam(':customer_ref', $customer_ref);
        $insert_stmt->bindParam(':email', $email);
        $insert_stmt->bindParam(':first_name', $first_name);
        $insert_stmt->bindParam(':last_name', $last_name);
        $insert_stmt->bindParam(':phone', $phone);
        $insert_stmt->execute();
        
        return $db->lastInsertId();
    }
}

function generateInvoiceNumber($db, $user_id) {
    $prefix = 'INV';
    $year = date('Y');
    $month = date('m');
    
    // Get current month invoice count
    $sql = "SELECT COUNT(*) as count FROM invoices 
            WHERE user_id = :user_id AND YEAR(created_at) = YEAR(NOW()) AND MONTH(created_at) = MONTH(NOW())";
    $stmt = $db->prepare($sql);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $count = $stmt->fetch()['count'] + 1;
    
    return sprintf('%s-%s-%s-%04d', $prefix, $year, $month, $count);
}

function generateInvoicePDF($db, $invoice_id, $user_id) {
    // Get invoice details
    $sql = "SELECT i.*, u.first_name, u.last_name, u.business_name, u.email as business_email, 
                   u.phone as business_phone, u.address as business_address,
                   c.first_name as customer_first_name, c.last_name as customer_last_name, 
                   c.email as customer_email, c.phone as customer_phone, c.address as customer_address
            FROM invoices i
            JOIN users u ON i.user_id = u.id
            LEFT JOIN customers c ON i.customer_id = c.id
            WHERE i.id = :id AND i.user_id = :user_id";
    
    $stmt = $db->prepare($sql);
    $stmt->bindParam(':id', $invoice_id);
    $stmt->bindParam(':user_id', $user_id);
    $stmt->execute();
    $invoice = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$invoice) {
        die('Invoice not found');
    }
    
    // Create PDF content (simplified version)
    $pdf_content = createPDFContent($invoice);
    
    // Set headers for PDF download
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="invoice_' . $invoice['invoice_number'] . '.pdf"');
    header('Content-Length: ' . strlen($pdf_content));
    
    echo $pdf_content;
}

function createPDFContent($invoice) {
    // This is a simplified PDF generation
    // In production, use a proper PDF library like TCPDF or DomPDF
    
    $business_name = $invoice['business_name'] ?: $invoice['first_name'] . ' ' . $invoice['last_name'];
    $customer_name = $invoice['customer_first_name'] ? 
        $invoice['customer_first_name'] . ' ' . $invoice['customer_last_name'] : 'Customer';
    
    $items = json_decode($invoice['items'], true);
    
    $html = "
    <html>
    <head>
        <style>
            body { font-family: Arial, sans-serif; margin: 20px; }
            .header { text-align: center; margin-bottom: 30px; }
            .invoice-details { margin-bottom: 30px; }
            .items-table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
            .items-table th, .items-table td { border: 1px solid #ddd; padding: 8px; text-align: left; }
            .items-table th { background-color: #f2f2f2; }
            .totals { text-align: right; margin-top: 20px; }
            .footer { margin-top: 50px; text-align: center; font-size: 12px; color: #666; }
        </style>
    </head>
    <body>
        <div class='header'>
            <h1>INVOICE</h1>
            <h2>$business_name</h2>
            <p>Invoice #: {$invoice['invoice_number']}</p>
            <p>Date: " . date('M j, Y', strtotime($invoice['created_at'])) . "</p>
        </div>
        
        <div class='invoice-details'>
            <div style='float: left; width: 50%;'>
                <h3>Bill To:</h3>
                <p>$customer_name<br>
                " . ($invoice['customer_address'] ?: 'N/A') . "<br>
                " . ($invoice['customer_email'] ?: 'N/A') . "<br>
                " . ($invoice['customer_phone'] ?: 'N/A') . "
                </p>
            </div>
            <div style='float: right; width: 50%;'>
                <h3>Payment Details:</h3>
                <p>Due Date: " . ($invoice['due_date'] ? date('M j, Y', strtotime($invoice['due_date'])) : 'N/A') . "<br>
                Status: " . ucfirst($invoice['status']) . "<br>
                Currency: {$invoice['currency']}
                </p>
            </div>
            <div style='clear: both;'></div>
        </div>
        
        <h3>{$invoice['title']}</h3>
        " . ($invoice['description'] ? "<p>{$invoice['description']}</p>" : "") . "
        
        <table class='items-table'>
            <thead>
                <tr>
                    <th>Description</th>
                    <th>Quantity</th>
                    <th>Unit Price</th>
                    <th>Total</th>
                </tr>
            </thead>
            <tbody>";
    
    foreach ($items as $item) {
        $html .= "
                <tr>
                    <td>{$item['description']}</td>
                    <td>{$item['quantity']}</td>
                    <td>{$invoice['currency']} " . number_format($item['unit_price'], 2) . "</td>
                    <td>{$invoice['currency']} " . number_format($item['quantity'] * $item['unit_price'], 2) . "</td>
                </tr>";
    }
    
    $html .= "
            </tbody>
        </table>
        
        <div class='totals'>
            <p>Subtotal: {$invoice['currency']} " . number_format($invoice['subtotal'], 2) . "</p>
            <p>Tax ({$invoice['tax_rate']}%): {$invoice['currency']} " . number_format($invoice['tax_amount'], 2) . "</p>
            <p>Discount: {$invoice['currency']} " . number_format($invoice['discount_amount'], 2) . "</p>
            <h3>Total: {$invoice['currency']} " . number_format($invoice['total_amount'], 2) . "</h3>
        </div>
        
        " . ($invoice['notes'] ? "<h4>Notes</h4><p>{$invoice['notes']}</p>" : "") . "
        " . ($invoice['terms'] ? "<h4>Terms</h4><p>{$invoice['terms']}</p>" : "") . "
        
        <div class='footer'>
            <p>Thank you for your business!</p>
            <p>This is a computer-generated invoice and is valid without signature.</p>
        </div>
    </body>
    </html>";
    
    // Convert HTML to PDF (simplified - in production use proper library)
    return $html;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Invoices - Africa Crypto Payment</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
            --primary-color: #6366f1;
            --secondary-color: #8b5cf6;
            --accent-color: #ec4899;
            --success-color: #10b981;
            --warning-color: #f59e0b;
            --danger-color: #ef4444;
            --dark-bg: #0f172a;
            --sidebar-bg: #1e293b;
        }
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: #f8fafc;
        }
        
        .sidebar {
            background: var(--sidebar-bg);
            min-height: 100vh;
            position: fixed;
            left: 0;
            top: 0;
            width: 250px;
            z-index: 1000;
            transition: all 0.3s ease;
        }
        
        .sidebar-header {
            padding: 1.5rem;
            background: var(--primary-color);
            color: white;
            text-align: center;
        }
        
        .sidebar-menu {
            padding: 1rem 0;
        }
        
        .sidebar-item {
            display: block;
            padding: 0.75rem 1.5rem;
            color: #cbd5e1;
            text-decoration: none;
            transition: all 0.3s ease;
            border-left: 3px solid transparent;
        }
        
        .sidebar-item:hover {
            background: rgba(99, 102, 241, 0.1);
            color: white;
            border-left-color: var(--primary-color);
        }
        
        .sidebar-item.active {
            background: rgba(99, 102, 241, 0.2);
            color: white;
            border-left-color: var(--primary-color);
        }
        
        .main-content {
            margin-left: 250px;
            padding: 2rem;
        }
        
        .page-header {
            background: white;
            padding: 2rem;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 2rem;
        }
        
        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            border-left: 4px solid var(--primary-color);
        }
        
        .stats-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .stats-card.success {
            border-left-color: var(--success-color);
        }
        
        .stats-card.warning {
            border-left-color: var(--warning-color);
        }
        
        .stats-card.danger {
            border-left-color: var(--danger-color);
        }
        
        .invoice-card {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            margin-bottom: 1rem;
            transition: all 0.3s ease;
            border-left: 4px solid transparent;
        }
        
        .invoice-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .invoice-card.draft {
            border-left-color: var(--primary-color);
        }
        
        .invoice-card.sent {
            border-left-color: var(--warning-color);
        }
        
        .invoice-card.paid {
            border-left-color: var(--success-color);
        }
        
        .invoice-card.overdue {
            border-left-color: var(--danger-color);
        }
        
        .badge {
            padding: 0.5rem 1rem;
            border-radius: 25px;
            font-weight: 600;
            font-size: 0.75rem;
        }
        
        .badge-success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-color);
        }
        
        .badge-warning {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning-color);
        }
        
        .badge-danger {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
        }
        
        .badge-primary {
            background: rgba(99, 102, 241, 0.1);
            color: var(--primary-color);
        }
        
        .btn-gradient {
            background: linear-gradient(45deg, var(--primary-color), var(--secondary-color));
            color: white;
            border: none;
            padding: 12px 30px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        
        .btn-gradient:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(99, 102, 241, 0.3);
            color: white;
        }
        
        .invoice-items {
            background: #f8fafc;
            padding: 0.75rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }
        
        .invoice-totals {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem;
            border-radius: 10px;
            text-align: right;
        }
        
        .mobile-toggle {
            display: none;
            position: fixed;
            top: 1rem;
            left: 1rem;
            z-index: 1001;
            background: var(--primary-color);
            color: white;
            border: none;
            border-radius: 10px;
            padding: 0.75rem;
        }
        
        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
                padding: 1rem;
            }
            
            .mobile-toggle {
                display: block;
            }
        }
    </style>
</head>
<body>
    <!-- Mobile Toggle -->
    <button class="mobile-toggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>
    
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <h4><i class="fas fa-coins"></i> Africa Crypto</h4>
            <small>Payment Gateway</small>
        </div>
        
        <div class="sidebar-menu">
            <a href="dashboard.php" class="sidebar-item">
                <i class="fas fa-tachometer-alt"></i> Dashboard
            </a>
            <a href="payment-links.php" class="sidebar-item">
                <i class="fas fa-link"></i> Payment Links
            </a>
            <a href="transactions.php" class="sidebar-item">
                <i class="fas fa-exchange-alt"></i> Transactions
            </a>
            <a href="subscriptions.php" class="sidebar-item">
                <i class="fas fa-sync"></i> Subscriptions
            </a>
            <a href="customers.php" class="sidebar-item">
                <i class="fas fa-users"></i> Customers
            </a>
            <a href="invoices.php" class="sidebar-item active">
                <i class="fas fa-file-invoice"></i> Invoices
            </a>
            <a href="currency-exchange.php" class="sidebar-item">
                <i class="fas fa-exchange-alt"></i> Exchange Rates
            </a>
            <a href="analytics.php" class="sidebar-item">
                <i class="fas fa-chart-line"></i> Analytics
            </a>
            <a href="settings.php" class="sidebar-item">
                <i class="fas fa-cog"></i> Settings
            </a>
            <a href="logout.php" class="sidebar-item">
                <i class="fas fa-sign-out-alt"></i> Logout
            </a>
        </div>
    </aside>
    
    <!-- Main Content -->
    <main class="main-content">
        <!-- Page Header -->
        <div class="page-header">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h2><i class="fas fa-file-invoice"></i> Invoices</h2>
                    <p class="text-muted mb-0">Create and manage professional invoices for your customers</p>
                </div>
                <div>
                    <button class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#createInvoiceModal">
                        <i class="fas fa-plus"></i> Create Invoice
                    </button>
                </div>
            </div>
        </div>
        
        <?php if (isset($_GET['success'])): ?>
            <?php if ($_GET['success'] == 'created'): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> Invoice created successfully!
                </div>
            <?php elseif ($_GET['success'] == 'sent'): ?>
                <div class="alert alert-success">
                    <i class="fas fa-paper-plane"></i> Invoice sent successfully!
                </div>
            <?php elseif ($_GET['success'] == 'paid'): ?>
                <div class="alert alert-success">
                    <i class="fas fa-check-circle"></i> Invoice marked as paid!
                </div>
            <?php endif; ?>
        <?php endif; ?>
        
        <?php if (isset($error)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-triangle"></i> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>
        
        <!-- Statistics Cards -->
        <div class="row mb-4">
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card">
                    <h6>Total Invoices</h6>
                    <h3><?php echo number_format($stats['total_invoices']); ?></h3>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card success">
                    <h6>Paid Amount</h6>
                    <h3>$<?php echo number_format($stats['paid_amount'], 2); ?></h3>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card warning">
                    <h6>Sent Invoices</h6>
                    <h3><?php echo number_format($stats['sent_invoices']); ?></h3>
                </div>
            </div>
            
            <div class="col-lg-3 col-md-6 mb-3">
                <div class="stats-card danger">
                    <h6>Overdue</h6>
                    <h3><?php echo number_format($stats['overdue_invoices']); ?></h3>
                </div>
            </div>
        </div>
        
        <!-- Invoices List -->
        <div class="invoice-section">
            <?php if (empty($invoices)): ?>
                <div class="text-center py-5">
                    <i class="fas fa-file-invoice" style="font-size: 4rem; color: #cbd5e1;"></i>
                    <h4 class="mt-3">No invoices yet</h4>
                    <p class="text-muted">Create your first invoice to start billing your customers</p>
                    <button class="btn btn-gradient" data-bs-toggle="modal" data-bs-target="#createInvoiceModal">
                        <i class="fas fa-plus"></i> Create Your First Invoice
                    </button>
                </div>
            <?php else: ?>
                <?php foreach ($invoices as $invoice): ?>
                    <?php
                    $status_class = $invoice['status'];
                    $status_badge = 'badge-primary';
                    $status_text = 'Draft';
                    
                    if ($invoice['status'] === 'sent') {
                        $status_class = 'sent';
                        $status_badge = 'badge-warning';
                        $status_text = 'Sent';
                    } elseif ($invoice['status'] === 'paid') {
                        $status_class = 'paid';
                        $status_badge = 'badge-success';
                        $status_text = 'Paid';
                    } elseif ($invoice['status'] === 'overdue') {
                        $status_class = 'overdue';
                        $status_badge = 'badge-danger';
                        $status_text = 'Overdue';
                    }
                    ?>
                    
                    <div class="invoice-card <?php echo $status_class; ?>">
                        <div class="row align-items-center">
                            <div class="col-md-8">
                                <div class="d-flex align-items-start mb-2">
                                    <h5 class="mb-0">
                                        <?php echo htmlspecialchars($invoice['title']); ?>
                                        <span class="badge <?php echo $status_badge; ?> ms-2"><?php echo $status_text; ?></span>
                                    </h5>
                                    <small class="text-muted ms-3">#<?php echo htmlspecialchars($invoice['invoice_number']); ?></small>
                                </div>
                                
                                <?php if (!empty($invoice['description'])): ?>
                                    <p class="text-muted mb-2"><?php echo htmlspecialchars($invoice['description']); ?></p>
                                <?php endif; ?>
                                
                                <div class="invoice-items">
                                    <div class="row">
                                        <div class="col-md-4">
                                            <strong>Customer:</strong><br>
                                            <?php echo htmlspecialchars($invoice['first_name'] . ' ' . $invoice['last_name']); ?><br>
                                            <small class="text-muted"><?php echo htmlspecialchars($invoice['customer_email']); ?></small>
                                        </div>
                                        <div class="col-md-4">
                                            <strong>Invoice Details:</strong><br>
                                            Created: <?php echo date('M j, Y', strtotime($invoice['created_at'])); ?><br>
                                            <small class="text-muted">
                                                <?php echo $invoice['due_date'] ? 'Due: ' . date('M j, Y', strtotime($invoice['due_date'])) : 'No due date'; ?>
                                            </small>
                                        </div>
                                        <div class="col-md-4">
                                            <strong>Amount:</strong><br>
                                            <h5><?php echo $invoice['currency']; ?> <?php echo number_format($invoice['total_amount'], 2); ?></h5>
                                            <small class="text-muted">
                                                Subtotal: <?php echo number_format($invoice['subtotal'], 2); ?>
                                                <?php if ($invoice['tax_amount'] > 0): ?>
                                                    | Tax: <?php echo number_format($invoice['tax_amount'], 2); ?>
                                                <?php endif; ?>
                                            </small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <div class="col-md-4 text-end">
                                <div class="invoice-totals mb-3">
                                    <h6>Total Amount</h6>
                                    <h4><?php echo $invoice['currency']; ?> <?php echo number_format($invoice['total_amount'], 2); ?></h4>
                                </div>
                                
                                <div class="d-flex flex-column gap-2">
                                    <a href="?action=download_pdf&id=<?php echo $invoice['id']; ?>" class="btn btn-sm btn-outline-primary">
                                        <i class="fas fa-download"></i> Download PDF
                                    </a>
                                    
                                    <?php if ($invoice['status'] === 'draft'): ?>
                                        <a href="?action=send&id=<?php echo $invoice['id']; ?>" class="btn btn-sm btn-outline-warning">
                                            <i class="fas fa-paper-plane"></i> Send Invoice
                                        </a>
                                    <?php endif; ?>
                                    
                                    <?php if ($invoice['status'] !== 'paid'): ?>
                                        <a href="?action=mark_paid&id=<?php echo $invoice['id']; ?>" class="btn btn-sm btn-outline-success">
                                            <i class="fas fa-check"></i> Mark as Paid
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </main>
    
    <!-- Create Invoice Modal -->
    <div class="modal fade" id="createInvoiceModal" tabindex="-1">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Create New Invoice</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" id="invoiceForm">
                    <div class="modal-body">
                        <?php if (!empty($errors)): ?>
                            <div class="alert alert-danger">
                                <i class="fas fa-exclamation-triangle"></i>
                                <?php foreach ($errors as $error): ?>
                                    <div><?php echo htmlspecialchars($error); ?></div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Invoice Title *</label>
                                    <input type="text" class="form-control" name="title" required>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Customer Email *</label>
                                    <input type="email" class="form-control" name="customer_email" required>
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Customer Name</label>
                                    <input type="text" class="form-control" name="customer_name">
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Currency</label>
                                    <select class="form-select" name="currency">
                                        <option value="USD">USD - US Dollar</option>
                                        <option value="NGN">NGN - Nigerian Naira</option>
                                        <option value="GHS">GHS - Ghanaian Cedi</option>
                                        <option value="XOF">XOF - West African CFA</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea class="form-control" name="description" rows="2"></textarea>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Invoice Items *</label>
                            <div id="itemsContainer">
                                <div class="row item-row mb-2">
                                    <div class="col-md-6">
                                        <input type="text" class="form-control" placeholder="Description" name="item_description[]" required>
                                    </div>
                                    <div class="col-md-2">
                                        <input type="number" class="form-control" placeholder="Qty" name="item_quantity[]" min="1" value="1" required>
                                    </div>
                                    <div class="col-md-2">
                                        <input type="number" class="form-control" placeholder="Price" name="item_price[]" step="0.01" min="0" required>
                                    </div>
                                    <div class="col-md-2">
                                        <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeItem(this)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary" onclick="addItem()">
                                <i class="fas fa-plus"></i> Add Item
                            </button>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label">Tax Rate (%)</label>
                                    <input type="number" class="form-control" name="tax_rate" value="0" min="0" max="100" step="0.1">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label">Discount Amount</label>
                                    <input type="number" class="form-control" name="discount_amount" value="0" min="0" step="0.01">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label">Due Date</label>
                                    <input type="date" class="form-control" name="due_date">
                                </div>
                            </div>
                            <div class="col-md-3">
                                <div class="mb-3">
                                    <label class="form-label">Total (Auto)</label>
                                    <input type="text" class="form-control" id="totalAmount" readonly value="0.00">
                                </div>
                            </div>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Notes</label>
                                    <textarea class="form-control" name="notes" rows="2"></textarea>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label class="form-label">Terms & Conditions</label>
                                    <textarea class="form-control" name="terms" rows="2"></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="create_invoice" class="btn btn-gradient">
                            <i class="fas fa-plus"></i> Create Invoice
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Toggle sidebar for mobile
        function toggleSidebar() {
            const sidebar = document.getElementById('sidebar');
            sidebar.classList.toggle('show');
        }
        
        // Add/remove invoice items
        let itemCount = 1;
        
        function addItem() {
            itemCount++;
            const container = document.getElementById('itemsContainer');
            const newItem = document.createElement('div');
            newItem.className = 'row item-row mb-2';
            newItem.innerHTML = `
                <div class="col-md-6">
                    <input type="text" class="form-control" placeholder="Description" name="item_description[]" required>
                </div>
                <div class="col-md-2">
                    <input type="number" class="form-control" placeholder="Qty" name="item_quantity[]" min="1" value="1" required>
                </div>
                <div class="col-md-2">
                    <input type="number" class="form-control" placeholder="Price" name="item_price[]" step="0.01" min="0" required onchange="calculateTotal()">
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-sm btn-outline-danger" onclick="removeItem(this)">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            `;
            container.appendChild(newItem);
        }
        
        function removeItem(button) {
            const row = button.closest('.item-row');
            if (document.querySelectorAll('.item-row').length > 1) {
                row.remove();
                calculateTotal();
            }
        }
        
        function calculateTotal() {
            let subtotal = 0;
            const items = document.querySelectorAll('.item-row');
            
            items.forEach(item => {
                const quantity = parseFloat(item.querySelector('input[name="item_quantity[]"]').value) || 0;
                const price = parseFloat(item.querySelector('input[name="item_price[]"]').value) || 0;
                subtotal += quantity * price;
            });
            
            const taxRate = parseFloat(document.querySelector('input[name="tax_rate"]').value) || 0;
            const discount = parseFloat(document.querySelector('input[name="discount_amount"]').value) || 0;
            
            const taxAmount = subtotal * (taxRate / 100);
            const total = subtotal + taxAmount - discount;
            
            document.getElementById('totalAmount').value = total.toFixed(2);
        }
        
        // Add event listeners for auto-calculation
        document.addEventListener('DOMContentLoaded', function() {
            document.getElementById('invoiceForm').addEventListener('input', function(e) {
                if (e.target.name === 'item_quantity[]' || e.target.name === 'item_price[]' || 
                    e.target.name === 'tax_rate' || e.target.name === 'discount_amount') {
                    calculateTotal();
                }
            });
        });
        
        // Auto-refresh invoice data every 5 minutes
        setInterval(() => {
            console.log('Refreshing invoice data...');
            // In production, this would make an AJAX call to refresh data
        }, 300000);
    </script>
</body>
</html>
