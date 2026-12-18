<?php
require 'db.php';

$message = "";

// إنشاء حساب عميل جديد
if (isset($_POST['register'])) {
    $full_name  = trim($_POST['full_name']);
    $email      = trim($_POST['email']);
    $password   = trim($_POST['password']);
    $phone      = trim($_POST['phone']);
    $license_no = trim($_POST['license_no']);
    $country    = trim($_POST['country']);
    $city       = trim($_POST['city']);

    $stmt = $conn->prepare("INSERT INTO Customers (full_name, email, password, phone, license_no, country, city) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssssss", $full_name, $email, $password, $phone, $license_no, $country, $city);

    if ($stmt->execute()) {
        $_SESSION['customer_id'] = $stmt->insert_id;
        $_SESSION['full_name']   = $full_name;
        header("Location: search.php");
        exit;
    } else {
        $message = "Error: Email or License Number already exists.";
    }
}

// تسجيل دخول عميل حالي
if (isset($_POST['login'])) {
    $email    = trim($_POST['login_email']);
    $password = trim($_POST['login_password']);

    $stmt = $conn->prepare("SELECT customer_id, full_name FROM Customers WHERE email = ? AND password = ?");
    $stmt->bind_param("ss", $email, $password);
    $stmt->execute();
    $res = $stmt->get_result();

    if ($row = $res->fetch_assoc()) {
        $_SESSION['customer_id'] = $row['customer_id'];
        $_SESSION['full_name']   = $row['full_name'];
        header("Location: search.php");
        exit;
    } else {
        $message = "Invalid email or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Car Rental System - Customer Account</title>
    <style>
        body { font-family: Arial, sans-serif; margin: 20px; background: #f4f6f8; }
        .nav { background: #222; padding: 10px 15px; margin-bottom: 20px; }
        .nav a { color: #fff; text-decoration: none; margin-right: 15px; font-weight: bold; }
        .container { display: flex; gap: 30px; flex-wrap: wrap; }
        .box { background: #fff; padding: 20px; border: 1px solid #ccc; width: 350px; }
        input { width: 100%; padding: 8px; margin: 6px 0 12px; box-sizing: border-box; }
        button { padding: 10px; background: #0056b3; color: #fff; border: none; cursor: pointer; width: 100%; }
        .msg { color: red; font-weight: bold; margin-bottom: 15px; }
    </style>
</head>
<body>

<div class="nav">
    <a href="index.php">Customer Account</a>
    <a href="search.php">Search & Reserve Cars</a>
    <a href="admin.php">Admin & Operations</a>
    <a href="reports.php">Reports</a>
</div>

<h2>Customer Login & Registration</h2>
<?php if ($message) echo "<p class='msg'>$message</p>"; ?>

<div class="container">
    <div class="box">
        <h3>Login</h3>
        <form method="POST">
            <label>Email:</label>
            <input type="email" name="login_email" required placeholder="omar@test.com">
            <label>Password:</label>
            <input type="password" name="login_password" required placeholder="1234">
            <button type="submit" name="login">Login</button>
        </form>
    </div>

    <div class="box">
        <h3>Create New Account</h3>
        <form method="POST">
            <label>Full Name:</label>
            <input type="text" name="full_name" required>
            <label>Email:</label>
            <input type="email" name="email" required>
            <label>Password:</label>
            <input type="password" name="password" required>
            <label>Phone:</label>
            <input type="text" name="phone" required>
            <label>Driver License No:</label>
            <input type="text" name="license_no" required>
            <label>Country:</label>
            <input type="text" name="country" required>
            <label>City:</label>
            <input type="text" name="city" required>
            <button type="submit" name="register">Create Account</button>
        </form>
    </div>
</div>

</body>
</html>