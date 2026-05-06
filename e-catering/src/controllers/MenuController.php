<?php
// FILE: src/controllers/MenuController.php (FULL CRUD VERSION)
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
// Izinkan method POST untuk input data
header("Access-Control-Allow-Methods: POST, GET");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

// 1. INCLUDE DATABASE
$path = '../config/database.php';
if (file_exists($path)) {
    include_once $path;
} else {
    echo json_encode(["status" => "error", "message" => "Database config not found"]);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];

// =================================================================================
// 1. GET MENU (TAMPILKAN DATA)
// =================================================================================
if ($method === 'GET') {
    try {
        // Kita ambil langsung dari master_menu agar Admin bisa melihat semua menu
        // Walaupun belum dijadwalkan (belum masuk jadwal_menu)
        
        $sql = "SELECT 
                    id_menu as id_jadwal,  -- Kita alias-kan biar frontend tidak error
                    id_menu,               -- ID Asli untuk keperluan hapus
                    nama_makanan as nama, 
                    harga_dasar as harga, 
                    foto as img, 
                    kantin, 
                    kategori,
                    100 as stok,           -- Stok dummy agar tombol 'Pesan' aktif
                    'BUKA' as status
                FROM master_menu 
                ORDER BY id_menu DESC";    // Urutkan dari yang terbaru

        $stmt = $conn->prepare($sql);
        $stmt->execute();
        $menus = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Validasi Foto Kosong
        foreach ($menus as &$menu) {
            if (empty($menu['img'])) {
                $menu['img'] = 'assets/img/menu-default.jpg';
            }
        }

        echo json_encode(["status" => "success", "data" => $menus]);

    } catch (PDOException $e) {
        echo json_encode(["status" => "error", "message" => "Database Error: " . $e->getMessage()]);
    }
}

// =================================================================================
// 2. POST MENU (TAMBAH & HAPUS)
// =================================================================================
else if ($method === 'POST') {
    
    // Cek apakah request berupa JSON (untuk delete) atau Form Data (untuk upload)
    $inputJSON = json_decode(file_get_contents("php://input"), true);
    $action = $_POST['action'] ?? ($inputJSON['action'] ?? '');

    // --- A. TAMBAH MENU BARU (Action: add_menu) ---
    if ($action === 'add_menu') {
        $nama     = $_POST['nama'] ?? '';
        $harga    = $_POST['harga'] ?? 0;
        $kantin   = $_POST['kantin'] ?? 'Kantin Kampus';
        $kategori = $_POST['kategori'] ?? 'makanan';
        
        // Validasi Input Dasar
        if(empty($nama) || empty($harga)) {
            echo json_encode(["status" => "error", "message" => "Nama dan Harga wajib diisi"]);
            exit();
        }

        // Handle Upload Foto
        $dbPath = 'assets/img/menu-default.jpg'; // Gambar default jika user tidak upload
        
        if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
            // Folder tujuan (Naik 2 level ke public/assets...)
            $targetDir = "../../public/assets/img/menu/";
            
            // Buat folder jika belum ada
            if (!file_exists($targetDir)) {
                mkdir($targetDir, 0777, true);
            }
            
            // Rename file agar unik (menu_TIMESTAMP.jpg)
            $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
            $fileName = "menu_" . time() . "." . $ext;
            
            // Pindahkan file
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $targetDir . $fileName)) {
                // Simpan path relatif untuk database
                $dbPath = "assets/img/menu/" . $fileName;
            }
        }

        try {
            // Query Insert ke master_menu
            $sql = "INSERT INTO master_menu (nama_makanan, harga_dasar, kantin, kategori, foto, rating, deskripsi) 
                    VALUES (?, ?, ?, ?, ?, 5.0, '-')";
            $stmt = $conn->prepare($sql);
            
            if($stmt->execute([$nama, $harga, $kantin, $kategori, $dbPath])) {
                echo json_encode(["status" => "success", "message" => "Menu berhasil ditambahkan!"]);
            } else {
                echo json_encode(["status" => "error", "message" => "Gagal menyimpan ke database."]);
            }
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => "SQL Error: " . $e->getMessage()]);
        }
    }

    // --- B. EDIT MENU (UPDATE) ---
    else if ($action === 'update_menu') {
        $id_menu = $_POST['id_menu'] ?? null;
        
        if(!$id_menu) {
            echo json_encode(["status" => "error", "message" => "ID Menu tidak ditemukan"]); exit;
        }

        try {
            // Cek apakah ada foto baru?
            if (isset($_FILES['foto']) && $_FILES['foto']['error'] == 0) {
                // Ada Foto Baru -> Update Semua Kolom + Foto
                $targetDir = "../../public/assets/img/menu/";
                if (!file_exists($targetDir)) mkdir($targetDir, 0777, true);
                $ext = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
                $fileName = "menu_" . $id_menu . "_" . time() . "." . $ext;
                $dbPath = "assets/img/menu/" . $fileName;
                move_uploaded_file($_FILES['foto']['tmp_name'], $targetDir . $fileName);

                $sql = "UPDATE master_menu SET nama_makanan=?, harga_dasar=?, kantin=?, kategori=?, foto=? WHERE id_menu=?";
                $stmt = $conn->prepare($sql);
                $stmt->execute([$nama, $harga, $kantin, $kategori, $dbPath, $id_menu]);
            } else {
                // Tidak Ada Foto Baru -> Update Data Saja (Foto Tetap)
                $sql = "UPDATE master_menu SET nama_makanan=?, harga_dasar=?, kantin=?, kategori=? WHERE id_menu=?";
                $stmt = $conn->prepare($sql);
                $stmt->execute([$nama, $harga, $kantin, $kategori, $id_menu]);
            }
            
            echo json_encode(["status" => "success", "message" => "Menu berhasil diupdate"]);
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
    }

    // --- B. HAPUS MENU (Action: delete_menu) ---
    else if ($action === 'delete_menu') {
        $id = $inputJSON['id_menu'] ?? null;

        if($id) {
            try {
                // Hapus file gambarnya dulu (Opsional, fitur pro)
                $stmt = $conn->prepare("SELECT foto FROM master_menu WHERE id_menu = ?");
                $stmt->execute([$id]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if ($row && $row['foto'] !== 'assets/img/menu-default.jpg') {
                    $filePath = "../../public/" . $row['foto'];
                    if (file_exists($filePath)) unlink($filePath);
                }

                // Hapus data dari DB
                $del = $conn->prepare("DELETE FROM master_menu WHERE id_menu = ?");
                $del->execute([$id]);
                
                echo json_encode(["status" => "success", "message" => "Menu berhasil dihapus"]);
            } catch (Exception $e) {
                echo json_encode(["status" => "error", "message" => "Gagal hapus: " . $e->getMessage()]);
            }
        } else {
            echo json_encode(["status" => "error", "message" => "ID Menu tidak ditemukan"]);
        }
    }
    
    else {
        echo json_encode(["status" => "error", "message" => "Action tidak dikenali: " . $action]);
    }
}
?>