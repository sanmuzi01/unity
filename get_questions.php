<?php
header('Content-Type: application/json; charset=utf-8');

$host = "47.109.177.190";
$id = "root";
$pwd = "9a774cb9dd1eb42f";
$database = "userinfo";

try {
    $conn = new PDO("mysql:host=$host;dbname=$database;charset=utf8mb4", $id, $pwd);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // 检查quiz_questions表是否存在
    $stmt = $conn->query("SHOW TABLES LIKE 'quiz_questions'");
    if ($stmt->rowCount() == 0) {
        echo json_encode(['success' => false, 'message' => 'quiz_questions表不存在']);
        $conn = null;
        exit;
    }
    
    // 查询题目
    $sql = "SELECT * FROM quiz_questions ORDER BY id DESC";
    $stmt = $conn->prepare($sql);
    $stmt->execute();
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 统计数据
    $stats = [
        'total' => count($questions),
        'easy' => $conn->query("SELECT COUNT(*) FROM quiz_questions WHERE difficulty = 1")->fetchColumn(),
        'medium' => $conn->query("SELECT COUNT(*) FROM quiz_questions WHERE difficulty = 2")->fetchColumn(),
        'hard' => $conn->query("SELECT COUNT(*) FROM quiz_questions WHERE difficulty = 3")->fetchColumn()
    ];
    
    echo json_encode([
        'success' => true,
        'questions' => $questions,
        'stats' => $stats
    ]);
    
    $conn = null;
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>