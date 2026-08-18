<?php

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';

requireAuth();

$currentUser = getCurrentUser();
$employeeId = currentEmployeeId();

if ($employeeId === null) {
    logoutUser();
    header('Location: login.php');
    exit;
}

try {
    $stmt = $pdo->prepare(
        'SELECT e.EmployeeID, e.LastName, e.Email, e.DepartmentID, d.DepartmentName
         FROM Employee e
         LEFT JOIN Department d ON d.DepartmentID = e.DepartmentID
         WHERE e.EmployeeID = :employee_id LIMIT 1'
    );
    $stmt->execute([':employee_id' => $employeeId]);
    $employee = $stmt->fetch();

    if (!$employee) {
        logoutUser();
        header('Location: login.php');
        exit;
    }
} catch (PDOException $e) {
    error_log('Dashboard employee lookup failed: ' . $e->getMessage());
    logoutUser();
    header('Location: login.php');
    exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard | Employee Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container navbar">
            <a class="brand" href="dashboard.php">
                <span class="brand-mark"><i class="fa fa-chart-line"></i></span>
                <span>Employee Management System</span>
            </a>

            <nav class="nav-menu" aria-label="Main navigation">
                <a href="dashboard.php">Dashboard</a>
                <a href="employee/">Employee</a>
                <a href="attendance/">Attendance</a>
                <a href="leave/">Leave</a>
                <a href="payroll/">Payroll</a>
                <a href="recruitment/">Recruitment</a>
                <a href="manager/">Manager</a>
                <a href="logout.php" class="logout-link">Logout</a>
            </nav>
        </div>
    </header>

    <main class="dashboard-page">
        <div class="container">
            <div class="dashboard-card">
                <div class="dashboard-topbar">
                    <h1>Welcome, <?php echo htmlspecialchars($employee['LastName'], ENT_QUOTES, 'UTF-8'); ?>!</h1>
                </div>

                <div class="info-grid">
                    <div class="info-card">
                        <h3>Employee ID</h3>
                        <p><?php echo (int) $employee['EmployeeID']; ?></p>
                    </div>

                    <div class="info-card">
                        <h3>Last Name</h3>
                        <p><?php echo htmlspecialchars($employee['LastName'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>

                    <div class="info-card">
                        <h3>Email</h3>
                        <p><?php echo htmlspecialchars($employee['Email'], ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>

                    <div class="info-card">
                        <h3>Department</h3>
                        <p><?php echo htmlspecialchars($employee['DepartmentName'] ?? 'Unassigned', ENT_QUOTES, 'UTF-8'); ?></p>
                    </div>
                </div>
            </div>
        </div>
    </main>
</body>
</html>
