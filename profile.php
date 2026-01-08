<?php
// profile.php
if (!$currentUser) {
    header("Location: index.php?page=login");
    exit;
}

$message = "";
$error = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $newPassword = $_POST['new_password'] ?? '';
    $confirmPassword = $_POST['confirm_password'] ?? '';

    if (!$username || !$email) {
        $error = "Username and email are required.";
    } elseif ($newPassword && $newPassword !== $confirmPassword) {
        $error = "Passwords do not match.";
    } else {
        // uniqueness check
        $stmt = $conn->prepare("SELECT user_id FROM users WHERE (email = ? OR username = ?) AND user_id != ?");
        $stmt->execute([$email, $username, $currentUser['user_id']]);
        if ($stmt->fetch()) {
            $error = "Email or username already taken.";
        } else {
            if ($newPassword) {
                $hash = password_hash($newPassword, PASSWORD_BCRYPT);
                $stmt = $conn->prepare("UPDATE users SET username = ?, email = ?, password_hash = ? WHERE user_id = ?");
                $stmt->execute([$username, $email, $hash, $currentUser['user_id']]);
            } else {
                $stmt = $conn->prepare("UPDATE users SET username = ?, email = ? WHERE user_id = ?");
                $stmt->execute([$username, $email, $currentUser['user_id']]);
            }
            // refresh current user
            $_SESSION['user_id'] = $currentUser['user_id'];
            $message = "Profile updated.";
            $currentUser['username'] = $username;
            $currentUser['email'] = $email;
        }
    }
}
?>

<div class="container-fluid">
    <div class="row justify-content-center">
        <div class="col-12 col-md-8 col-lg-6">
            <div class="card">
                <div class="card-body p-4">
                    <h4 class="text-white mb-3">Profile</h4>
                    <?php if ($message): ?><div class="alert alert-success py-2"><?php echo htmlspecialchars($message); ?></div><?php endif; ?>
                    <?php if ($error): ?><div class="alert alert-danger py-2"><?php echo htmlspecialchars($error); ?></div><?php endif; ?>
                    <form method="POST">
                        <div class="mb-3">
                            <label class="form-label">Username</label>
                            <input type="text" name="username" class="form-control bg-dark text-light border-secondary" value="<?php echo htmlspecialchars($currentUser['username']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control bg-dark text-light border-secondary" value="<?php echo htmlspecialchars($currentUser['email']); ?>" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">New Password (optional)</label>
                            <input type="password" name="new_password" class="form-control bg-dark text-light border-secondary">
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Confirm New Password</label>
                            <input type="password" name="confirm_password" class="form-control bg-dark text-light border-secondary">
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <a href="index.php?page=home" class="btn btn-outline-secondary">Cancel</a>
                            <button type="submit" class="btn btn-primary">Save Changes</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

