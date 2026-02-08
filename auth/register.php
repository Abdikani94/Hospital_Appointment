<?php
require_once '../config/db.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = trim($_POST['full_name']);
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    // Basic validation
    if (empty($full_name) || empty($email) || empty($password)) {
        $error = "All fields are required.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } else {
        // Check if email exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = :email");
        $stmt->execute(['email' => $email]);

        if ($stmt->rowCount() > 0) {
            $error = "Email is already registered.";
        } else {
            // Insert User
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            $role = 'patient'; // Default role

            try {
                $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password, role) VALUES (:name, :email, :pass, :role)");
                $stmt->execute([
                    'name' => $full_name,
                    'email' => $email,
                    'pass' => $hashed_password,
                    'role' => $role
                ]);

                // Retrieve the new user ID to create patient entry logic if needed (skipping for MVP simplicity, can be done in profile)

                $_SESSION['success_msg'] = "Registration successful! You can now login.";
                redirect('login.php');

            } catch (PDOException $e) {
                $error = "Database Error: " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - Appointment Hospital</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../public/css/style.css">
</head>

<body class="login-body">
    <div class="login-card">
        <div class="login-header">
            <h2>Create Account</h2>
            <p style="color: var(--text-muted); margin-top: 5px;">Join our hospital system today</p>
        </div>

        <?php if ($error): ?>
            <div style="background: #f8d7da; color: #842029; padding: 10px; border-radius: 4px; margin-bottom: 20px;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label class="form-label">Full Name</label>
                <input type="text" name="full_name" class="form-control" required placeholder="John Doe">
            </div>
            <div class="form-group">
                <label class="form-label">Email Address</label>
                <input type="email" name="email" class="form-control" required placeholder="name@example.com">
            </div>
            <div class="form-group">
                <label class="form-label">Password</label>
                <input type="password" name="password" class="form-control" required placeholder="Min 6 characters">
            </div>
            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;">Register</button>
        </form>

        <div style="margin-top: 20px; text-align: center; font-size: 0.9rem;">
            Already have an account? <a href="login.php"
                style="color: var(--primary-color); text-decoration: none; font-weight: 600;">Sign In here</a>
        </div>
    </div>
</body>

</html>