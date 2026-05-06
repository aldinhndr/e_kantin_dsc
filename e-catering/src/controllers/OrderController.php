<?php
// FILE: src/controllers/OrderController.php (FINAL FULL VERSION)
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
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

$data = json_decode(file_get_contents("php://input"));
$action = isset($data->action) ? $data->action : '';

switch ($action) {

    // =======================================================================
    // 1. FITUR USER: BUAT PESANAN (TRANSAKSI ATOMIK)
    // =======================================================================
    case 'create_order':
        // A. Validasi Waktu (Cut-off Time 15.00 WIB)
        date_default_timezone_set('Asia/Jakarta');
        $currentHour = (int)date('H');

        // Jika jam 15.00 atau lebih (misal 15.01), tolak pesanan.
        if ($currentHour >= 15) {
            echo json_encode([
                "status" => "error", 
                "message" => "Maaf, pemesanan sudah ditutup (Batas Pkl 15.00 WIB)."
            ]);
            exit();
        }

        $id_user   = $data->id_user ?? null;
        $id_jadwal = $data->id_jadwal ?? null;
        $qty       = $data->qty ?? 1;
        $lokasi    = $data->lokasi ?? '-'; // Lokasi Antar (Penting buat Dosen)
        
        if (!$id_user || !$id_jadwal) {
            echo json_encode(["status" => "error", "message" => "Data tidak lengkap"]); exit();
        }

        try {
            $conn->beginTransaction();

            // B. Cek Stok & Kunci Baris (Row Locking)
            $stmtM = $conn->prepare("SELECT m.harga_dasar, j.kuota, m.nama_makanan FROM jadwal_menu j JOIN master_menu m ON j.id_menu = m.id_menu WHERE j.id_jadwal = ? FOR UPDATE");
            $stmtM->execute([$id_jadwal]);
            $menu = $stmtM->fetch(PDO::FETCH_ASSOC);

            if ($menu['kuota'] < $qty) throw new Exception("Stok Habis! Menu '{$menu['nama_makanan']}' sisa {$menu['kuota']}.");
            
            $total = $menu['harga_dasar'] * $qty;

            // C. Cek Saldo User
            $stmtU = $conn->prepare("SELECT saldo FROM users WHERE id_user = ? FOR UPDATE");
            $stmtU->execute([$id_user]);
            $user = $stmtU->fetch(PDO::FETCH_ASSOC);

            if ($user['saldo'] < $total) throw new Exception("Saldo E-Wallet tidak cukup. Total: Rp ".number_format($total));

            // D. Eksekusi Potong Saldo & Stok
            $conn->prepare("UPDATE users SET saldo = saldo - ? WHERE id_user = ?")->execute([$total, $id_user]);
            $conn->prepare("UPDATE jadwal_menu SET kuota = kuota - ? WHERE id_jadwal = ?")->execute([$qty, $id_jadwal]);

            // E. Simpan Pesanan
            $sqlInsert = "INSERT INTO pesanan (id_user, id_jadwal, qty, total_bayar, status, waktu_pesan, lokasi_antar) VALUES (?, ?, ?, ?, 'MENUNGGU_KONFIRMASI', NOW(), ?)";
            $conn->prepare($sqlInsert)->execute([$id_user, $id_jadwal, $qty, $total, $lokasi]);

            $conn->commit();
            echo json_encode(["status" => "success", "message" => "Pesanan Berhasil!"]);
        } catch (Exception $e) {
            $conn->rollBack();
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
        break;

    // =======================================================================
    // 2. FITUR USER: LIHAT RIWAYAT (Disesuaikan dengan HTML Anda)
    // =======================================================================
    case 'get_user_orders':
        $id_user = $data->id_user ?? null;
        try {
            $sql = "SELECT p.id_pesanan AS id_order, p.status, p.total_bayar AS total, 
                           m.nama_makanan AS menu_nama, m.kantin, p.lokasi_antar AS lokasi,
                           DATE_FORMAT(p.waktu_pesan, '%d %M %Y') AS tanggal,
                           DATE_FORMAT(p.waktu_pesan, '%H:%i') AS jam
                    FROM pesanan p 
                    JOIN jadwal_menu j ON p.id_jadwal = j.id_jadwal 
                    JOIN master_menu m ON j.id_menu = m.id_menu 
                    WHERE p.id_user = ? ORDER BY p.waktu_pesan DESC";
            $stmt = $conn->prepare($sql);
            $stmt->execute([$id_user]);
            echo json_encode(["status" => "success", "data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
        break;

    // =======================================================================
    // 3. FITUR KANTIN: LIHAT ORDER MASUK
    // =======================================================================
    case 'get_kantin_orders':
        try {
            // Ambil pesanan yang statusnya 'MENUNGGU_KONFIRMASI'
            $sql = "SELECT p.id_pesanan, m.nama_makanan, p.qty, p.lokasi_antar, u.nama as pemesan 
                    FROM pesanan p 
                    JOIN jadwal_menu j ON p.id_jadwal = j.id_jadwal 
                    JOIN master_menu m ON j.id_menu = m.id_menu 
                    JOIN users u ON p.id_user = u.id_user
                    WHERE p.status = 'MENUNGGU_KONFIRMASI'
                    ORDER BY p.waktu_pesan ASC";
            $stmt = $conn->prepare($sql);
            $stmt->execute();
            echo json_encode(["status" => "success", "data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
        break;

    // =======================================================================
    // 4. FITUR DRIVER: LIHAT ORDER SIAP ANTAR
    // =======================================================================
    case 'get_driver_orders':
        try {
            // Ambil pesanan yang statusnya 'DIPROSES' (Sudah dimasak) atau 'DIANTAR'
            $sql = "SELECT p.id_pesanan, m.nama_makanan, m.kantin, p.lokasi_antar, u.nama as pemesan, p.status 
                    FROM pesanan p 
                    JOIN jadwal_menu j ON p.id_jadwal = j.id_jadwal 
                    JOIN master_menu m ON j.id_menu = m.id_menu 
                    JOIN users u ON p.id_user = u.id_user
                    WHERE p.status IN ('DIPROSES', 'DIANTAR')
                    ORDER BY p.waktu_pesan ASC";
            $stmt = $conn->prepare($sql);
            $stmt->execute();
            echo json_encode(["status" => "success", "data" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
        break;

    // =======================================================================
    // 5. UPDATE STATUS (FLOW: TERIMA -> ANTAR -> SELESAI)
    // =======================================================================
    case 'update_status':
        $id_order = $data->id_order;
        $status_baru = $data->status; // DIPROSES, DIANTAR, atau SELESAI
        
        try {
            $sql = "UPDATE pesanan SET status = ? WHERE id_pesanan = ?";
            $stmt = $conn->prepare($sql);
            if($stmt->execute([$status_baru, $id_order])) {
                echo json_encode(["status" => "success"]);
            } else {
                throw new Exception("Gagal update status");
            }
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
        break;

    default:
        echo json_encode(["status" => "error", "message" => "Action tidak dikenal"]);
        break;
}
?>