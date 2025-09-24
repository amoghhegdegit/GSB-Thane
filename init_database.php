<?php
require_once 'config/config.php';

echo "<h2>GSB Website - Database Initialization</h2>\n";

try {
    // Read the SQL file
    $sql = file_get_contents('database_sqlite.sql');
    
    if ($sql === false) {
        throw new Exception('Could not read database_sqlite.sql file');
    }
    
    // Split the SQL into individual statements
    $statements = array_filter(array_map('trim', explode(';', $sql)));
    
    echo "<h3>Initializing SQLite database...</h3>\n";
    
    // Execute each statement
    foreach ($statements as $statement) {
        if (!empty($statement)) {
            try {
                $db->exec($statement);
                // Don't echo every statement to avoid clutter
            } catch (PDOException $e) {
                echo "<p style='color: red;'>Error executing statement: " . $e->getMessage() . "</p>\n";
                echo "<pre>" . htmlspecialchars($statement) . "</pre>\n";
            }
        }
    }
    
    echo "<h3 style='color: green;'>Database initialized successfully!</h3>\n";
    echo "<p>SQLite database created at: " . DB_PATH . "</p>\n";
    
    // Verify tables were created
    $stmt = $db->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name");
    $tables = $stmt->fetchAll(PDO::FETCH_COLUMN);
    
    echo "<h4>Tables created:</h4>\n";
    echo "<ul>\n";
    foreach ($tables as $table) {
        echo "<li>" . htmlspecialchars($table) . "</li>\n";
    }
    echo "</ul>\n";
    
    echo "<p><a href='sample_data.php'>Add Sample Data</a> | <a href='index.php'>Go to Homepage</a></p>\n";
    
} catch (Exception $e) {
    echo "<h3 style='color: red;'>Error initializing database:</h3>\n";
    echo "<p>" . $e->getMessage() . "</p>\n";
}
?>