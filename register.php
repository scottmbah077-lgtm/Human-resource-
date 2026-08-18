<?php

declare(strict_types=1);

require_once __DIR__ . '/config/auth.php';
require_once __DIR__ . '/config/db.php';

startSecureSession();

if (isLoggedIn()) {
    header('Location: dashboard.php');
    exit;
}

$errors = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Invalid request.';
    } else {
        $lastName = trim((string) ($_POST['last_name'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $address = trim((string) ($_POST['address'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $confirmPassword = (string) ($_POST['confirm_password'] ?? '');
        $departmentId = isset($_POST['department_id']) ? (int) $_POST['department_id'] : 0;

        if ($lastName === '') {
            $errors[] = 'Please enter your last name.';
        }

        if ($email === '') {
            $errors[] = 'Please enter your email.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Please enter a valid email address.';
        }

        if ($phone === '') {
            $errors[] = 'Please enter your phone number.';
        }

        if ($address === '') {
            $errors[] = 'Please enter your address.';
        }

        if ($password === '') {
            $errors[] = 'Please enter your password.';
        } elseif (strlen($password) < 8 || !preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
            $errors[] = 'Password must be at least 8 characters and include one uppercase letter and one number.';
        }

        if ($confirmPassword === '') {
            $errors[] = 'Please confirm your password.';
        } elseif ($password !== $confirmPassword) {
            $errors[] = 'Passwords do not match.';
        }

        if ($departmentId <= 0) {
            $errors[] = 'Please select a department.';
        }

        if (!$errors) {
            try {
                $stmt = $pdo->prepare('SELECT EmployeeID FROM Employee WHERE Email = :email LIMIT 1');
                $stmt->execute([':email' => $email]);

                if ($stmt->fetch()) {
                    $errors[] = 'This email is already registered.';
                }
            } catch (PDOException $e) {
                error_log('Email check failed: ' . $e->getMessage());
                $errors[] = 'Unable to process registration right now.';
            }
        }

        if (!$errors) {
            try {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $pdo->prepare(
                    'INSERT INTO Employee (LastName, Email, Phone, Address, HireDate, Salary, DepartmentID, password_hash, account_status) VALUES (:last_name, :email, :phone, :address, CURDATE(), 0, :department_id, :password_hash, :account_status)'
                );

                $stmt->execute([
                    ':last_name' => $lastName,
                    ':email' => $email,
                    ':phone' => $phone,
                    ':address' => $address,
                    ':department_id' => $departmentId,
                    ':password_hash' => $hashedPassword,
                    ':account_status' => 'active',
                ]);

                $success = 'Registration successful. Please log in.';
                header('Location: login.php?success=1');
                exit;
            } catch (PDOException $e) {
                error_log('Registration insert failed: ' . $e->getMessage());
                $errors[] = 'Unable to complete registration. Please try again.';
            }
        }
    }
}

try {
    $departmentStmt = $pdo->query('SELECT DepartmentID, DepartmentName FROM Department ORDER BY DepartmentName ASC');
    $departments = $departmentStmt->fetchAll();
} catch (PDOException $e) {
    error_log('Department lookup failed: ' . $e->getMessage());
    $departments = [];
    $errors[] = 'Department information is currently unavailable.';
}

$csrfToken = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | Employee Management System</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
    <header class="site-header">
        <div class="container navbar">
            <a class="brand" href="register.php">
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
                        <h1>Create account</h1>
                        <p>Join your workforce platform and manage staff information with confidence.</p>
                    </div>

                    <?php if (!empty($errors)): ?>
                        <div class="message error">
                            <?php echo htmlspecialchars($errors[0], ENT_QUOTES, 'UTF-8'); ?>
                        </div>
                    <?php elseif ($success !== ''): ?>
                        <div class="message success"><?php echo htmlspecialchars($success, ENT_QUOTES, 'UTF-8'); ?></div>
                    <?php endif; ?>

                    <form method="POST" action="register.php" novalidate>
                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">

                        <div class="form-grid">
                            <div class="form-row">
                                <div class="field-group">
                                    <label for="last_name">Last Name</label>
                                    <input id="last_name" name="last_name" type="text" value="<?php echo htmlspecialchars($_POST['last_name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
                                </div>

                                <div class="field-group">
                                    <label for="email">Email</label>
                                    <input id="email" name="email" type="email" value="<?php echo htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
                                </div>
                            </div>

                            <div class="form-row">
                                <div class="field-group">
                                    <label for="phone">Phone</label>
                                    <input id="phone" name="phone" type="tel" value="<?php echo htmlspecialchars($_POST['phone'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" required>
                                </div>

                                <div class="field-group">
                                    <label for="department_id">Department</label>
                                    <select id="department_id" name="department_id" required>
                                        <option value="">Select department</option>
                                        <?php foreach ($departments as $department): ?>
                                            <option value="<?php echo (int) $department['DepartmentID']; ?>" <?php echo ((string) ($_POST['department_id'] ?? '') === (string) $department['DepartmentID']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($department['DepartmentName'], ENT_QUOTES, 'UTF-8'); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>

                            <div class="field-group">
                                <label for="address">Address</label>
                                <textarea id="address" name="address" rows="3" required><?php echo htmlspecialchars($_POST['address'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea>
                            </div>

                            <div class="form-row">
                                <div class="field-group">
                                    <label for="password">Password</label>
                                    <div class="password-wrap">
                                        <input id="password" name="password" type="password" required>
                                        <button type="button" class="toggle-password" aria-label="Show password">Show</button>
                                    </div>
                                </div>

                                <div class="field-group">
                                    <label for="confirm_password">Confirm Password</label>
                                    <div class="password-wrap">
                                        <input id="confirm_password" name="confirm_password" type="password" required>
                                        <button type="button" class="toggle-password" aria-label="Show password">Show</button>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary">Register</button>
                        </div>
                    </form>

                    <p class="auth-footer">
                        Already have an account? <a href="login.php">Login here</a>
                    </p>
                </section>

                <aside class="auth-illustration">
                    <img src="images/hero-hr.svg" alt="Employee registration illustration">
                </aside>
            </div>
        </div>
    </main>

    <script src="assets/js/script.js"></script>
</body>
</html>
