<?php
/**
 * FILE: setup/migrate-to-length-width.php
 * PURPOSE: Migrate properties table from bedrooms/bathrooms to length/width
 */

require __DIR__ . '/../config.php';

try {
    // Check if length column already exists
    $columns = $pdo->query("PRAGMA table_info(properties)")->fetchAll();
    $columnNames = array_column($columns, 'name');
    
    $hasLength = in_array('length', $columnNames);
    $hasWidth = in_array('width', $columnNames);
    
    if (!$hasLength) {
        $pdo->exec("ALTER TABLE properties ADD COLUMN length REAL DEFAULT NULL");
        echo "✅ Added 'length' column to properties table\n";
    } else {
        echo "ℹ️  'length' column already exists\n";
    }
    
    if (!$hasWidth) {
        $pdo->exec("ALTER TABLE properties ADD COLUMN width REAL DEFAULT NULL");
        echo "✅ Added 'width' column to properties table\n";
    } else {
        echo "ℹ️  'width' column already exists\n";
    }
    
    echo "\n✅ Database migration completed!\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage() . "\n";
}
?>
