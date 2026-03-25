<?php
session_start();
include 'koneksi.php';

header('Content-Type: application/json');

// --- Helper: Cek Login ---
function isAuthenticated() {
    return isset($_SESSION['user_id']);
}

// --- Helper: CSRF Token ---
function generateCsrfToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function validateCsrf() {
    $headers = getallheaders();
    $token = isset($headers['X-CSRF-Token']) ? $headers['X-CSRF-Token'] : '';
    if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        echo json_encode(["status" => "error", "message" => "Invalid CSRF token"]);
        exit();
    }
}

// --- Helper: Validasi Input ---
function sanitizeString($conn, $str, $maxLen = 255) {
    $str = trim($str);
    if (mb_strlen($str) > $maxLen) $str = mb_substr($str, 0, $maxLen);
    return $str;
}

function validateDate($date) {
    $d = DateTime::createFromFormat('Y-m-d', $date);
    return $d && $d->format('Y-m-d') === $date;
}

function validateType($type) {
    return in_array($type, ['income', 'expense', 'saving'], true);
}

$method = $_SERVER['REQUEST_METHOD'];
$action = isset($_GET['action']) ? $_GET['action'] : '';

// --- AUTHENTICATION ACTIONS ---

// 1. LOGIN
if ($action == 'login' && $method == 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $username = sanitizeString($conn, $input['username'] ?? '', 50);
    $password = $input['password'] ?? '';

    if (empty($username) || empty($password)) {
        echo json_encode(["status" => "error", "message" => "Username dan password wajib diisi"]);
        exit();
    }

    $stmt = $conn->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    $user = $result->fetch_assoc();
    $stmt->close();

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $token = generateCsrfToken();
        echo json_encode(["status" => "success", "user" => $user['username'], "csrf_token" => $token]);
    } else {
        echo json_encode(["status" => "error", "message" => "Username atau password salah"]);
    }
    exit();
}

// 2. REGISTER
if ($action == 'register' && $method == 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    $username = sanitizeString($conn, $input['username'] ?? '', 50);
    $password = $input['password'] ?? '';

    if (empty($username) || empty($password)) {
        echo json_encode(["status" => "error", "message" => "Username dan password wajib diisi"]);
        exit();
    }
    if (mb_strlen($password) < 6) {
        echo json_encode(["status" => "error", "message" => "Password minimal 6 karakter"]);
        exit();
    }

    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

    // Cek duplicate
    $stmt = $conn->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $stmt->store_result();
    if ($stmt->num_rows > 0) {
        echo json_encode(["status" => "error", "message" => "Username sudah dipakai"]);
        $stmt->close();
        exit();
    }
    $stmt->close();

    $stmt = $conn->prepare("INSERT INTO users (username, password) VALUES (?, ?)");
    $stmt->bind_param("ss", $username, $hashedPassword);
    if ($stmt->execute()) {
        echo json_encode(["status" => "success"]);
    } else {
        echo json_encode(["status" => "error", "message" => "Gagal daftar"]);
    }
    $stmt->close();
    exit();
}

// 3. LOGOUT
if ($action == 'logout') {
    session_destroy();
    echo json_encode(["status" => "success"]);
    exit();
}

// 4. CHECK SESSION
if ($action == 'check_session') {
    if (isAuthenticated()) {
        $token = generateCsrfToken();
        echo json_encode(["status" => "logged_in", "user" => $_SESSION['username'], "csrf_token" => $token]);
    } else {
        echo json_encode(["status" => "guest"]);
    }
    exit();
}

// --- DATA ACTIONS (Hanya jika Login) ---

if (!isAuthenticated()) {
    echo json_encode(["status" => "error", "message" => "Unauthorized"]);
    exit();
}

$userId = (int)$_SESSION['user_id'];

// Export CSV
if ($action == 'export') {
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="Laporan_Keuangan.csv"');
    $output = fopen('php://output', 'w');
    fputcsv($output, array('ID', 'Tipe', 'Kategori', 'Nominal', 'Catatan', 'Tanggal'));

    $stmt = $conn->prepare("SELECT id, type, category, amount, note, date FROM transactions WHERE user_id = ? ORDER BY date DESC");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    while ($row = $result->fetch_assoc()) {
        fputcsv($output, $row);
    }
    $stmt->close();
    fclose($output);
    exit();
}

