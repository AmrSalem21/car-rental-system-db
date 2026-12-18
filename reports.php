<?php
require 'db.php';

// جلب قائمة العملاء للتقرير الثالث
$customers_res = $conn->query("SELECT customer_id, full_name, email FROM Customers ORDER BY full_name");
$customers = [];
while ($cu = $customers_res->fetch_assoc()) {
    $customers[] = $cu;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>System Reports</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f4f6f8; }
        .nav { background: #222; padding: 10px 15px; margin-bottom: 20px; }
        .nav a { color: #fff; text-decoration: none; margin-right: 15px; font-weight: bold; }
        .box { background: #fff; padding: 15px; border: 1px solid #ccc; margin-bottom: 25px; }
        input, select { padding: 6px; margin-right: 10px; }
        button { padding: 6px 14px; background: #0056b3; color: #fff; border: none; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; background: #fff; }
        th, td { border: 1px solid #ccc; padding: 7px; text-align: left; font-size: 13px; }
        th { background: #e9ecef; }
    </style>
</head>
<body>

<div class="nav">
    <a href="index.php">Customer Account</a>
    <a href="search.php">Search & Reserve Cars</a>
    <a href="admin.php">Admin & Operations</a>
    <a href="reports.php">Reports</a>
</div>

<h2>Basic System Reports</h2>

<!-- التقرير 1: جميع الحجوزات خلال فترة محددة شاملة بيانات السيارة والعميل -->
<div class="box">
    <h3>Report 1: All Reservations Within a Specified Period (Car & Customer Info)</h3>
    <form method="GET">
        <label>From Pickup Date:</label>
        <input type="date" name="r1_start" value="<?= htmlspecialchars($_GET['r1_start'] ?? '2026-12-01') ?>" required>
        <label>To Pickup Date:</label>
        <input type="date" name="r1_end" value="<?= htmlspecialchars($_GET['r1_end'] ?? '2026-12-31') ?>" required>
        <button type="submit" name="run_r1">Generate Report 1</button>
    </form>

    <?php if (isset($_GET['run_r1'])): ?>
        <?php
        $stmt = $conn->prepare("SELECT r.reservation_id, r.reservation_date, r.pickup_date, r.return_date, r.status, r.total_cost,
                                       cu.customer_id, cu.full_name, cu.email, cu.phone, cu.license_no, cu.country AS cust_country, cu.city AS cust_city,
                                       c.car_id, c.plate_id, c.brand, c.model, c.year, c.color, c.category, c.transmission, c.daily_rate,
                                       po.office_name AS pickup_office, ro.office_name AS return_office
                                FROM Reservations r
                                JOIN Customers cu ON r.customer_id = cu.customer_id
                                JOIN Cars c ON r.car_id = c.car_id
                                JOIN Offices po ON r.pickup_office_id = po.office_id
                                JOIN Offices ro ON r.return_office_id = ro.office_id
                                WHERE r.pickup_date BETWEEN ? AND ?
                                ORDER BY r.pickup_date ASC");
        $stmt->bind_param("ss", $_GET['r1_start'], $_GET['r1_end']);
        $stmt->execute();
        $res1 = $stmt->get_result();
        ?>
        <table>
            <tr>
                <th>Res ID</th>
                <th>Dates (Pickup - Return)</th>
                <th>Offices (Pickup -> Return)</th>
                <th>Status / Cost</th>
                <th>Customer Info</th>
                <th>Car Info</th>
            </tr>
            <?php while ($row = $res1->fetch_assoc()): ?>
            <tr>
                <td><?= $row['reservation_id'] ?></td>
                <td><?= $row['pickup_date'] ?> to <?= $row['return_date'] ?></td>
                <td><?= htmlspecialchars($row['pickup_office'] . " -> " . $row['return_office']) ?></td>
                <td><?= $row['status'] ?> ($<?= $row['total_cost'] ?>)</td>
                <td><?= htmlspecialchars($row['full_name'] . " | " . $row['email'] . " | " . $row['phone'] . " | Lic: " . $row['license_no'] . " (" . $row['cust_city'] . ", " . $row['cust_country'] . ")") ?></td>
                <td><?= htmlspecialchars($row['plate_id'] . " - " . $row['brand'] . " " . $row['model'] . " (" . $row['year'] . ", " . $row['color'] . ", " . $row['category'] . ", " . $row['transmission'] . ", $" . $row['daily_rate'] . "/day)") ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    <?php endif; ?>
</div>

<!-- التقرير 2: حالة جميع السيارات في يوم محدد -->
<div class="box">
    <h3>Report 2: Status of All Cars on a Specific Day</h3>
    <form method="GET">
        <label>Select Day:</label>
        <input type="date" name="r2_day" value="<?= htmlspecialchars($_GET['r2_day'] ?? '2026-12-16') ?>" required>
        <button type="submit" name="run_r2">Generate Report 2</button>
    </form>

    <?php if (isset($_GET['run_r2'])): ?>
        <?php
        $day = $_GET['r2_day'];
        $stmt = $conn->prepare("SELECT c.car_id, c.plate_id, c.brand, c.model, c.year, o.office_name,
                                       CASE
                                           WHEN c.status = 'Out of Service' THEN 'Out of Service'
                                           WHEN EXISTS (
                                               SELECT 1 FROM Reservations r
                                               WHERE r.car_id = c.car_id
                                                 AND r.status IN ('Reserved', 'Picked Up', 'Returned')
                                                 AND ? BETWEEN r.pickup_date AND r.return_date
                                           ) THEN 'Rented'
                                           ELSE 'Active'
                                       END AS day_status
                                FROM Cars c
                                JOIN Offices o ON c.office_id = o.office_id
                                ORDER BY c.car_id");
        $stmt->bind_param("s", $day);
        $stmt->execute();
        $res2 = $stmt->get_result();
        ?>
        <table>
            <tr>
                <th>Car ID</th>
                <th>Plate ID</th>
                <th>Car</th>
                <th>Year</th>
                <th>Office</th>
                <th>Status on <?= htmlspecialchars($day) ?></th>
            </tr>
            <?php while ($row = $res2->fetch_assoc()): ?>
            <tr>
                <td><?= $row['car_id'] ?></td>
                <td><?= htmlspecialchars($row['plate_id']) ?></td>
                <td><?= htmlspecialchars($row['brand'] . " " . $row['model']) ?></td>
                <td><?= $row['year'] ?></td>
                <td><?= htmlspecialchars($row['office_name']) ?></td>
                <td><strong><?= $row['day_status'] ?></strong></td>
            </tr>
            <?php endwhile; ?>
        </table>
    <?php endif; ?>
</div>

<!-- التقرير 3: جميع حجوزات عميل محدد شاملة بيانات العميل وموديل السيارة ورقم اللوحة -->
<div class="box">
    <h3>Report 3: All Reservations of a Specific Customer</h3>
    <form method="GET">
        <label>Select Customer:</label>
        <select name="r3_customer_id" required>
            <?php foreach ($customers as $cu): ?>
                <option value="<?= $cu['customer_id'] ?>" <?= (($_GET['r3_customer_id'] ?? '') == $cu['customer_id']) ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cu['full_name'] . " (" . $cu['email'] . ")") ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" name="run_r3">Generate Report 3</button>
    </form>

    <?php if (isset($_GET['run_r3'])): ?>
        <?php
        $cid = (int)$_GET['r3_customer_id'];
        $stmt = $conn->prepare("SELECT cu.customer_id, cu.full_name, cu.email, cu.phone, cu.license_no, cu.country, cu.city,
                                       r.reservation_id, r.reservation_date, r.pickup_date, r.return_date, r.status, r.total_cost,
                                       c.model, c.plate_id
                                FROM Customers cu
                                JOIN Reservations r ON cu.customer_id = r.customer_id
                                JOIN Cars c ON r.car_id = c.car_id
                                WHERE cu.customer_id = ?
                                ORDER BY r.pickup_date DESC");
        $stmt->bind_param("i", $cid);
        $stmt->execute();
        $res3 = $stmt->get_result();
        ?>
        <table>
            <tr>
                <th>Customer Info</th>
                <th>Res ID</th>
                <th>Pickup Date</th>
                <th>Return Date</th>
                <th>Status</th>
                <th>Total Cost</th>
                <th>Car Model</th>
                <th>Plate ID</th>
            </tr>
            <?php while ($row = $res3->fetch_assoc()): ?>
            <tr>
                <td><?= htmlspecialchars($row['full_name'] . " | " . $row['email'] . " | " . $row['phone'] . " | Lic: " . $row['license_no'] . " | " . $row['city'] . ", " . $row['country']) ?></td>
                <td><?= $row['reservation_id'] ?></td>
                <td><?= $row['pickup_date'] ?></td>
                <td><?= $row['return_date'] ?></td>
                <td><?= $row['status'] ?></td>
                <td>$<?= $row['total_cost'] ?></td>
                <td><?= htmlspecialchars($row['model']) ?></td>
                <td><?= htmlspecialchars($row['plate_id']) ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    <?php endif; ?>
</div>

<!-- التقرير 4: المدفوعات اليومية خلال فترة محددة -->
<div class="box">
    <h3>Report 4: Daily Payments Within a Specified Period</h3>
    <form method="GET">
        <label>From Payment Date:</label>
        <input type="date" name="r4_start" value="<?= htmlspecialchars($_GET['r4_start'] ?? '2026-12-01') ?>" required>
        <label>To Payment Date:</label>
        <input type="date" name="r4_end" value="<?= htmlspecialchars($_GET['r4_end'] ?? '2026-12-31') ?>" required>
        <button type="submit" name="run_r4">Generate Report 4</button>
    </form>

    <?php if (isset($_GET['run_r4'])): ?>
        <?php
        $stmt = $conn->prepare("SELECT payment_date, COUNT(payment_id) AS total_payments_count, SUM(amount) AS daily_total_amount
                                FROM Payments
                                WHERE payment_date BETWEEN ? AND ?
                                GROUP BY payment_date
                                ORDER BY payment_date ASC");
        $stmt->bind_param("ss", $_GET['r4_start'], $_GET['r4_end']);
        $stmt->execute();
        $res4 = $stmt->get_result();
        ?>
        <table>
            <tr>
                <th>Payment Date</th>
                <th>Number of Payments</th>
                <th>Total Daily Payments ($)</th>
            </tr>
            <?php while ($row = $res4->fetch_assoc()): ?>
            <tr>
                <td><?= $row['payment_date'] ?></td>
                <td><?= $row['total_payments_count'] ?></td>
                <td>$<?= number_format($row['daily_total_amount'], 2) ?></td>
            </tr>
            <?php endwhile; ?>
        </table>
    <?php endif; ?>
</div>

</body>
</html>