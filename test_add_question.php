<?php
header('Content-Type: text/html; charset=utf-8');

$host = "47.109.177.190";
$id = "root";
$pwd = "9a774cb9dd1eb42f";
$database = "userinfo";

try {
    $conn = new PDO("mysql:host=$host;dbname=$database;charset=utf8mb4", $id, $pwd);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // 测试添加题目
    $stmt = $conn->prepare("INSERT INTO quiz_questions
        (question_text, option_a, option_b, option_c, option_d, correct_answer, difficulty, category, explanation)
        VALUES (:q, :a, :b, :c, :d, :correct, :diff, :cat, :exp)");
    
    $testData = [
        ':q' => '测试题目2：灭火器的正确使用步骤是？',
        ':a' => '拔销→对准→按压→扫射',
        ':b' => '对准→拔销→按压→扫射',
        ':c' => '按压→拔销→对准→扫射',
        ':d' => '拔销→按压→对准→扫射',
        ':correct' => 'A',
        ':diff' => 2,
        ':cat' => '消防知识',
        ':exp' => '正确的灭火器使用步骤是：拔掉保险销，对准火焰根部，按下压把，左右扫射。'
    ];
    
    $stmt->execute($testData);
    echo "<h2>题目添加成功！</h2>";
    
    // 测试查询题目
    $stmt = $conn->prepare("SELECT * FROM quiz_questions ORDER BY id DESC LIMIT 5");
    $stmt->execute();
    $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "<h3>最新5道题目：</h3>";
    echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
    echo "<tr><th>ID</th><th>题目</th><th>答案</th><th>难度</th><th>分类</th></tr>";
    foreach ($results as $row) {
        echo "<tr>";
        echo "<td>{$row['id']}</td>";
        echo "<td>{$row['question_text']}</td>";
        echo "<td>{$row['correct_answer']}</td>";
        echo "<td>{$row['difficulty']}</td>";
        echo "<td>{$row['category']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
    $conn = null;
} catch(PDOException $e) {
    echo "<h2 style='color: red;'>操作失败：</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>