// GET: Saldo Kumulatif (semua bulan)
if ($method == 'GET' && $action == 'balance') {
    $stmt = $conn->prepare("SELECT type, SUM(amount) as total FROM transactions WHERE user_id = ? GROUP BY type");
    $stmt->bind_param("i", $userId);
    $stmt->execute();
    $result = $stmt->get_result();
    $totals = ['income' => 0, 'expense' => 0, 'saving' => 0];
    while ($row = $result->fetch_assoc()) {
        $totals[$row['type']] = (float)$row['total'];
    }
    $stmt->close();
    $balance = $totals['income'] - $totals['expense'] - $totals['saving'];
    echo json_encode(["balance" => $balance, "totals" => $totals]);
    exit();
}

// GET Data
if ($method == 'GET') {
    if ($action == 'goals') {
        $stmt = $conn->prepare("SELECT * FROM goals WHERE user_id = ? AND status = 'active' ORDER BY created_at DESC");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $row['target_amount'] = (float)$row['target_amount'];
            $row['current_amount'] = (float)$row['current_amount'];
            $row['percentage'] = (int)$row['percentage'];
            $data[] = $row;
        }
        $stmt->close();
        echo json_encode($data);
    }
    else if ($action == 'chart_data') {
        $month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
        $year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

        // Validasi range
        if ($month < 1 || $month > 12) $month = (int)date('m');
        if ($year < 2000 || $year > 2100) $year = (int)date('Y');

        $stmt = $conn->prepare("SELECT category, SUM(amount) as total FROM transactions 
                  WHERE user_id = ? AND type = 'expense' AND MONTH(date) = ? AND YEAR(date) = ? 
                  GROUP BY category");
        $stmt->bind_param("iii", $userId, $month, $year);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $data[] = ['category' => $row['category'], 'total' => (float)$row['total']];
        }
        $stmt->close();
        echo json_encode($data);
    }
    else {
        // Transactions per bulan
        $month = isset($_GET['month']) ? (int)$_GET['month'] : (int)date('m');
        $year = isset($_GET['year']) ? (int)$_GET['year'] : (int)date('Y');

        if ($month < 1 || $month > 12) $month = (int)date('m');
        if ($year < 2000 || $year > 2100) $year = (int)date('Y');

        $stmt = $conn->prepare("SELECT * FROM transactions WHERE user_id = ? AND MONTH(date) = ? AND YEAR(date) = ? ORDER BY date DESC, created_at DESC");
        $stmt->bind_param("iii", $userId, $month, $year);
        $stmt->execute();
        $result = $stmt->get_result();
        $data = [];
        while ($row = $result->fetch_assoc()) {
            $row['amount'] = (float)$row['amount'];
            $data[] = $row;
        }
        $stmt->close();
        echo json_encode($data);
    }
}

