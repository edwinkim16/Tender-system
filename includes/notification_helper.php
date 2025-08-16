<?php
require_once '../db.php';

/**
 * Create a notification for a user
 * 
 * @param int $user_id The user ID to notify
 * @param string $title The notification title
 * @param string $message The notification message
 * @param string $type The notification type (info, success, warning, error)
 * @return bool Success status
 */
function createNotification($user_id, $title, $message, $type = 'info') {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
        return $stmt->execute([$user_id, $title, $message, $type]);
    } catch (PDOException $e) {
        error_log("Error creating notification: " . $e->getMessage());
        return false;
    }
}

/**
 * Create notifications for multiple users
 * 
 * @param array $user_ids Array of user IDs to notify
 * @param string $title The notification title
 * @param string $message The notification message
 * @param string $type The notification type
 * @return int Number of notifications created
 */
function createBulkNotifications($user_ids, $title, $message, $type = 'info') {
    global $pdo;
    
    if (empty($user_ids)) {
        return 0;
    }
    
    try {
        $pdo->beginTransaction();
        
        $stmt = $pdo->prepare("INSERT INTO notifications (user_id, title, message, type) VALUES (?, ?, ?, ?)");
        $count = 0;
        
        foreach ($user_ids as $user_id) {
            if ($stmt->execute([$user_id, $title, $message, $type])) {
                $count++;
            }
        }
        
        $pdo->commit();
        return $count;
    } catch (PDOException $e) {
        $pdo->rollBack();
        error_log("Error creating bulk notifications: " . $e->getMessage());
        return 0;
    }
}

/**
 * Notify all vendors about a new tender
 * 
 * @param int $tender_id The tender ID
 * @param string $tender_title The tender title
 * @return int Number of notifications sent
 */
function notifyVendorsAboutTender($tender_id, $tender_title) {
    global $pdo;
    
    try {
        // Get all approved vendors
        $stmt = $pdo->prepare("SELECT id FROM users WHERE role = 'vendor' AND status = 'approved'");
        $stmt->execute();
        $vendor_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($vendor_ids)) {
            return 0;
        }
        
        $title = "New Tender Available";
        $message = "A new tender has been posted: \"{$tender_title}\". Check it out and submit your bid!";
        
        return createBulkNotifications($vendor_ids, $title, $message, 'info');
    } catch (PDOException $e) {
        error_log("Error notifying vendors about tender: " . $e->getMessage());
        return 0;
    }
}

/**
 * Notify vendor about bid status change
 * 
 * @param int $vendor_id The vendor ID
 * @param string $tender_title The tender title
 * @param string $status The new bid status
 * @return bool Success status
 */
function notifyVendorAboutBidStatus($vendor_id, $tender_title, $status) {
    $title = "Bid Status Update";
    
    switch ($status) {
        case 'evaluated':
            $message = "Your bid for \"{$tender_title}\" has been evaluated and is under review.";
            $type = 'info';
            break;
        case 'accepted':
            $message = "Congratulations! Your bid for \"{$tender_title}\" has been accepted.";
            $type = 'success';
            break;
        case 'rejected':
            $message = "Your bid for \"{$tender_title}\" was not selected. Thank you for your interest.";
            $type = 'warning';
            break;
        default:
            $message = "Your bid for \"{$tender_title}\" status has been updated to: {$status}.";
            $type = 'info';
    }
    
    return createNotification($vendor_id, $title, $message, $type);
}

/**
 * Notify admin about new bid submission
 * 
 * @param int $tender_id The tender ID
 * @param string $tender_title The tender title
 * @param string $vendor_name The vendor name
 * @return bool Success status
 */
function notifyAdminAboutNewBid($tender_id, $tender_title, $vendor_name) {
    global $pdo;
    
    try {
        // Get all admin users
        $stmt = $pdo->prepare("SELECT id FROM users WHERE role IN ('admin', 'super_admin') AND status = 'approved'");
        $stmt->execute();
        $admin_ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        if (empty($admin_ids)) {
            return false;
        }
        
        $title = "New Bid Submission";
        $message = "A new bid has been submitted for \"{$tender_title}\" by {$vendor_name}.";
        
        return createBulkNotifications($admin_ids, $title, $message, 'info') > 0;
    } catch (PDOException $e) {
        error_log("Error notifying admin about new bid: " . $e->getMessage());
        return false;
    }
}

/**
 * Notify vendor about tender deadline approaching
 * 
 * @param int $vendor_id The vendor ID
 * @param string $tender_title The tender title
 * @param string $deadline The deadline date
 * @return bool Success status
 */
function notifyVendorAboutDeadline($vendor_id, $tender_title, $deadline) {
    $title = "Tender Deadline Reminder";
    $message = "The tender \"{$tender_title}\" closes on {$deadline}. Make sure to submit your bid on time!";
    
    return createNotification($vendor_id, $title, $message, 'warning');
}

/**
 * Get unread notification count for a user
 * 
 * @param int $user_id The user ID
 * @return int Number of unread notifications
 */
function getUnreadNotificationCount($user_id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = FALSE");
        $stmt->execute([$user_id]);
        return $stmt->fetchColumn();
    } catch (PDOException $e) {
        error_log("Error getting unread notification count: " . $e->getMessage());
        return 0;
    }
}

/**
 * Mark notification as read
 * 
 * @param int $notification_id The notification ID
 * @param int $user_id The user ID (for security)
 * @return bool Success status
 */
function markNotificationAsRead($notification_id, $user_id) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = TRUE WHERE id = ? AND user_id = ?");
        return $stmt->execute([$notification_id, $user_id]);
    } catch (PDOException $e) {
        error_log("Error marking notification as read: " . $e->getMessage());
        return false;
    }
}

/**
 * Delete old notifications (cleanup function)
 * 
 * @param int $days_old Delete notifications older than this many days
 * @return int Number of notifications deleted
 */
function cleanupOldNotifications($days_old = 90) {
    global $pdo;
    
    try {
        $stmt = $pdo->prepare("DELETE FROM notifications WHERE created_at < DATE_SUB(NOW(), INTERVAL ? DAY)");
        $stmt->execute([$days_old]);
        return $stmt->rowCount();
    } catch (PDOException $e) {
        error_log("Error cleaning up old notifications: " . $e->getMessage());
        return 0;
    }
}
?>
