<?php
include 'config/db_connect.php';

echo "<h2>Password Fix Utility</h2>";

// Define users and their passwords
$users = [
    ['admin', 'admin123', 'admin'],
    ['owner1', 'owner123', 'owner'],
    ['renter1', 'renter123', 'renter']
];

echo "<pre>";
foreach ($users as $user_data) {
    $username = $user_data[0];
    $password = $user_data[1];
    $role = $user_data[2];
    
    // Hash the password
    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
    
    // Update the user
    try {
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE username = ? AND role = ?");
        $result = $stmt->execute([$hashed_password, $username, $role]);
        
        if ($result && $stmt->rowCount() > 0) {
            echo "✅ Updated password for '$username' to '$password' (Role: $role)\n";
            echo "   Hash: $hashed_password\n\n";
        } else {
            echo "❌ User '$username' not found or already updated\n";
            echo "   Trying to insert user...\n";
            
            // Try to insert if not exists
            $insert = $pdo->prepare("
                INSERT INTO users (username, password, role, full_name, email) 
                VALUES (?, ?, ?, ?, ?)
            ");
            $insert->execute([$username, $hashed_password, $role, ucfirst(str_replace('1', '', $username)) . ' User', $username . '@example.com']);
            echo "✅ Inserted new user '$username' with password '$password'\n\n";
        }
    } catch (Exception $e) {
        echo "⚠️ Error: " . $e->getMessage() . "\n\n";
    }
}
echo "</pre>";

// Test the passwords
echo "<h3>Testing Login Functionality</h3>";
echo "<pre>";
foreach ($users as $user_data) {
    $username = $user_data[0];
    $password = $user_data[1];
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    
    if ($user) {
        if (password_verify($password, $user['password'])) {
            echo "✅ Password for '$username' is CORRECT\n";
        } else {
            echo "❌ Password for '$username' is INCORRECT\n";
        }
    } else {
        echo "❌ User '$username' not found\n";
    }
}
echo "</pre>";

echo "<h3>Demo Credentials:</h3>";
echo "<ul>";
echo "<li><strong>Admin:</strong> admin / admin123</li>";
echo "<li><strong>Owner:</strong> owner1 / owner123</li>";
echo "<li><strong>Renter:</strong> renter1 / renter123</li>";
echo "</ul>";
echo "<p><a href='login.php?role=admin' class='btn btn-primary'>Login as Admin</a></p>";
?>