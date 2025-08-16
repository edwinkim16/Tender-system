<?php
require_once 'db.php';

echo "<h2>Database Users Check</h2>";

try {
    $stmt = $pdo->query("SELECT id, name, email, role, status, created_at FROM users ORDER BY role, created_at");
    $users = $stmt->fetchAll();
    
    if (empty($users)) {
        echo "<p>No users found in database.</p>";
    } else {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Created</th></tr>";
        
        foreach ($users as $user) {
            echo "<tr>";
            echo "<td>" . htmlspecialchars($user['id']) . "</td>";
            echo "<td>" . htmlspecialchars($user['name']) . "</td>";
            echo "<td>" . htmlspecialchars($user['email']) . "</td>";
            echo "<td>" . htmlspecialchars($user['role']) . "</td>";
            echo "<td>" . htmlspecialchars($user['status']) . "</td>";
            echo "<td>" . htmlspecialchars($user['created_at']) . "</td>";
            echo "</tr>";
        }
        
        echo "</table>";
    }
    
    // Check role distribution
    echo "<h3>Role Distribution:</h3>";
    $stmt = $pdo->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
    $roleCounts = $stmt->fetchAll();
    
    foreach ($roleCounts as $roleCount) {
        echo "<p><strong>" . htmlspecialchars($roleCount['role']) . ":</strong> " . $roleCount['count'] . " users</p>";
    }
    
} catch (Exception $e) {
    echo "<p>Error: " . $e->getMessage() . "</p>";
}

echo "<p><a href='login.php'>Back to Login</a></p>";
?>




