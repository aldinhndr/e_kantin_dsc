<?php
// FILE: src/controllers/TopUpController.php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET");

include_once '../config/database.php';

$input = file_get_contents("php://input");
$data = json_decode($input, true);
$action = $_GET['action'] ?? ($data['action'] ?? ($_POST['action'] ?? '')); // Handle POST form-data

switch ($action) {

    // 1. USER: REQUEST TOP UP (REVISI ROBUST)
    case 'request_topup':
        // Coba ambil dari POST (Form Data), kalau kosong ambil dari JSON
        $id_user = $_POST['id_user'] ?? ($data['id_user'] ?? null);
        $nominal = $_POST['nominal'] ?? ($data['nominal'] ?? 0);
        $metode  = $_POST['metode'] ?? ($data['metode'] ?? 'Transfer');
        
        // Validasi
        if ($id_user && $nominal >= 10000) {
            try {
                // A. Handle Upload Bukti (Hanya jika via POST)
                $buktiPath = null;
                if (isset($_FILES['bukti']) && $_FILES['bukti']['error'] == 0) {
                    $targetDir = "../../public/assets/uploads/bukti/";
                    if (!file_exists($targetDir)) mkdir($targetDir, 0777, true);

                    $ext = pathinfo($_FILES['bukti']['name'], PATHINFO_EXTENSION);
                    $fileName = "bukti_" . $id_user . "_" . time() . "." . $ext;
                    $targetFile = $targetDir . $fileName;
                    
                    if (move_uploaded_file($_FILES['bukti']['tmp_name'], $targetFile)) {
                        $buktiPath = "assets/uploads/bukti/" . $fileName;
                    }
                }

                // B. Simpan ke Database
                $sql = "INSERT INTO topup_history (id_user, nominal, metode, bukti_foto, status, created_at) 
                        VALUES (?, ?, ?, ?, 'PENDING', NOW())";
                $stmt = $conn->prepare($sql);
                
                if ($stmt->execute([$id_user, $nominal, $metode, $buktiPath])) {
                    echo json_encode(["status" => "success", "message" => "Request terkirim"]);
                } else {
                    echo json_encode(["status" => "error", "message" => "Gagal simpan database"]);
                }
            } catch (Exception $e) {
                echo json_encode(["status" => "error", "message" => "Error: " . $e->getMessage()]);
            }
        } else {
            // Debugging: Beri tahu apa yang kurang
            $debugMsg = "Data tidak valid. ";
            if (!$id_user) $debugMsg .= "[ID User Kosong] ";
            if ($nominal < 10000) $debugMsg .= "[Nominal Kurang/Kosong]";
            
            echo json_encode(["status" => "error", "message" => $debugMsg]);
        }
        break;

    // 2. ADMIN: LIST PENDING (Dari topup_history)
    case 'list_pending':
        try {
            // Perhatikan JOIN dan Nama Tabel
            $sql = "SELECT t.id_topup, t.nominal, t.metode, t.bukti_foto, t.created_at, u.nama as user_name, u.email 
                    FROM topup_history t 
                    JOIN users u ON t.id_user = u.id_user 
                    WHERE t.status = 'PENDING' 
                    ORDER BY t.created_at DESC";
            $stmt = $conn->query($sql);
            $result = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(["status" => "success", "data" => $result]);
        } catch (Exception $e) {
            echo json_encode(["status" => "error", "message" => $e->getMessage()]);
        }
        break;

    // 3. ADMIN: APPROVE (Update topup_history & users)
    case 'approve':
        $id_topup = $data['id_topup'] ?? null;
        
        if ($id_topup) {
            try {
                $conn->beginTransaction();

                // Cek data di topup_history
                $stmt = $conn->prepare("SELECT id_user, nominal FROM topup_history WHERE id_topup = ? AND status = 'PENDING'");
                $stmt->execute([$id_topup]);
                $topup = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($topup) {
                    // 1. Update Status jadi SUCCESS
                    $updateHistory = $conn->prepare("UPDATE topup_history SET status = 'SUCCESS' WHERE id_topup = ?");
                    $updateHistory->execute([$id_topup]);

                    // 2. Tambah Saldo User
                    $updateUser = $conn->prepare("UPDATE users SET saldo = saldo + ? WHERE id_user = ?");
                    $updateUser->execute([$topup['nominal'], $topup['id_user']]);

                    $conn->commit();
                    echo json_encode(["status" => "success", "message" => "Top Up Disetujui"]);
                } else {
                    $conn->rollBack();
                    echo json_encode(["status" => "error", "message" => "Data tidak ditemukan / sudah diproses"]);
                }
            } catch (Exception $e) {
                $conn->rollBack();
                echo json_encode(["status" => "error", "message" => $e->getMessage()]);
            }
        }
        break;

    // 4. USER: GET HISTORY (Dari topup_history)
    case 'get_user_history':
        $id_user = $_GET['id_user'] ?? null;
        if($id_user) {
            $stmt = $conn->prepare("SELECT * FROM topup_history WHERE id_user = ? ORDER BY created_at DESC");
            $stmt->execute([$id_user]);
            $data = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(["status" => "success", "data" => $data]);
        }
        break;

    default:
        echo json_encode(["status" => "error", "message" => "Action invalid"]);
}
?>