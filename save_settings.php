<?php
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$host = "47.109.177.190";
$id = "root";
$pwd = "9a774cb9dd1eb42f";
$database = "userinfo";

function getConnection() {
    global $host, $id, $pwd, $database;
    try {
        $conn = new PDO("mysql:host=$host;dbname=$database;charset=utf8mb4", $id, $pwd);
        $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        return $conn;
    } catch(PDOException $e) {
        return null;
    }
}

function initSettingsTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS game_settings (
        id INT AUTO_INCREMENT PRIMARY KEY,
        settings_key VARCHAR(100) UNIQUE NOT NULL,
        settings_value LONGTEXT,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $conn->exec($sql);
}

$input = file_get_contents('php://input');
$settings = json_decode($input, true);

if ($settings === null) {
    echo json_encode([
        'success' => false,
        'message' => '无效的JSON数据'
    ]);
    exit;
}

$conn = getConnection();
if (!$conn) {
    echo json_encode([
        'success' => false,
        'message' => '数据库连接失败'
    ]);
    exit;
}

initSettingsTable($conn);

try {
    $stmt = $conn->prepare("
        INSERT INTO game_settings (settings_key, settings_value, updated_at)
        VALUES (:key, :value, NOW())
        ON DUPLICATE KEY UPDATE settings_value = :value2, updated_at = NOW()
    ");

    $settingsJson = json_encode($settings, JSON_UNESCAPED_UNICODE);

    $stmt->bindParam(':key', $key);
    $stmt->bindParam(':value', $settingsJson);
    $stmt->bindParam(':value2', $settingsJson);

    $key = 'game_settings';
    $stmt->execute();

    echo json_encode([
        'success' => true,
        'message' => '设置保存成功',
        'data' => $settings
    ]);

} catch(PDOException $e) {
    echo json_encode([
        'success' => false,
        'message' => '保存失败: ' . $e->getMessage()
    ]);
}

$conn = null;
?>