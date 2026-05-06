<?php
// FILE: src/controllers/AuthController.php

// =======================================================================
// 1. KONFIGURASI OUTPUT & CORS (UPDATE KRUSIAL)
// =======================================================================

// Matikan tampilan error PHP agar tidak merusak format JSON
error_reporting(0);
ini_set('display_errors', 0);

// Mulai Buffer
ob_start();

// --- UPDATE: HEADER CORS LENGKAP ---
// 1. Izinkan akses dari domain/ip manapun
header("Access-Control-Allow-Origin: *");
// 2. Izinkan tipe konten JSON
header("Content-Type: application/json; charset=UTF-8");
// 3. Izinkan metode POST dan OPTIONS (Penting untuk Preflight Browser)
header("Access-Control-Allow-Methods: POST, OPTIONS");
// 4. Izinkan header spesifik
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// --- UPDATE: HANDLE PREFLIGHT REQUEST ---
// Jika browser bertanya "Boleh kirim data?", server harus jawab "OK" (200) dulu
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// =======================================================================
// 2. KONEKSI DATABASE
// =======================================================================

include_once '../config/database.php';

// BERSIHKAN BUFFER: Hapus spasi/enter liar yang mungkin muncul dari file database.php
ob_end_clean();

// =======================================================================
// 3. LOGIKA UTAMA
// =======================================================================

$input = file_get_contents("php://input");
$data = json_decode($input);

// Validasi Data Input Kosong
if (empty($data)) {
    echo json_encode(["status" => "error", "message" => "Data tidak diterima"]);
    exit();
}

$action = isset($data->action) ? $data->action : 'login';

try {
    // -------------------------------------------------------------------
    // A. REGISTRASI (DAFTAR BARU)
    // -------------------------------------------------------------------
    if ($action === 'register') {
        if (!isset($data->nama) || !isset($data->email) || !isset($data->password) || !isset($data->role)) {
            echo json_encode(["status" => "error", "message" => "Data tidak lengkap!"]);
            exit();
        }

        // Sanitisasi
        $nama = htmlspecialchars(strip_tags($data->nama));
        $email = htmlspecialchars(strip_tags($data->email));
        $role = htmlspecialchars(strip_tags($data->role));
        $pass = $data->password;
        $pin  = isset($data->pin) ? htmlspecialchars(strip_tags($data->pin)) : '123456';

        // Cek Email Kembar
        $checkStmt = $conn->prepare("SELECT id_user FROM users WHERE email = :email LIMIT 1");
        $checkStmt->bindParam(':email', $email);
        $checkStmt->execute();

        if ($checkStmt->rowCount() > 0) {
            echo json_encode(["status" => "error", "message" => "Email sudah terdaftar!"]);
            exit();
        }

        // Simpan Data
        $sql = "INSERT INTO users (nama, email, password, role, pin, saldo, created_at) 
                VALUES (:nama, :email, :pass, :role, :pin, 0, NOW())";
        
        $stmt = $conn->prepare($sql);
        $hashedPass = password_hash($pass, PASSWORD_DEFAULT); 

        $stmt->bindParam(':nama', $nama);
        $stmt->bindParam(':email', $email);
        $stmt->bindParam(':pass', $hashedPass);
        $stmt->bindParam(':role', $role);
        $stmt->bindParam(':pin', $pin);

        if ($stmt->execute()) {
            echo json_encode(["status" => "success", "message" => "Registrasi Berhasil! Silakan Login."]);
        } else {
            echo json_encode(["status" => "error", "message" => "Gagal menyimpan data."]);
        }
    }

    // -------------------------------------------------------------------
    // B. LOGIN (MASUK)
    // -------------------------------------------------------------------
    elseif ($action === 'login') {
        if (!isset($data->email) || !isset($data->password)) {
            echo json_encode(["status" => "error", "message" => "Email & Password wajib diisi!"]);
            exit();
        }

        $email = htmlspecialchars(strip_tags($data->email));
        
        $stmt = $conn->prepare("SELECT * FROM users WHERE email = :email LIMIT 1");
        $stmt->bindParam(':email', $email);
        $stmt->execute();
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user) {
            // Verifikasi Password (Mendukung Hash & Plain Text untuk Legacy/Demo)
            $isCorrect = password_verify($data->password, $user['password']) || ($data->password === $user['password']);

            if ($isCorrect) {
                unset($user['password']); // Hapus password demi keamanan
                
                // Default Foto jika kosong
                if(empty($user['foto'])) $user['foto'] = 'assets/img/default-avatar.png';

                echo json_encode(["status" => "success", "message" => "Login Berhasil", "data" => $user]);
            } else {
                echo json_encode(["status" => "error", "message" => "Password salah!"]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "Email belum terdaftar."]);
        }
    } 
    
    // -------------------------------------------------------------------
    // C. AKSI TIDAK DIKENAL
    // -------------------------------------------------------------------
    else {
        echo json_encode(["status" => "error", "message" => "Aksi tidak dikenal"]);
    }

} catch (PDOException $e) {
    // Tangkap error database dan kirim sebagai JSON yang valid
    echo json_encode(["status" => "error", "message" => "Database Error: " . $e->getMessage()]);
}
?>