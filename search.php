<?php
require 'db.php';

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit;
}

if (!isset($_SESSION['customer_id'])) {
    header("Location: index.php");
    exit;
}

$customer_id = $_SESSION['customer_id'];
$message = "";

// تنفيذ الحجز والدفع
if (isset($_POST['reserve'])) {
    $car_id           = (int)$_POST['car_id'];
    $pickup_office_id = (int)$_POST['pickup_office_id'];
    $return_office_id = (int)$_POST['return_office_id'];
    $pickup_date      = $_POST['pickup_date'];
    $return_date      = $_POST['return_date'];
    $payment_method   = $_POST['payment_method'];
    $daily_rate       = (float)$_POST['daily_rate'];

    if ($return_date < $pickup_date) {
        $message = "Error: Return date cannot be before pickup date.";
    } else {
        $chk = $conn->prepare("SELECT COUNT(*) AS cnt FROM Reservations WHERE car_id = ? AND status IN ('Reserved', 'Picked Up') AND NOT (return_date < ? OR pickup_date > ?)");
        $chk->bind_param("iss", $car_id, $pickup_date, $return_date);
        $chk->execute();
        $overlap = $chk->get_result()->fetch_assoc()['cnt'];

        if ($overlap > 0) {
            $message = "Error: Car is already reserved in the selected dates.";
        } else {
            $days = max(1, (int)((strtotime($return_date) - strtotime($pickup_date)) / 86400));
            $total_cost = $days * $daily_rate;
            $today = date("Y-m-d");

            $stmt = $conn->prepare("INSERT INTO Reservations (customer_id, car_id, pickup_office_id, return_office_id, reservation_date, pickup_date, return_date, status, total_cost) VALUES (?, ?, ?, ?, ?, ?, ?, 'Reserved', ?)");
            $stmt->bind_param("iiiisssd", $customer_id, $car_id, $pickup_office_id, $return_office_id, $today, $pickup_date, $return_date, $total_cost);

            if ($stmt->execute()) {
                $res_id = $stmt->insert_id;
                $pay = $conn->prepare("INSERT INTO Payments (reservation_id, payment_date, amount, payment_method) VALUES (?, ?, ?, ?)");
                $pay->bind_param("isds", $res_id, $today, $total_cost, $payment_method);
                $pay->execute();

                $message = "Reservation #$res_id confirmed! Total Paid: $$total_cost ($days day(s)).";
            } else {
                $message = "Error creating reservation.";
            }
        }
    }
}

// جلب الفروع لقائمة الاختيار
$offices_res = $conn->query("SELECT office_id, office_name, country, city FROM Offices ORDER BY country, city");
$offices = [];
while ($o = $offices_res->fetch_assoc()) {
    $offices[] = $o;
}

// البحث الديناميكي عن السيارات المتاحة حسب أي مواصفة
$where = ["c.status <> 'Out of Service'"];
$params = [];
$types = "";

if (!empty($_GET['country'])) {
    $where[] = "o.country LIKE ?";
    $params[] = "%" . $_GET['country'] . "%";
    $types .= "s";
}
if (!empty($_GET['office_id'])) {
    $where[] = "c.office_id = ?";
    $params[] = (int)$_GET['office_id'];
    $types .= "i";
}
if (!empty($_GET['brand'])) {
    $where[] = "c.brand LIKE ?";
    $params[] = "%" . $_GET['brand'] . "%";
    $types .= "s";
}
if (!empty($_GET['model'])) {
    $where[] = "c.model LIKE ?";
    $params[] = "%" . $_GET['model'] . "%";
    $types .= "s";
}
if (!empty($_GET['year'])) {
    $where[] = "c.year = ?";
    $params[] = (int)$_GET['year'];
    $types .= "i";
}
if (!empty($_GET['color'])) {
    $where[] = "c.color LIKE ?";
    $params[] = "%" . $_GET['color'] . "%";
    $types .= "s";
}
if (!empty($_GET['category'])) {
    $where[] = "c.category LIKE ?";
    $params[] = "%" . $_GET['category'] . "%";
    $types .= "s";
}
if (!empty($_GET['transmission'])) {
    $where[] = "c.transmission = ?";
    $params[] = $_GET['transmission'];
    $types .= "s";
}
if (!empty($_GET['max_rate'])) {
    $where[] = "c.daily_rate <= ?";
    $params[] = (float)$_GET['max_rate'];
    $types .= "d";
}