// POST Data (CSRF Protected)
elseif ($method == 'POST') {
    validateCsrf();
    $input = json_decode(file_get_contents('php://input'), true);

    if ($action == 'add_goal') {
        $name = sanitizeString($conn, $input['name'] ?? '', 100);
        $target = (float)($input['target_amount'] ?? 0);
        $percent = (int)($input['percentage'] ?? 0);

        // Validasi input
        if (empty($name) || $target <= 0 || $percent < 1 || $percent > 100) {
            echo json_encode(["status" => "error", "message" => "Data tidak valid"]);
            exit();
        }

        // Cek total persentase goal aktif + goal baru ≤ 100%
        $stmt = $conn->prepare("SELECT COALESCE(SUM(percentage), 0) as total_pct FROM goals WHERE user_id = ? AND status = 'active'");
        $stmt->bind_param("i", $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $currentTotal = (int)$row['total_pct'];
        $stmt->close();

        if ($currentTotal + $percent > 100) {
            $sisa = 100 - $currentTotal;
            echo json_encode(["status" => "error", "message" => "Total persentase melebihi 100%. Sisa tersedia: {$sisa}%"]);
            exit();
        }

        $stmt = $conn->prepare("INSERT INTO goals (user_id, name, target_amount, percentage) VALUES (?, ?, ?, ?)");
        $stmt->bind_param("isdi", $userId, $name, $target, $percent);
        $stmt->execute();
        $stmt->close();
        echo json_encode(["status" => "success"]);
    }
    else {
        $id = isset($input['id']) && !empty($input['id']) ? (int)$input['id'] : null;
        $type = $input['type'] ?? '';
        $amount = (float)($input['amount'] ?? 0);
        $category = sanitizeString($conn, $input['category'] ?? '', 50);
        $note = sanitizeString($conn, $input['note'] ?? '', 500);
        $date = $input['date'] ?? '';

        // Validasi input
        if (!validateType($type)) {
            echo json_encode(["status" => "error", "message" => "Tipe transaksi tidak valid"]);
            exit();
        }
        if ($amount <= 0) {
            echo json_encode(["status" => "error", "message" => "Jumlah harus lebih dari 0"]);
            exit();
        }
        if (!validateDate($date)) {
            echo json_encode(["status" => "error", "message" => "Format tanggal tidak valid"]);
            exit();
        }
        if (empty($category)) {
            echo json_encode(["status" => "error", "message" => "Kategori wajib diisi"]);
            exit();
        }

        if ($id) {
            // Update (pastikan punya user yang login)
            $stmt = $conn->prepare("UPDATE transactions SET type=?, amount=?, category=?, note=?, date=? WHERE id=? AND user_id=?");
            $stmt->bind_param("sdsssii", $type, $amount, $category, $note, $date, $id, $userId);
            $stmt->execute();
            $stmt->close();
        } else {
            // Insert & Smart Allocation
            $allocation_note = "";
            if ($type == 'saving') {
                // Ambil goals milik USER INI saja
                $stmt = $conn->prepare("SELECT * FROM goals WHERE user_id = ? AND status = 'active'");
                $stmt->bind_param("i", $userId);
                $stmt->execute();
                $goals = $stmt->get_result();

                while ($goal = $goals->fetch_assoc()) {
                    $percent = (int)$goal['percentage'];
                    $cut = $amount * ($percent / 100);
                    if ($cut > 0) {
                        $newAmount = (float)$goal['current_amount'] + $cut;
                        $goalId = (int)$goal['id'];
                        $status = ($newAmount >= (float)$goal['target_amount']) ? 'completed' : 'active';

                        $updateStmt = $conn->prepare("UPDATE goals SET current_amount = ?, status = ? WHERE id = ? AND user_id = ?");
                        $updateStmt->bind_param("dsii", $newAmount, $status, $goalId, $userId);
                        $updateStmt->execute();
                        $updateStmt->close();

                        $allocation_note .= " [Target " . $goal['name'] . ": " . number_format($cut) . "]";
                    }
                }
                $stmt->close();
            }
            $finalNote = $note . $allocation_note;
            $stmt = $conn->prepare("INSERT INTO transactions (user_id, type, amount, category, note, date) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isdsss", $userId, $type, $amount, $category, $finalNote, $date);
            $stmt->execute();
            $stmt->close();
        }
        echo json_encode(["status" => "success"]);
    }
}

// DELETE Data (CSRF Protected)
elseif ($method == 'DELETE') {
    validateCsrf();
    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

    if ($id <= 0) {
        echo json_encode(["status" => "error", "message" => "ID tidak valid"]);
        exit();
    }

    if ($action == 'delete_goal') {
        $stmt = $conn->prepare("DELETE FROM goals WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $id, $userId);
        $stmt->execute();
        $stmt->close();
    } else {
        // Sebelum hapus, cek apakah transaksi bertipe saving → rollback alokasi goal
        $stmt = $conn->prepare("SELECT type, amount FROM transactions WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $id, $userId);
        $stmt->execute();
        $result = $stmt->get_result();
        $trans = $result->fetch_assoc();
        $stmt->close();

        if ($trans && $trans['type'] === 'saving') {
            $savingAmount = (float)$trans['amount'];

            // Ambil semua goal (termasuk completed, karena mungkin perlu di-revert)
            $stmt = $conn->prepare("SELECT * FROM goals WHERE user_id = ?");
            $stmt->bind_param("i", $userId);
            $stmt->execute();
            $goalsResult = $stmt->get_result();

            while ($goal = $goalsResult->fetch_assoc()) {
                $percent = (int)$goal['percentage'];
                $cut = $savingAmount * ($percent / 100);
                if ($cut > 0) {
                    $newAmount = max(0, (float)$goal['current_amount'] - $cut);
                    $goalId = (int)$goal['id'];
                    // Jika current turun di bawah target, kembalikan status ke active
                    $status = ($newAmount >= (float)$goal['target_amount']) ? 'completed' : 'active';

                    $updateStmt = $conn->prepare("UPDATE goals SET current_amount = ?, status = ? WHERE id = ? AND user_id = ?");
                    $updateStmt->bind_param("dsii", $newAmount, $status, $goalId, $userId);
                    $updateStmt->execute();
                    $updateStmt->close();
                }
            }
            $stmt->close();
        }

        // Hapus transaksi
        $stmt = $conn->prepare("DELETE FROM transactions WHERE id = ? AND user_id = ?");
        $stmt->bind_param("ii", $id, $userId);
        $stmt->execute();
        $stmt->close();
    }
    echo json_encode(["status" => "success"]);
}
?>