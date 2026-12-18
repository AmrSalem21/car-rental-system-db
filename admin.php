<?php
require 'db.php';

$message = "";

// 1. تسجيل سيارة جديدة (Register a new car)
if (isset($_POST['add_car'])) {
    $plate_id     = trim($_POST['plate_id']);
    $brand        = trim($_POST['brand']);
    $model        = trim($_POST['model']);
    $year         = (int)$_POST['year'];
    $color        = trim($_POST['color']);
    $category     = trim($_POST['category']);
    $transmission = $_POST['transmission'];
    $daily_rate   = (float)$_POST['daily_rate'];
    $status       = $_POST['status'];
    $office_id    = (int)$_POST['office_id'];

    $stmt = $conn->prepare("INSERT INTO Cars (plate_id, brand, model, year, color, category, transmission, daily_rate, status, office_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssisssdsi", $plate_id, $brand, $model, $year, $color, $category, $transmission, $daily_rate, $status, $office_id);

    if ($stmt->execute()) {
        $message = "New car ($plate_id) registered successfully.";
    } else {
        $message = "Error: Plate ID already exists or invalid data.";
    }
}

// 2. تحديث حالة السيارة (Update car status)
if (isset($_POST['update_status'])) {
    $car_id = (int)$_POST['car_id'];
    $status = $_POST['new_status'];

    $stmt = $conn->prepare("UPDATE Cars SET status = ? WHERE car_id = ?");
    $stmt->bind_param("si", $status, $car_id);
    if ($stmt->execute()) {
        $message = "Car #$car_id status updated to $status.";
    }
}

// 3. أتمتة استلام السيارة (Pick Up Procedure)
if (isset($_POST['pickup_res'])) {
    $res_id = (int)$_POST['reservation_id'];
    $car_id = (int)$_POST['car_id'];

    $conn->query("UPDATE Reservations SET status = 'Picked Up' WHERE reservation_id = $res_id");
    $conn->query("UPDATE Cars SET status = 'Rented' WHERE car_id = $car_id");
    $message = "Reservation #$res_id marked as Picked Up. Car status set to Rented.";
}

// 4. أتمتة إرجاع السيارة (Return Procedure)
if (isset($_POST['return_res'])) {
    $res_id           = (int)$_POST['reservation_id'];
    $car_id           = (int)$_POST['car_id'];
    $return_office_id = (int)$_POST['return_office_id'];

    $conn->query("UPDATE Reservations SET status = 'Returned' WHERE reservation_id = $res_id");
    $conn->query("UPDATE Cars SET status = 'Active', office_id = $return_office_id WHERE car_id = $car_id");
    $message = "Reservation #$res_id marked as Returned. Car status set to Active at Return Office.";
}