$search_pickup = $_GET['search_pickup'] ?? '';
$search_return = $_GET['search_return'] ?? '';

if (!empty($search_pickup) && !empty($search_return)) {
    $where[] = "c.car_id NOT IN (SELECT r.car_id FROM Reservations r WHERE r.status IN ('Reserved', 'Picked Up') AND NOT (r.return_date < ? OR r.pickup_date > ?))";
    $params[] = $search_pickup;
    $params[] = $search_return;
    $types .= "ss";
} else {
    $where[] = "c.status = 'Active'";
}

$sql = "SELECT c.*, o.office_name, o.country, o.city 
        FROM Cars c 
        JOIN Offices o ON c.office_id = o.office_id 
        WHERE " . implode(" AND ", $where);

$stmt = $conn->prepare($sql);
if (!empty($params)) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$cars = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Search & Reserve Available Cars</title>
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
        button { padding: 7px 12px; background: #28a745; color: #fff; border: none; cursor: pointer; }
        .msg { padding: 10px; background: #d4edda; border: 1px solid #c3e6cb; color: #155724; margin-bottom: 15px; font-weight: bold; }
    </style>
</head>
<body>

<div class="nav">
    <a href="index.php">Customer Account</a>
    <a href="search.php">Search & Reserve Cars</a>
    <a href="admin.php">Admin & Operations</a>
    <a href="reports.php">Reports</a>
    <a href="search.php?logout=1" style="float:right; color:#ff6b6b;">Logout (<?= htmlspecialchars($_SESSION['full_name']) ?>)</a>
</div>

<h2>Search Available Cars & Reserve</h2>
<?php if ($message) echo "<div class='msg'>$message</div>"; ?>

<div class="box">
    <h3>Filter Available Cars by Specs</h3>
    <form method="GET">
        <div class="grid">
            <div><label>Country:</label><input type="text" name="country" value="<?= htmlspecialchars($_GET['country'] ?? '') ?>"></div>
            <div>
                <label>Pickup Office:</label>
                <select name="office_id">
                    <option value="">All Offices</option>
                    <?php foreach ($offices as $o): ?>
                        <option value="<?= $o['office_id'] ?>" <?= (($_GET['office_id'] ?? '') == $o['office_id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($o['office_name'] . " (" . $o['country'] . ")") ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div><label>Brand:</label><input type="text" name="brand" value="<?= htmlspecialchars($_GET['brand'] ?? '') ?>"></div>
            <div><label>Model:</label><input type="text" name="model" value="<?= htmlspecialchars($_GET['model'] ?? '') ?>"></div>
            <div><label>Year:</label><input type="number" name="year" value="<?= htmlspecialchars($_GET['year'] ?? '') ?>"></div>
            <div><label>Color:</label><input type="text" name="color" value="<?= htmlspecialchars($_GET['color'] ?? '') ?>"></div>
            <div><label>Category:</label><input type="text" name="category" placeholder="Sedan, SUV, Luxury" value="<?= htmlspecialchars($_GET['category'] ?? '') ?>"></div>
            <div>
                <label>Transmission:</label>
                <select name="transmission">
                    <option value="">All</option>
                    <option value="Automatic" <?= (($_GET['transmission'] ?? '') == 'Automatic') ? 'selected' : '' ?>>Automatic</option>
                    <option value="Manual" <?= (($_GET['transmission'] ?? '') == 'Manual') ? 'selected' : '' ?>>Manual</option>
                </select>
            </div>
            <div><label>Max Daily Rate ($):</label><input type="number" step="0.01" name="max_rate" value="<?= htmlspecialchars($_GET['max_rate'] ?? '') ?>"></div>
            <div><label>Pickup Date:</label><input type="date" name="search_pickup" value="<?= htmlspecialchars($search_pickup) ?>"></div>
            <div><label>Return Date:</label><input type="date" name="search_return" value="<?= htmlspecialchars($search_return) ?>"></div>
        </div>
        <br>
        <button type="submit" style="background:#0056b3;">Search Available Cars</button>
        <a href="search.php" style="margin-left:10px;">Reset</a>
    </form>
</div>

<table>
    <tr>
        <th>Plate ID</th>
        <th>Car</th>
        <th>Year / Color</th>
        <th>Category / Trans.</th>
        <th>Current Office</th>
        <th>Daily Rate</th>
        <th>Reserve & Pay</th>
    </tr>
    <?php while ($car = $cars->fetch_assoc()): ?>
    <tr>
        <td><?= htmlspecialchars($car['plate_id']) ?></td>
        <td><?= htmlspecialchars($car['brand'] . " " . $car['model']) ?></td>
        <td><?= $car['year'] ?> / <?= htmlspecialchars($car['color']) ?></td>
        <td><?= htmlspecialchars($car['category'] . " / " . $car['transmission']) ?></td>
        <td><?= htmlspecialchars($car['office_name'] . " - " . $car['city'] . ", " . $car['country']) ?></td>
        <td>$<?= $car['daily_rate'] ?></td>
        <td>
            <form method="POST" style="display:flex; gap:5px; flex-wrap:wrap; align-items:center;">
                <input type="hidden" name="car_id" value="<?= $car['car_id'] ?>">
                <input type="hidden" name="pickup_office_id" value="<?= $car['office_id'] ?>">
                <input type="hidden" name="daily_rate" value="<?= $car['daily_rate'] ?>">

                <input type="date" name="pickup_date" required value="<?= htmlspecialchars($search_pickup ?: date('Y-m-d')) ?>" style="width:130px;">
                <input type="date" name="return_date" required value="<?= htmlspecialchars($search_return ?: date('Y-m-d', strtotime('+1 day'))) ?>" style="width:130px;">

                <select name="return_office_id" style="width:160px;">
                    <?php foreach ($offices as $o): ?>
                        <option value="<?= $o['office_id'] ?>" <?= ($o['office_id'] == $car['office_id']) ? 'selected' : '' ?>>
                            Return: <?= htmlspecialchars($o['office_name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <select name="payment_method" style="width:115px;">
                    <option value="Credit Card">Credit Card</option>
                    <option value="Cash">Cash</option>
                </select>

                <button type="submit" name="reserve">Reserve & Pay</button>
            </form>
        </td>
    </tr>
    <?php endwhile; ?>
</table>

<h3>My Reservations</h3>
<table>
    <tr>
        <th>Res. ID</th>
        <th>Car (Plate)</th>
        <th>Pickup Office</th>
        <th>Return Office</th>
        <th>Pickup Date</th>
        <th>Return Date</th>
        <th>Total Cost</th>
        <th>Status</th>
    </tr>
    <?php
    $my_res = $conn->query("SELECT r.*, c.brand, c.model, c.plate_id, po.office_name AS pickup_office, ro.office_name AS return_office 
                            FROM Reservations r 
                            JOIN Cars c ON r.car_id = c.car_id 
                            JOIN Offices po ON r.pickup_office_id = po.office_id 
                            JOIN Offices ro ON r.return_office_id = ro.office_id 
                            WHERE r.customer_id = $customer_id 
                            ORDER BY r.reservation_id DESC");
    while ($r = $my_res->fetch_assoc()):
    ?>
    <tr>
        <td><?= $r['reservation_id'] ?></td>
        <td><?= htmlspecialchars($r['brand'] . " " . $r['model'] . " (" . $r['plate_id'] . ")") ?></td>
        <td><?= htmlspecialchars($r['pickup_office']) ?></td>
        <td><?= htmlspecialchars($r['return_office']) ?></td>
        <td><?= $r['pickup_date'] ?></td>
        <td><?= $r['return_date'] ?></td>
        <td>$<?= $r['total_cost'] ?></td>
        <td><?= $r['status'] ?></td>
    </tr>
    <?php endwhile; ?>
</table>

</body>
</html>