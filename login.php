<?php

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';

startSecureSession();

$errors = [];
$success = $_GET['success'] ?? '';

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request.';
    } else {
        $email = trim((string) ($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($email === '') {
            $errors[] = 'Please enter your email.';
        }

        if ($password === '') {
            $errors[] = 'Please enter your password.';
        }

        if (!$errors) {
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Please enter a valid email address.';
            }

            if (!$errors) {
                try {
                    $stmt = $pdo->prepare('SELECT EmployeeID, LastName, Email, DepartmentID, password_hash FROM Employee WHERE Email = :email LIMIT 1');
                    $stmt->execute([':email' => $email]);
                    $employee = $stmt->fetch();

                    if ($employee && password_verify($password, $employee['password_hash'])) {
                        session_regenerate_id(true);
                        $_SESSION['employee_id'] = (int) $employee['EmployeeID'];
                        $_SESSION['employee_email'] = $employee['Email'];
                        $_SESSION['employee_lastname'] = $employee['LastName'];
                        $_SESSION['employee_department_id'] = $employee['DepartmentID'];

                        header('Location: dashboard.php');
                        exit;
                    }

                    $errors[] = 'Invalid email or password.';
                } catch (PDOException $e) {
                    error_log('Login query failed: ' . $e->getMessage());
                    $errors[] = 'Unable to process your login request right now.';
                }
            }
        }
    }
}

$csrfToken = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Employee Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container navbar">
            <a class="brand" href="login.php">
                <span class="brand-mark"><i class="fa fa-users"></i></span>
                <span>Employee Management System</span>
            </a>
        </div>
    </header>

    <main class="auth-page">
        <div class="container">
            <div class="auth-shell">
                <section class="auth-panel">
                    <div class="auth-header">
                        <h1>Welcome back</h1>
                        <p>Sign in to manage employees, attendance, leave, payroll, and hiring workflows.</p>
                    </div>

                    <?php if (!empty($errors)): ?>
                        <div class="message error">
                            <?php echo htmlspecialchars($errors[0], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php elseif ($success !== ''): ?>
                        <div class="message success">
                            <?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="login.php" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">

                        <div class="form-grid">
                            <div class="field-group">
                                <label for="email">Email</label>
                                <input id="email" name="email" type="email" placeholder="you@company.com" value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
                            </div>

                            <div class="field-group">
                                <label for="password">Password</label>
                                <div class="password-wrap">
                                    <input id="password" name="password" type="password" placeholder="Enter your password" required>
                                    <button type="button" class="toggle-password" aria-label="Show password">Show</button>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary">Login</button>
                        </div>
                    </form>

                    <p class="auth-footer">
                        Need an account? <a href="register.php">Register here</a>
                    </p>
                </section>

                <aside class="auth-illustration">
                    <img src="images/hero-hr.svg" alt="Employee management illustration">
                </aside>
            </div>
        </div>
    </main>

    <script src="assets/js/script.js"></script>
</body>
</html>
