<?php
// FILE: src/controllers/UserController.php

// =======================================================================
// 1. KONFIGURASI OUTPUT & CORS (UPDATE KRUSIAL)
// =======================================================================

// Matikan tampilan error PHP agar tidak merusak format JSON
error_reporting(0);
ini_set('display_errors', 0);

// Mulai Buffer Output
ob_start();

// --- HEADER CORS LENGKAP ---
// Izinkan akses dari domain manapun (Penting untuk akses dari HP)
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// --- HANDLE PREFLIGHT REQUEST ---
// Jika browser tanya "Boleh kirim data?", jawab "OK" dulu
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// =======================================================================
// 2. KONEKSI DATABASE
// =======================================================================

$path = '../config/database.php';
if (file_exists($path)) {
    include_once $path;
} else {
    // Jika file config hilang, kirim JSON error bersih
    ob_end_clean();
    echo json_encode(["status" => "error", "message" => "Database config not found"]);
    exit();
}

// BERSIHKAN BUFFER: Hapus spasi/enter liar yang mungkin muncul dari file database.php
ob_end_clean(); 

// =======================================================================
// 3. LOGIKA UTAMA
// =======================================================================

// Tangkap input JSON (untuk request biasa)
$input = file_get_contents("php://input");
$jsonInput = json_decode($input, true);

// Tentukan Action (Bisa dari GET URL atau Body JSON atau Form Data POST)
$action = $_GET['action'] ?? ($jsonInput['action'] ?? ($_POST['action'] ?? ''));

switch ($action) {

    // =======================================================================
    // 1. GET USER INFO
    // =======================================================================
    case 'get_user_info':
        $id_user = $jsonInput['id_user'] ?? ($_POST['id_user'] ?? null);

        if ($id_user) {
            try {
                // Ambil data User lengkap
                $stmt = $conn->prepare("SELECT id_user, nama, email, role, saldo, no_hp, foto, pin FROM users WHERE id_user = ?");
                $stmt->execute([$id_user]);
                $user = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($user) {
                    // Default Foto jika kosong
                    if(empty($user['foto'])) $user['foto'] = 'assets/img/default-avatar.png';
                    
                    // Default Role jika kosong
                    if(empty($user['role'])) $user['role'] = 'mahasiswa'; // Konsisten huruf kecil

                    // Masking PIN (Jangan kirim PIN asli ke frontend demi keamanan)
                    $user['pin'] = '******'; 

                    echo json_encode(["status" => "success", "data" => $user]);
                } else {
                    echo json_encode(["status" => "error", "message" => "User tidak ditemukan"]);
                }
            } catch (Exception $e) {
                echo json_encode(["status" => "error", "message" => "SQL Error: " . $e->getMessage()]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "ID User kosong"]);
        }
        break;

    // =======================================================================
    // 2. UPDATE PROFILE
    // =======================================================================
    case 'update_profile':
        $id_user = $jsonInput['id_user'] ?? null;
        $nama    = $jsonInput['nama'] ?? null;
        $email   = $jsonInput['email'] ?? null;

        if (!$id_user || !$nama || !$email) {
            echo json_encode(["status" => "error", "message" => "Data tidak lengkap"]); 
            exit;
        }

        try {
            $namaClean = htmlspecialchars(strip_tags($nama));
            $emailClean = htmlspecialchars(strip_tags($email));

            // Cek apakah email sudah dipakai orang lain
            $check = $conn->prepare("SELECT id_user FROM users WHERE email = ? AND id_user != ?");
            $check->execute([$emailClean, $id_user]);
            if($check->rowCount() > 0){
                echo json_encode(["status" => "error", "message" => "Email sudah digunakan user lain"]);
                exit;
            }

            $sql = "UPDATE users SET nama = ?, email = ? WHERE id_user = ?";
            $stmt = $conn->prepare($sql);
            
            if($stmt->execute([$namaClean, $emailClean, $id_user])) {
                echo json_encode(["status" => "success", "message" => "Profil berhasil diupdate"]);
            } else {
                echo json_encode(["status" => "error", "message" => "Gagal update database"]);
            }
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
        break;

    // =======================================================================
    // 3. UPLOAD FOTO (Handling ByteHost Path)
    // =======================================================================
    case 'upload_avatar':
        $id_user = $_POST['id_user'] ?? null;
        
        if ($id_user && isset($_FILES['avatar'])) {
            
            // Tentukan lokasi upload yang benar di server
            // Path Relatif: Mundur 2 folder (ke src) -> Mundur 1 folder (ke root) -> Masuk public/assets/uploads
            $targetDir = "../../public/assets/uploads/";
            
            // Buat folder jika belum ada
            if (!file_exists($targetDir)) {
                mkdir($targetDir, 0755, true);
            }

            // Generate nama file unik
            $fileExt = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
            $fileName = "user_" . $id_user . "_" . time() . "." . $fileExt;
            $targetFile = $targetDir . $fileName;
            
            // Path yang akan disimpan di Database (URL akses dari browser)
            $dbPath = "assets/uploads/" . $fileName;

            // Validasi Tipe File (Hanya Gambar)
            $allowedTypes = ['jpg', 'jpeg', 'png', 'gif'];
            if(!in_array($fileExt, $allowedTypes)){
                echo json_encode(["status" => "error", "message" => "Hanya boleh file JPG, PNG, GIF"]);
                exit;
            }

            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $targetFile)) {
                try {
                    $stmt = $conn->prepare("UPDATE users SET foto = ? WHERE id_user = ?");
                    $stmt->execute([$dbPath, $id_user]);
                    echo json_encode(["status" => "success", "message" => "Foto berhasil diupload", "path" => $dbPath]);
                } catch (Exception $e) {
                    echo json_encode(["status" => "error", "message" => "DB Error: " . $e->getMessage()]);
                }
            } else {
                echo json_encode(["status" => "error", "message" => "Gagal memindahkan file ke folder uploads"]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "File atau ID User tidak ditemukan"]);
        }
        break;

    // =======================================================================
    // 4. CHANGE PASSWORD / PIN (Fitur Tambahan)
    // =======================================================================
    case 'change_security':
        $id_user = $jsonInput['id_user'] ?? null;
        $new_pin = $jsonInput['pin'] ?? null;
        $new_pass = $jsonInput['password'] ?? null;

        if($id_user) {
            $updates = [];
            $params = [];

            if($new_pin) {
                $updates[] = "pin = ?";
                $params[] = $new_pin;
            }
            if($new_pass) {
                $updates[] = "password = ?";
                $params[] = password_hash($new_pass, PASSWORD_DEFAULT);
            }
            
            $params[] = $id_user; // Untuk WHERE clause

            if(count($updates) > 0) {
                $sql = "UPDATE users SET " . implode(", ", $updates) . " WHERE id_user = ?";
                $stmt = $conn->prepare($sql);
                if($stmt->execute($params)) {
                    echo json_encode(["status" => "success", "message" => "Keamanan akun diperbarui"]);
                } else {
                    echo json_encode(["status" => "error", "message" => "Gagal update"]);
                }
            } else {
                echo json_encode(["status" => "error", "message" => "Tidak ada data yang diubah"]);
            }
        }
        break;

    default:
        echo json_encode(["status" => "error", "message" => "Action tidak valid"]);
        break;
}
?>