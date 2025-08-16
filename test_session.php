<?php
session_start();
require_once 'db.php';

echo "<h2>Session Test</h2>";
echo "<pre>";

echo "Session ID: " . session_id() . "\n";
echo "Session variables:\n";
print_r($_SESSION);

echo "\nUser logged in: " . (isLoggedIn() ? 'Yes' : 'No') . "\n";
echo "User role: " . (getUserRole() ?: 'None') . "\n";

if (isLoggedIn()) {
    echo "Role checks:\n";
    echo "  - Is admin: " . (hasRole('admin') ? 'Yes' : 'No') . "\n";
    echo "  - Is vendor: " . (hasRole('vendor') ? 'Yes' : 'No') . "\n";
    echo "  - Is superadmin: " . (hasRole('superadmin') ? 'Yes' : 'No') . "\n";
    
    echo "\nRedirect URLs:\n";
    $role = getUserRole();
    if ($role === 'vendor') {
        echo "  - Would redirect to: vendor/dashboard.php\n";
    } elseif ($role === 'admin') {
        echo "  - Would redirect to: admin/dashboard.php\n";
    } elseif ($role === 'superadmin') {
        echo "  - Would redirect to: superadmin/dashboard.php\n";
    } else {
        echo "  - Would redirect to: index.php\n";
    }
}

echo "</pre>";

echo "<p><a href='login.php'>Back to Login</a></p>";
echo "<p><a href='logout.php'>Logout</a></p>";
?>




