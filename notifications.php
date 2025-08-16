<?php
require_once 'db.php';

// Check if user is logged in
if (!isLoggedIn()) {
    header('Location: login.php');
    exit();
}

$user_id = $_SESSION['user_id'];

// Handle mark as read
if (isset($_POST['mark_read']) && isset($_POST['notification_id'])) {
    $notification_id = intval($_POST['notification_id']);
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE id = ? AND user_id = ?");
    $stmt->execute([$notification_id, $user_id]);
}

// Handle mark all as read
if (isset($_POST['mark_all_read'])) {
    $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE user_id = ?");
    $stmt->execute([$user_id]);
}

// Handle delete notification
if (isset($_POST['delete']) && isset($_POST['notification_id'])) {
    $notification_id = intval($_POST['notification_id']);
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ? AND user_id = ?");
    $stmt->execute([$notification_id, $user_id]);
}

// Get notifications with pagination
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$per_page = 20;
$offset = ($page - 1) * $per_page;

// Get total count
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ?");
$count_stmt->execute([$user_id]);
$total_notifications = $count_stmt->fetchColumn();
$total_pages = ceil($total_notifications / $per_page);

// Get notifications
$stmt = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?");
$stmt->execute([$user_id, $per_page, $offset]);
$notifications = $stmt->fetchAll();

// Get unread count
$unread_stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = FALSE");
$unread_stmt->execute([$user_id]);
$unread_count = $unread_stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifications - Tender Management System</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <header>
        <nav>
            <div class="nav-container">
                <h1>Tender Management System</h1>
                <div class="nav-links">
                    <?php if (hasRole('vendor')): ?>
                        <a href="vendor/dashboard.php">Dashboard</a>
                    <?php elseif (hasRole('admin')): ?>
                        <a href="admin/dashboard.php">Admin Dashboard</a>
                    <?php elseif (hasRole('superadmin')): ?>
                        <a href="superadmin/dashboard.php">Super Admin Dashboard</a>
                    <?php endif; ?>
                    <a href="index.php">Home</a>
                    <a href="logout.php">Logout</a>
                </div>
            </div>
        </nav>
    </header>

    <main>
        <div class="container">
            <div class="notifications-header">
                <h2>Notifications</h2>
                <div class="notifications-actions">
                    <form method="POST" style="display: inline;">
                        <button type="submit" name="mark_all_read" class="btn btn-secondary">Mark All as Read</button>
                    </form>
                    <span class="unread-count"><?= $unread_count ?> unread</span>
                </div>
            </div>

            <?php if (empty($notifications)): ?>
                <div class="no-notifications">
                    <div class="empty-state">
                        <h3>No notifications yet</h3>
                        <p>You're all caught up! New notifications will appear here when you have updates about tenders, bids, or system announcements.</p>
                        <a href="index.php" class="btn btn-primary">Browse Tenders</a>
                    </div>
                </div>
            <?php else: ?>
                <div class="notifications-list">
                    <?php foreach ($notifications as $notification): ?>
                        <div class="notification-item <?= $notification['is_read'] ? 'read' : 'unread' ?> notification-<?= $notification['type'] ?>">
                            <div class="notification-content">
                                <div class="notification-header">
                                    <h4><?= sanitize($notification['title']) ?></h4>
                                    <span class="notification-time"><?= timeAgo($notification['created_at']) ?></span>
                                </div>
                                <p class="notification-message"><?= sanitize($notification['message']) ?></p>
                                <div class="notification-type">
                                    <span class="type-badge <?= $notification['type'] ?>"><?= ucfirst($notification['type']) ?></span>
                                </div>
                            </div>
                            <div class="notification-actions">
                                <?php if (!$notification['is_read']): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="notification_id" value="<?= $notification['id'] ?>">
                                        <button type="submit" name="mark_read" class="btn btn-small btn-secondary">Mark Read</button>
                                    </form>
                                <?php endif; ?>
                                <form method="POST" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this notification?')">
                                    <input type="hidden" name="notification_id" value="<?= $notification['id'] ?>">
                                    <button type="submit" name="delete" class="btn btn-small btn-danger">Delete</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="?page=<?= $page - 1 ?>" class="page-link">&laquo; Previous</a>
                        <?php endif; ?>
                        
                        <?php for ($i = max(1, $page - 2); $i <= min($total_pages, $page + 2); $i++): ?>
                            <a href="?page=<?= $i ?>" class="page-link <?= $i === $page ? 'active' : '' ?>"><?= $i ?></a>
                        <?php endfor; ?>
                        
                        <?php if ($page < $total_pages): ?>
                            <a href="?page=<?= $page + 1 ?>" class="page-link">Next &raquo;</a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </main>

    <footer>
        <div class="container">
            <p>&copy; 2024 Tender Management System. All rights reserved.</p>
        </div>
    </footer>

    <script src="assets/script.js"></script>
</body>
</html>

<?php
// Helper function to format time ago
function timeAgo($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return $minutes . ' minute' . ($minutes > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return date('M d, Y', $time);
    }
}
?>
