USE car_rental_db;

-- ==========================================================
-- 1. تسجيل سيارة جديدة (Register a new car)
-- ==========================================================
INSERT INTO Cars (plate_id, brand, model, year, color, category, transmission, daily_rate, status, office_id)
VALUES ('ALX-505', 'Toyota', 'Camry', 2025, 'White', 'Sedan', 'Automatic', 65.00, 'Active', 1);


-- ==========================================================
-- 2. تحديث حالة السيارة (Update car status: Active / Out of Service / Rented)
-- ==========================================================
UPDATE Cars
SET status = 'Out of Service'
WHERE car_id = 1;

-- لإرجاعها Active مرة أخرى:
UPDATE Cars
SET status = 'Active'
WHERE car_id = 1;


-- ==========================================================
-- 3. تسجيل حساب عميل جديد وتسجيل الدخول (Customer Account & Login)
-- ==========================================================
-- إنشاء حساب عميل جديد:
INSERT INTO Customers (full_name, email, password, phone, license_no, country, city)
VALUES ('Ali Mohamed', 'ali@test.com', '1234', '01099887766', 'EG-44512', 'Egypt', 'Alexandria');

-- التحقق من بيانات تسجيل الدخول:
SELECT customer_id, full_name
FROM Customers
WHERE email = 'omar@test.com' AND password = '1234';


-- ==========================================================
-- 4. البحث عن السيارات المتاحة حسب المواصفات + الترتيب (Search & Sorting)
-- ==========================================================
-- أ) البحث بالمواصفات (مثلاً: دولة Egypt، فتيس Automatic، سعر أقل من 150) مع الترتيب بالسعر من الأقل للأعلى:
SELECT c.car_id, c.plate_id, c.brand, c.model, c.year, c.color, c.category, c.transmission, c.daily_rate, o.office_name, o.city, o.country
FROM Cars c
JOIN Offices o ON c.office_id = o.office_id
WHERE c.status = 'Active'
  AND o.country = 'Egypt'
  AND c.transmission = 'Automatic'
  AND c.daily_rate <= 150.00
ORDER BY c.daily_rate ASC;

-- ب) البحث عن السيارات المتاحة في فترة زمنية محددة (استبعاد المحجوزة في نفس الفترة) مع الترتيب بسنة الصنع من الأحدث للأقدم:
SELECT c.car_id, c.plate_id, c.brand, c.model, c.year, c.daily_rate, o.office_name
FROM Cars c
JOIN Offices o ON c.office_id = o.office_id
WHERE c.status <> 'Out of Service'
  AND c.car_id NOT IN (
      SELECT r.car_id
      FROM Reservations r
      WHERE r.status IN ('Reserved', 'Picked Up')
        AND NOT (r.return_date < '2026-12-22' OR r.pickup_date > '2026-12-26')
  )
ORDER BY c.year DESC;

-- ج) أمثلة أخرى للترتيب (Sorting):
-- ترتيب أبجدي حسب الماركة (A -> Z):
SELECT * FROM Cars ORDER BY brand ASC, model ASC;

-- ترتيب حسب السعر اليومي من الأغلى للأرخص:
SELECT * FROM Cars ORDER BY daily_rate DESC;


-- ==========================================================
-- 5. أتمتة إجراءات الحجز: حجز -> دفع -> استلام -> إرجاع
-- ==========================================================
-- أ) إنشاء حجز جديد (Reserve):
INSERT INTO Reservations (customer_id, car_id, pickup_office_id, return_office_id, reservation_date, pickup_date, return_date, status, total_cost)
VALUES (1, 1, 1, 2, '2026-12-16', '2026-12-20', '2026-12-23', 'Reserved', 135.00);

-- ب) تسجيل الدفع للحجز (Payment):
INSERT INTO Payments (reservation_id, payment_date, amount, payment_method)
VALUES (6, '2026-12-16', 135.00, 'Credit Card');

-- ج) استلام السيارة (Pick Up): تغيير حالة الحجز لـ Picked Up وحالة السيارة لـ Rented:
UPDATE Reservations SET status = 'Picked Up' WHERE reservation_id = 6;
UPDATE Cars SET status = 'Rented' WHERE car_id = 1;

-- د) إرجاع السيارة (Return): تغيير حالة الحجز لـ Returned وإعادة السيارة لـ Active في فرع الإرجاع:
UPDATE Reservations SET status = 'Returned' WHERE reservation_id = 6;
UPDATE Cars SET status = 'Active', office_id = 2 WHERE car_id = 1;


-- ==========================================================
-- 6. التقارير الأساسية الأربعة (The 4 Required Reports)
-- ==========================================================

-- REPORT 1: جميع الحجوزات خلال فترة محددة شاملة بيانات السيارة والعميل
SELECT r.reservation_id, r.reservation_date, r.pickup_date, r.return_date, r.status, r.total_cost,
       cu.customer_id, cu.full_name, cu.email, cu.phone, cu.license_no, cu.country AS customer_country, cu.city AS customer_city,
       c.car_id, c.plate_id, c.brand, c.model, c.year, c.color, c.category, c.transmission, c.daily_rate,
       po.office_name AS pickup_office, ro.office_name AS return_office
FROM Reservations r
JOIN Customers cu ON r.customer_id = cu.customer_id
JOIN Cars c ON r.car_id = c.car_id
JOIN Offices po ON r.pickup_office_id = po.office_id
JOIN Offices ro ON r.return_office_id = ro.office_id
WHERE r.pickup_date BETWEEN '2026-12-01' AND '2026-12-31'
ORDER BY r.pickup_date ASC;


-- REPORT 2: حالة جميع السيارات في يوم محدد (مثلاً 2026-12-16)
SELECT c.car_id, c.plate_id, c.brand, c.model, c.year, o.office_name,
       CASE
           WHEN c.status = 'Out of Service' THEN 'Out of Service'
           WHEN c.car_id IN (
               SELECT r.car_id
               FROM Reservations r
               WHERE '2026-12-16' BETWEEN r.pickup_date AND r.return_date
           ) THEN 'Rented'
           ELSE 'Active'
       END AS status_on_day
FROM Cars c
JOIN Offices o ON c.office_id = o.office_id
ORDER BY c.car_id ASC;


-- REPORT 3: جميع حجوزات عميل محدد شاملة بيانات العميل وموديل السيارة ورقم اللوحة
SELECT cu.customer_id, cu.full_name, cu.email, cu.phone, cu.license_no, cu.country, cu.city,
       r.reservation_id, r.reservation_date, r.pickup_date, r.return_date, r.status, r.total_cost,
       c.model, c.plate_id
FROM Customers cu
JOIN Reservations r ON cu.customer_id = r.customer_id
JOIN Cars c ON r.car_id = c.car_id
WHERE cu.customer_id = 1
ORDER BY r.pickup_date DESC;


-- REPORT 4: المدفوعات اليومية خلال فترة محددة
SELECT payment_date,
       COUNT(payment_id) AS total_payments,
       SUM(amount) AS daily_revenue
FROM Payments
WHERE payment_date BETWEEN '2026-12-01' AND '2026-12-31'
GROUP BY payment_date
ORDER BY payment_date ASC;