// جلب الفروع
$offices_res = $conn->query("SELECT office_id, office_name, country, city FROM Offices ORDER BY country, city");
$offices = [];
while ($o = $offices_res->fetch_assoc()) {
    $offices[] = $o;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Admin - Fleet & Reservation Operations</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f4f6f8; }
        .nav { background: #222; padding: 10px 15px; margin-bottom: 20px; }
        .nav a { color: #fff; text-decoration: none; margin-right: 15px; font-weight: bold; }
        .box { background: #fff; padding: 15px; border: 1px solid #ccc; margin-bottom: 20px; }
        .grid { display: grid; grid-template-columns: repeat(5, 1fr); gap: 10px; }
        input, select { padding: 6px; width: 100%; box-sizing: border-box; }
        table { width: 100%; border-collapse: collapse; background: #fff; margin-bottom: 20px; }
        th, td { border: 1px solid #ccc; padding: 8px; text-align: left; font-size: 14px; }
        th { background: #e9ecef; }
        button { padding: 6px 12px; background: #0056b3; color: #fff; border: none; cursor: pointer; }
        .msg { padding: 10px; background: #d4edda; border: 1px solid #c3e6cb; color: #155724; margin-bottom: 15px; font-weight: bold; }
    </style>
</head>
<body>

<div class="nav">
    <a href="index.php">Customer Account</a>
    <a href="search.php">Search & Reserve Cars</a>
    <a href="admin.php">Admin & Operations</a>
    <a href="reports.php">Reports</a>
</div>

<h2>Admin Panel - Cars & Reservation Operations</h2>
<?php if ($message) echo "<div class='msg'>$message</div>"; ?>

<!-- 1. تسجيل سيارة جديدة -->
<div class="box">
    <h3>Register New Car</h3>
    <form method="POST">
        <div class="grid">
            <div><label>Plate ID:</label><input type="text" name="plate_id" required placeholder="XYZ-999"></div>
            <div><label>Brand:</label><input type="text" name="brand" required placeholder="Toyota"></div>
            <div><label>Model:</label><input type="text" name="model" required placeholder="Camry"></div>
            <div><label>Year:</label><input type="number" name="year" required value="2025"></div>
            <div><label>Color:</label><input type="text" name="color" required placeholder="White"></div>
            <div><label>Category:</label><input type="text" name="category" required placeholder="Sedan"></div>
            <div>
                <label>Transmission:</label>
                <select name="transmission">
                    <option value="Automatic">Automatic</option>
                    <option value="Manual">Manual</option>
                </select>
            </div>
            <div><label>Daily Rate ($):</label><input type="number" step="0.01" name="daily_rate" required placeholder="60.00"></div>
            <div>
                <label>Initial Status:</label>
                <select name="status">
                    <option value="Active">Active</option>
                    <option value="Out of Service">Out of Service</option>
                </select>
            </div>
            <div>
                <label>Office:</label>
                <select name="office_id" required>
                    <?php foreach ($offices as $o): ?>
                        <option value="<?= $o['office_id'] ?>"><?= htmlspecialchars($o['office_name'] . " (" . $o['country'] . ")") ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
        <br>
        <button type="submit" name="add_car" style="background:#28a745;">Register Car</button>
    </form>
</div>

<!-- 2. عرض جميع السيارات وتحديث حالتها -->
<h3>All Cars & Update Car Status</h3>
<table>
    <tr>
        <th>ID</th>
        <th>Plate ID</th>
        <th>Brand & Model</th>
        <th>Year / Color</th>
        <th>Category / Trans.</th>
        <th>Daily Rate</th>
        <th>Current Office</th>
        <th>Current Status</th>
        <th>Update Status</th>
    </tr>
    <?php
    $cars_res = $conn->query("SELECT c.*, o.office_name FROM Cars c JOIN Offices o ON c.office_id = o.office_id ORDER BY c.car_id");
    while ($c = $cars_res->fetch_assoc()):
    ?>
    <tr>
        <td><?= $c['car_id'] ?></td>
        <td><?= htmlspecialchars($c['plate_id']) ?></td>
        <td><?= htmlspecialchars($c['brand'] . " " . $c['model']) ?></td>
        <td><?= $c['year'] ?> / <?= htmlspecialchars($c['color']) ?></td>
        <td><?= htmlspecialchars($c['category'] . " / " . $c['transmission']) ?></td>
        <td>$<?= $c['daily_rate'] ?></td>
        <td><?= htmlspecialchars($c['office_name']) ?></td>
        <td><strong><?= $c['status'] ?></strong></td>
        <td>
            <form method="POST" style="display:flex; gap:5px;">
                <input type="hidden" name="car_id" value="<?= $c['car_id'] ?>">
                <select name="new_status" style="width:135px;">
                    <option value="Active" <?= $c['status'] == 'Active' ? 'selected' : '' ?>>Active</option>
                    <option value="Out of Service" <?= $c['status'] == 'Out of Service' ? 'selected' : '' ?>>Out of Service</option>
                    <option value="Rented" <?= $c['status'] == 'Rented' ? 'selected' : '' ?>>Rented</option>
                </select>
                <button type="submit" name="update_status">Update</button>
            </form>
        </td>
    </tr>
    <?php endwhile; ?>
</table>

<!-- 3. أتمتة الاستلام والإرجاع للحجوزات -->
<h3>Manage Reservations (Pick Up & Return)</h3>
<table>
    <tr>
        <th>Res. ID</th>
        <th>Customer</th>
        <th>Car (Plate)</th>
        <th>Pickup Office</th>
        <th>Return Office</th>
        <th>Dates</th>
        <th>Status</th>
        <th>Action</th>
    </tr>
    <?php
    $res_list = $conn->query("SELECT r.*, cu.full_name, c.brand, c.model, c.plate_id, po.office_name AS pickup_office, ro.office_name AS return_office 
                              FROM Reservations r
                              JOIN Customers cu ON r.customer_id = cu.customer_id
                              JOIN Cars c ON r.car_id = c.car_id
                              JOIN Offices po ON r.pickup_office_id = po.office_id
                              JOIN Offices ro ON r.return_office_id = ro.office_id
                              ORDER BY r.reservation_id DESC");
    while ($r = $res_list->fetch_assoc()):
    ?>
    <tr>
        <td><?= $r['reservation_id'] ?></td>
        <td><?= htmlspecialchars($r['full_name']) ?></td>
        <td><?= htmlspecialchars($r['brand'] . " " . $r['model'] . " (" . $r['plate_id'] . ")") ?></td>
        <td><?= htmlspecialchars($r['pickup_office']) ?></td>
        <td><?= htmlspecialchars($r['return_office']) ?></td>
        <td><?= $r['pickup_date'] ?> to <?= $r['return_date'] ?></td>
        <td><strong><?= $r['status'] ?></strong></td>
        <td>
            <?php if ($r['status'] == 'Reserved'): ?>
                <form method="POST">
                    <input type="hidden" name="reservation_id" value="<?= $r['reservation_id'] ?>">
                    <input type="hidden" name="car_id" value="<?= $r['car_id'] ?>">
                    <button type="submit" name="pickup_res" style="background:#fd7e14;">Confirm Pick Up</button>
                </form>
            <?php elseif ($r['status'] == 'Picked Up'): ?>
                <form method="POST">
                    <input type="hidden" name="reservation_id" value="<?= $r['reservation_id'] ?>">
                    <input type="hidden" name="car_id" value="<?= $r['car_id'] ?>">
                    <input type="hidden" name="return_office_id" value="<?= $r['return_office_id'] ?>">
                    <button type="submit" name="return_res" style="background:#28a745;">Confirm Return</button>
                </form>
            <?php else: ?>
                Completed
            <?php endif; ?>
        </td>
    </tr>
    <?php endwhile; ?>
</table>

</body>
</html>