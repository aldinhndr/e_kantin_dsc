<?php
// FILE: src/config/database.php

// 1. Header: Agar browser mengizinkan akses dari Frontend (CORS)
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// 2. Konfigurasi Database (Sesuai XAMPP standar)
$host = "sql105.byethost11.com";
$db_name = "b11_40753284_e_kantin_dsc"; // Pastikan nama ini sama dengan di phpMyAdmin
$username = "b11_40753284";
$password = "Aldin150406"; // XAMPP default biasanya kosong

try {
    // 3. Membuat Koneksi menggunakan PDO (Lebih aman dari mysqli biasa)
    $conn = new PDO("mysql:host=" . $host . ";dbname=" . $db_name, $username, $password);
    
    // Set agar PHP melapor jika ada error SQL
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // (Opsional) Uncomment baris bawah ini jika ingin tes koneksi di browser
    // echo json_encode(["status" => "success", "message" => "Database Terhubung!"]);

} catch(PDOException $exception) {
    // Jika gagal, tampilkan pesan error
    echo json_encode(["status" => "error", "message" => "Connection error: " . $exception->getMessage()]);
    exit(); // Stop proses jika database mati
}
?>