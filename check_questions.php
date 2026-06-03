<?php
header('Content-Type: text/html; charset=utf-8');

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
        echo "<h2 style='color: red;'>quiz_questions表不存在！</h2>";
        $conn = null;
        exit;
    }
    
    // 检查题目数量
    $stmt = $conn->query("SELECT COUNT(*) FROM quiz_questions");
    $count = $stmt->fetchColumn();
    
    echo "<h2>数据库中共有 $count 道题目</h2>";
    
    // 显示前10道题目
    $stmt = $conn->query("SELECT * FROM quiz_questions ORDER BY id ASC LIMIT 10");
    $questions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    if (count($questions) > 0) {
        echo "<h3>前10道题目：</h3>";
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>题目</th><th>答案</th><th>难度</th><th>分类</th></tr>";
        foreach ($questions as $row) {
            echo "<tr>";
            echo "<td>{$row['id']}</td>";
            echo "<td>{$row['question_text']}</td>";
            echo "<td>{$row['correct_answer']}</td>";
            echo "<td>{$row['difficulty']}</td>";
            echo "<td>{$row['category']}</td>";
            echo "</tr>";
        }
        echo "</table>";
    } else {
        echo "<p>数据库中没有题目！</p>";
    }
    
    $conn = null;
} catch(PDOException $e) {
    echo "<h2 style='color: red;'>操作失败：</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>