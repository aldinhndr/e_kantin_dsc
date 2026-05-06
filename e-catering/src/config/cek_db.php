<?php
// FILE: src/config/cek_db.php
header("Content-Type: text/plain");
include_once 'database.php';

try {
    echo "=== STRUKTUR TABEL MASTER_MENU ===\n";
    $stmt = $conn->query("DESCRIBE master_menu");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $col) {
        echo "- " . $col['Field'] . " (" . $col['Type'] . ")\n";
    }

    echo "\n=== STRUKTUR TABEL JADWAL_MENU ===\n";
    $stmt = $conn->query("DESCRIBE jadwal_menu");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $col) {
        echo "- " . $col['Field'] . " (" . $col['Type'] . ")\n";
    }
    
    echo "\n=== STRUKTUR TABEL PESANAN ===\n";
    $stmt = $conn->query("DESCRIBE pesanan");
    $columns = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($columns as $col) {
        echo "- " . $col['Field'] . " (" . $col['Type'] . ")\n";
    }

} catch (PDOException $e) {
    echo "Error Database: " . $e->getMessage();
}
?>