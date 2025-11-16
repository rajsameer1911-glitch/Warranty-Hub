<?php
require_once 'config/database.php';

try {
    // Check if full_name column exists in admins table
    $stmt = $pdo->query("DESCRIBE admins");
    $columns = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    if (!in_array('full_name', $columns)) {
        echo "Adding full_name column to admins table...<br>";
        
        // Add full_name column
        $pdo->exec("ALTER TABLE admins ADD COLUMN full_name VARCHAR(100) NOT NULL DEFAULT '' AFTER password");
        
        // Add updated_at column if it doesn't exist
        if (!in_array('updated_at', $columns)) {
            $pdo->exec("ALTER TABLE admins ADD COLUMN updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER created_at");
        }
        
        // Update role enum to include new roles
        $pdo->exec("ALTER TABLE admins MODIFY COLUMN role ENUM('super_admin', 'admin', 'manager', 'service_center', 'retail_partner') DEFAULT 'admin'");
        
        // Update existing admin record with full_name
        $pdo->exec("UPDATE admins SET full_name = 'System Administrator' WHERE username = 'admin'");
        
        echo "✅ Database updated successfully!<br>";
        echo "✅ full_name column added<br>";
        echo "✅ updated_at column added<br>";
        echo "✅ Role enum updated<br>";
        echo "✅ Existing admin record updated<br>";
        
    } else {
        echo "✅ Database is already up to date!<br>";
    }
    
    // Show current table structure
    echo "<br><strong>Current admins table structure:</strong><br>";
    $stmt = $pdo->query("DESCRIBE admins");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<table border='1' style='border-collapse: collapse; margin: 10px 0;'>";
    echo "<tr><th>Field</th><th>Type</th><th>Null</th><th>Key</th><th>Default</th><th>Extra</th></tr>";
    foreach ($columns as $column) {
        echo "<tr>";
        echo "<td>{$column['Field']}</td>";
        echo "<td>{$column['Type']}</td>";
        echo "<td>{$column['Null']}</td>";
        echo "<td>{$column['Key']}</td>";
        echo "<td>{$column['Default']}</td>";
        echo "<td>{$column['Extra']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    echo "<br><a href='admin/signup.php' style='background: #007bff; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px;'>Try Admin Signup Again</a>";
    echo "<br><br><a href='admin/portal.php' style='background: #28a745; color: white; padding: 10px 20px; text-decoration: none; border-radius: 5px; margin-left: 10px;'>Go to Admin Portal</a>";
    
} catch (PDOException $e) {
    echo "❌ Error updating database: " . $e->getMessage();
}
?>
