<?php
/**
 * Laundry Pro Admin Dashboard - Final Operational Hub
 * Includes: Auth, Search, JSON Update, and CSV Export
 */

$password = "Bandra2026";
if (!isset($_SERVER['PHP_AUTH_USER']) || $_SERVER['PHP_AUTH_PW'] != $password) {
    header('WWW-Authenticate: Basic realm="Admin"');
    header('HTTP/1.0 401 Unauthorized');
    die('Unauthorized');
}

$db_file = 'bookings.json';
$bookings = file_exists($db_file) ? json_decode(file_get_contents($db_file), true) : [];

// 1. UPDATE LOGIC
if (isset($_POST['update_order'])) {
    foreach ($bookings as &$b) {
        if ($b['id'] == $_POST['id']) {
            $b['bill_amount'] = (float)$_POST['amount'];
            $b['status'] = $_POST['status'];
        }
    }
    file_put_contents($db_file, json_encode($bookings, JSON_PRETTY_PRINT));
}

// 2. SEARCH & FILTER LOGIC
$search = $_GET['search'] ?? '';
$filtered = array_filter($bookings, function($b) use ($search) {
    return empty($search) || 
           stripos($b['name'] ?? '', $search) !== false || 
           stripos($b['phone'] ?? '', $search) !== false || 
           stripos($b['promo'] ?? '', $search) !== false ||
           stripos($b['profile'] ?? '', $search) !== false ||
           stripos($b['id'] ?? '', $search) !== false;
});

// 3. CSV EXPORT LOGIC (Triggered by button)
if (isset($_GET['export']) && $_GET['export'] == 'csv') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename=Laundry_Export_' . date('Y-m-d') . '.csv');
    $output = fopen('php://output', 'w');
    
    // Header Row
    fputcsv($output, ['ID', 'Date', 'Name', 'Phone', 'Profile', 'Service', 'Speed', 'Pickup', 'Address', 'Promo', 'Status', 'Bill']);
    
    foreach ($filtered as $row) {
        fputcsv($output, [
            $row['id'] ?? '',
            $row['date'] ?? '',
            $row['name'] ?? '',
            $row['phone'] ?? '',
            $row['profile'] ?? 'Individual',
            $row['service'] ?? '',
            $row['speed'] ?? 'Standard',
            $row['pickup'] ?? '',
            $row['address'] ?? '',
            $row['promo'] ?? '',
            $row['status'] ?? 'Pending',
            $row['bill_amount'] ?? 0
        ]);
    }
    fclose($output);
    exit();
}

