<?php
// login.php

$error = "";

if ($currentUser) {
    header("Location: index.php?page=home");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email && $password) {
        $stmt = $conn->prepare("SELECT user_id, username, email, password_hash FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        if ($user && password_verify($password, $user['password_hash'])) {
            $_SESSION['user_id'] = $user['user_id'];
            header("Location: index.php?page=home");
            exit;
        } else {
            $error = "Invalid email or password.";
        }
    } else {
        $error = "Please enter email and password.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | Logistics Dashboard</title>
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
        <h5 class="text-secondary text-center mb-3">Sign in to continue</h5>
        <?php if ($error): ?>
            <div class="alert alert-danger py-2"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        <form method="POST">
            <div class="mb-3">
                <label class="form-label text-secondary">Email</label>
                <input type="email" name="email" class="form-control bg-dark text-light border-secondary" placeholder="you@example.com" required>
            </div>
            <div class="mb-3">
                <label class="form-label text-secondary">Password</label>
                <input type="password" name="password" class="form-control bg-dark text-light border-secondary" placeholder="••••••••" required>
            </div>
            <div class="d-grid mb-2">
                <button type="submit" class="btn btn-primary">Login</button>
            </div>
            <div class="text-center">
                <span class="text-secondary small">No account?</span>
                <a href="index.php?page=register" class="text-primary">Register</a>
            </div>
        </form>
    </div>
</div>
</body>
</html>

