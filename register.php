<?php
// register.php

$error = "";

if ($currentUser) {
    header("Location: index.php?page=home");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';

    if (!$username || !$email || !$password) {
        $error = "All fields are required.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        // Check existing user
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE email = ? OR username = ?");
        $stmt->execute([$email, $username]);
        if ($stmt->fetch()) {
            $error = "Email or username already exists.";
        } else {
            $hash = password_hash($password, PASSWORD_BCRYPT);
            $stmt = $conn->prepare("INSERT INTO users (username, email, password_hash) VALUES (?,?,?)");
            if ($stmt->execute([$username, $email, $hash])) {
                $_SESSION['user_id'] = $conn->lastInsertId();
                header("Location: index.php?page=home");
                exit;
            } else {
                $error = "Failed to create account. Try again.";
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
    <title>Register | Logistics Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body class="bg-dark">
<div class="auth-wrapper">
    <div class="auth-card">
        <div class="d-flex align-items-center gap-2 mb-3 justify-content-center">
            <i class="fas fa-truck-fast text-primary"></i>
            <h3 class="text-white mb-0">Logistics Dashboard</h3>
        </div>
        <h5 class="text-secondary text-center mb-3">Create your account</h5>
        <?php if ($error): ?>
            <div class="alert alert-danger py-2"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <label class="form-label text-secondary">Username</label>
                <input type="text" name="username" class="form-control bg-dark text-light border-secondary" required>
            </div>
            <div class="mb-3">
                <label class="form-label text-secondary">Email</label>
                <input type="email" name="email" class="form-control bg-dark text-light border-secondary" required>
            </div>
            <div class="mb-3">
                <label class="form-label text-secondary">Password</label>
                <input type="password" name="password" class="form-control bg-dark text-light border-secondary" required>
            </div>
            <div class="mb-3">
                <label class="form-label text-secondary">Confirm Password</label>
                <input type="password" name="confirm_password" class="form-control bg-dark text-light border-secondary" required>
            </div>
            <div class="d-grid mb-2">
                <button type="submit" class="btn btn-primary">Register</button>
            </div>
            <div class="text-center">
                <span class="text-secondary small">Have an account?</span>
                <a href="index.php?page=login" class="text-primary">Login</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>