$total_rev = array_sum(array_column($bookings, 'bill_amount'));
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Laundry Pro | Operational Hub</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/all.min.css">
    <style>
        body { background: #f0f2f5; font-family: 'Segoe UI', sans-serif; }
        .stats-tile { background: white; border-radius: 12px; padding: 20px; border-left: 4px solid #003366; }
        .promo-tag { background: #fff4e6; color: #d9480f; font-weight: bold; padding: 2px 8px; border-radius: 4px; font-size: 0.75rem; }
        .profile-badge { font-size: 0.7rem; padding: 2px 8px; border-radius: 50px; background: #e9ecef; color: #495057; border: 1px solid #dee2e6; }
        @media print { .no-print { display: none !important; } }
    </style>
</head>
<body class="p-4">

<div class="container">
    <div class="row mb-4 align-items-center no-print">
        <div class="col-md-6">
            <h2 class="fw-bold text-primary"><i class="fas fa-chart-line me-2"></i> Operational Hub</h2>
        </div>
        <div class="col-md-6 text-end">
            <div class="stats-tile shadow-sm d-inline-block">
                <small class="text-muted text-uppercase d-block">Monthly Revenue</small>
                <span class="h4 fw-bold">₹<?= number_format($total_rev, 2) ?></span>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 mb-4 no-print">
        <div class="card-body">
            <form method="GET" class="d-flex gap-2 align-items-center">
                <input type="text" name="search" class="form-control" placeholder="Search name, phone, promo or profile..." value="<?= htmlspecialchars($search) ?>">
                <button type="submit" class="btn btn-primary px-4">Search</button>
                <a href="admin-dashboard.php" class="btn btn-outline-secondary">Clear</a>
                <button type="submit" name="export" value="csv" class="btn btn-outline-success ms-auto">
                    <i class="fas fa-file-csv me-1"></i> Export CSV
                </button>
            </form>
        </div>
    </div>

    <div class="card shadow-sm border-0 rounded-3 overflow-hidden no-print">
        <table class="table table-hover align-middle mb-0">
            <thead class="bg-light text-muted small text-uppercase">
                <tr>
                    <th class="ps-4">Order ID</th>
                    <th>Customer & Profile</th>
                    <th>Service & Priority</th>
                    <th>Billing / Status</th>
                    <th class="text-end pe-4">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($filtered)): ?>
                    <tr><td colspan="5" class="text-center py-5 text-muted">No bookings found.</td></tr>
                <?php else: ?>
                    <?php foreach(array_reverse($filtered) as $b): ?>
                    <tr>
                        <td class="ps-4">
                            <strong>#<?= $b['id'] ?></strong><br>
                            <small class="text-muted"><?= $b['date'] ?></small>
                        </td>
                        <td>
                            <div class="fw-bold"><?= $b['name'] ?></div>
                            <div class="mb-1"><span class="profile-badge text-uppercase"><?= $b['profile'] ?? 'Individual' ?></span></div>
                            <small class="text-muted"><i class="fas fa-map-marker-alt me-1"></i><?= $b['address'] ?></small>
                        </td>
                        <td>
                            <span class="badge bg-info text-dark"><?= $b['service'] ?></span>
                            <div class="mt-1 small text-muted">
                                <i class="fas fa-shipping-fast me-1"></i><?= $b['speed'] ?? 'Standard' ?>
                            </div>
                            <?php if(!empty($b['promo'])): ?>
                                <div class="mt-1"><span class="promo-tag"><i class="fas fa-tag"></i> <?= $b['promo'] ?></span></div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <form method="POST" class="d-flex gap-1">
                                <input type="hidden" name="id" value="<?= $b['id'] ?>">
                                <input type="number" name="amount" step="0.01" class="form-control form-control-sm w-50" value="<?= $b['bill_amount'] ?>">
                                <select name="status" class="form-select form-select-sm">
                                    <option value="Pending" <?= ($b['status']??'')=='Pending'?'selected':'' ?>>Pending</option>
                                    <option value="PickedUp" <?= ($b['status']??'')=='PickedUp'?'selected':'' ?>>Picked Up</option>
                                    <option value="Delivered" <?= ($b['status']??'')=='Delivered'?'selected':'' ?>>Delivered</option>
                                </select>
                                <button type="submit" name="update_order" class="btn btn-sm btn-success"><i class="fas fa-check"></i></button>
                            </form>
                        </td>
                        <td class="text-end pe-4">
                            <div class="btn-group shadow-sm">
                                <button onclick='window.printSheet(<?= json_encode($b) ?>)' class="btn btn-sm btn-outline-dark" title="Print Invoice"><i class="fas fa-print"></i></button>
                                <a href="https://wa.me/91<?= $b['phone'] ?>" target="_blank" class="btn btn-sm btn-outline-success" title="Message Customer"><i class="fab fa-whatsapp"></i></a>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div id="printSheet" style="display:none">
    <div style="text-align:center; border-bottom: 2px solid #000; padding-bottom:10px; margin-bottom:20px;">
        <h2 style="margin-bottom:5px;">BANDRA-BKC LAUNDRY PRO</h2>
        <p style="margin:0;">Invoice / Pickup Slip</p>
        <p>Order ID: #<span id="p-id"></span> | Date: <span id="p-date"></span></p>
    </div>
    <div style="display: flex; justify-content: space-between; margin-bottom: 20px;">
        <div>
            <p><strong>Customer:</strong> <span id="p-name"></span> (<span id="p-profile"></span>)</p>
            <p><strong>Phone:</strong> <span id="p-phone"></span></p>
            <p><strong>Address:</strong> <span id="p-addr"></span></p>
        </div>
        <div style="text-align:right;">
            <p><strong>Service:</strong> <span id="p-serv"></span></p>
            <p><strong>Priority:</strong> <span id="p-speed"></span></p>
            <p><strong>Promo:</strong> <span id="p-promo"></span></p>
        </div>
    </div>
    <table border="1" width="100%" style="border-collapse: collapse; margin-top:20px;">
        <thead>
            <tr style="background:#eee;">
                <th align="left" style="padding:10px">Garment Item Description</th>
                <th width="15%">Qty</th>
                <th width="20%">Price</th>
            </tr>
        </thead>
        <tbody>
            <tr><td style="height:35px"></td><td></td><td></td></tr>
            <tr><td style="height:35px"></td><td></td><td></td></tr>
            <tr><td style="height:35px"></td><td></td><td></td></tr>
            <tr><td style="height:35px"></td><td></td><td></td></tr>
        </tbody>
    </table>
    <h3 style="text-align:right; margin-top:30px;">Total Due: ₹<span id="p-bill"></span></h3>
    <div style="margin-top:50px; border-top: 1px dashed #ccc; padding-top:10px; font-size: 12px; text-align:center;">
        <p>Thank you for choosing Laundry Pro! WhatsApp us at 919869531944</p>
    </div>
</div>

<script>
window.printSheet = function(data) {
    document.getElementById('p-id').innerText = data.id;
    document.getElementById('p-date').innerText = data.date;
    document.getElementById('p-name').innerText = data.name;
    document.getElementById('p-profile').innerText = data.profile || 'Individual';
    document.getElementById('p-phone').innerText = data.phone;
    document.getElementById('p-addr').innerText = data.address;
    document.getElementById('p-serv').innerText = data.service;
    document.getElementById('p-speed').innerText = data.speed || 'Standard';
    document.getElementById('p-promo').innerText = data.promo || 'None';
    document.getElementById('p-bill').innerText = data.bill_amount;

    const content = document.getElementById('printSheet').innerHTML;
    const originalBody = document.body.innerHTML;
    document.body.innerHTML = content;
    window.print();
    document.body.innerHTML = originalBody;
    window.location.reload();
}
</script>
</body>
</html>