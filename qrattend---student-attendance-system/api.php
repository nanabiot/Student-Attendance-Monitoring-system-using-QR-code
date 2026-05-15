<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type");
header("Content-Type: application/json");

$host = "localhost";
$db   = "attendtrack";
$user = "root";
$pass = ""; 

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);
} catch (PDOException $e) {
    echo json_encode(["error" => "Database connection failed: " . $e->getMessage()]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$action = $_GET['action'] ?? '';

switch ($action) {
    case 'login':
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND password = ?");
        $stmt->execute([$input['email'], $input['password']]);
        $user = $stmt->fetch();
        echo json_encode($user ? ["success" => true, "user" => $user] : ["success" => false, "message" => "Invalid credentials"]);
        break;

    case 'register':
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$input['email']]);
        if ($stmt->fetch()) {
            echo json_encode(["success" => false, "message" => "Email already registered"]);
        } else {
            $stmt = $pdo->prepare("INSERT INTO users (id, name, email, password, role, studentId) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$input['id'], $input['name'], $input['email'], $input['password'], $input['role'], $input['studentId']]);
            echo json_encode(["success" => true]);
        }
        break;

    case 'save_data':
        $type = $input['type'];
        $data = $input['data'];
        
        if ($type === 'classes') {
            $stmt = $pdo->prepare("INSERT INTO classes (id, name, code, `desc`, teacherId, color, createdAt) VALUES (?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE name=VALUES(name), code=VALUES(code), `desc`=VALUES(`desc`)");
            $stmt->execute([$data['id'], $data['name'], $data['code'], $data['desc'], $data['teacherId'], $data['color'], $data['createdAt']]);
        } elseif ($type === 'enrollments') {
            $stmt = $pdo->prepare("INSERT INTO enrollments (id, classId, studentId) VALUES (?, ?, ?)");
            $stmt->execute([$data['id'], $data['classId'], $data['studentId']]);
        } elseif ($type === 'sessions') {
            $stmt = $pdo->prepare("INSERT INTO sessions (id, classId, teacherId, createdAt, status, token, tokenExpiry, lateAfter) VALUES (?, ?, ?, ?, ?, ?, ?, ?) ON DUPLICATE KEY UPDATE status=VALUES(status), token=VALUES(token), tokenExpiry=VALUES(tokenExpiry)");
            $stmt->execute([$data['id'], $data['classId'], $data['teacherId'], $data['createdAt'], $data['status'], $data['token'], $data['tokenExpiry'], $data['lateAfter']]);
        } elseif ($type === 'attendance') {
            $stmt = $pdo->prepare("INSERT INTO attendance (id, sessionId, studentId, classId, scannedAt, status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$data['id'], $data['sessionId'], $data['studentId'], $data['classId'], $data['scannedAt'], $data['status']]);
        }
        echo json_encode(["success" => true]);
        break;

    case 'get_all':
        $response = [
            "users" => $pdo->query("SELECT * FROM users")->fetchAll(),
            "classes" => $pdo->query("SELECT * FROM classes")->fetchAll(),
            "enrollments" => $pdo->query("SELECT * FROM enrollments")->fetchAll(),
            "sessions" => $pdo->query("SELECT * FROM sessions")->fetchAll(),
            "attendance" => $pdo->query("SELECT * FROM attendance")->fetchAll()
        ];
        echo json_encode($response);
        break;

    case 'remove_enrollment':
        $stmt = $pdo->prepare("DELETE FROM enrollments WHERE id = ?");
        $stmt->execute([$input['id']]);
        echo json_encode(["success" => true]);
        break;

    default:
        echo json_encode(["error" => "Invalid Action"]);
}
?>