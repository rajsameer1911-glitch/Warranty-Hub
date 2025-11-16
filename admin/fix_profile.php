<?php
require_once '../config/database.php';

try {
    // Check if admin_sessions table exists
    $stmt = $pdo->query("SHOW TABLES LIKE 'admin_sessions'");
    $table_exists = $stmt->rowCount() > 0;
    
    if (!$table_exists) {
        echo "Creating admin_sessions table...<br>";
        
        // Create admin_sessions table
        $sql = "CREATE TABLE admin_sessions (
            id INT AUTO_INCREMENT PRIMARY KEY,
            admin_id INT NOT NULL,
            login_time TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            logout_time TIMESTAMP NULL,
            ip_address VARCHAR(45),
            user_agent TEXT,
            session_token VARCHAR(255),
            is_active BOOLEAN DEFAULT TRUE,
            FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE,
            INDEX idx_admin_id (admin_id),
            INDEX idx_login_time (login_time)
        )";
        
        $pdo->exec($sql);
        echo "✅ admin_sessions table created successfully!<br>";
        
        // Insert some sample session data for existing admins
        $stmt = $pdo->query("SELECT id FROM admins");
        $admins = $stmt->fetchAll(PDO::FETCH_COLUMN);
        
        foreach ($admins as $admin_id) {
            // Insert a few sample login sessions
            $sample_sessions = rand(5, 20);
            for ($i = 0; $i < $sample_sessions; $i++) {
                $login_time = date('Y-m-d H:i:s', strtotime("-" . rand(1, 90) . " days"));
                $logout_time = date('Y-m-d H:i:s', strtotime($login_time . " +" . rand(30, 480) . " minutes"));
                
                $stmt = $pdo->prepare("INSERT INTO admin_sessions (admin_id, login_time, logout_time, ip_address, is_active) VALUES (?, ?, ?, ?, 0)");
                $stmt->execute([$admin_id, $login_time, $logout_time, '127.0.0.1']);
            }
        }
        
        echo "✅ Sample session data added for existing admins!<br>";
        
    } else {
        echo "✅ admin_sessions table already exists!<br>";
    }
    
    echo "<br><strong>Database update completed successfully!</strong><br>";
    echo "<br><a href='profile.php' class='btn btn-primary' style='background: linear-gradient(135deg, #667eea, #764ba2); border: none; color: white; padding: 10px 20px; text-decoration: none; border-radius: 8px;'>Go to Admin Profile</a>";
    echo "<br><br><a href='dashboard.php' class='btn btn-secondary' style='background: linear-gradient(135deg, #4facfe, #00f2fe); border: none; color: white; padding: 10px 20px; text-decoration: none; border-radius: 8px; margin-left: 10px;'>Back to Dashboard</a>";
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
    echo "<br><br><a href='dashboard.php' style='color: #007bff;'>Back to Dashboard</a>";
}
?>
