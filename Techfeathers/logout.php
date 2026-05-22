<?php
require_once __DIR__ . '/includes/auth.php';

// Check if user confirmed logout
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $confirm = $_POST['confirm'] ?? '';
    if ($confirm === 'yes') {
        logout_user();
        header('Location: ' . BASE_URL . '/index.php');
        exit;
    } else {
        // User clicked "No", redirect back
        header('Location: ' . BASE_URL . '/dashboard.php');
        exit;
    }
}

// Show confirmation page with system layout
require_login();

$activeNav = '';
?>
<?php require_once __DIR__ . '/includes/header.php'; ?>

<div style="display: grid; place-items: center; min-height: calc(100vh - 200px); padding: 40px 20px;">
    <div style="background: white; padding: 40px; border-radius: 12px; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1); text-align: center; max-width: 400px; width: 100%;">
        <h2 style="margin-top: 0; color: #0f172a; font-size: 1.5rem;">Confirm Logout</h2>
        <p style="color: #64748b; margin-bottom: 30px;">Are you sure you want to logout?</p>
        <form method="post" style="display: flex; gap: 12px; justify-content: center;">
            <button type="submit" name="confirm" value="yes" style="padding: 10px 24px; background: #e74c3c; color: white; border: none; border-radius: 6px; font-size: 1rem; cursor: pointer; font-weight: 600; transition: all 0.3s ease;">Yes, Logout</button>
            <button type="submit" name="confirm" value="no" style="padding: 10px 24px; background: #95a5a6; color: white; border: none; border-radius: 6px; font-size: 1rem; cursor: pointer; font-weight: 600; transition: all 0.3s ease;">No, Cancel</button>
        </form>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

