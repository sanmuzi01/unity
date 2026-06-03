<?php
header('Content-Type: text/html; charset=utf-8');

$host = "47.109.177.190";
$id = "root";
$pwd = "9a774cb9dd1eb42f";
$database = "userinfo";

try {
    $conn = new PDO("mysql:host=$host;dbname=$database;charset=utf8mb4", $id, $pwd);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    echo "<h2>数据库连接成功！</h2>";
    
    // 测试创建表
    $sql = "CREATE TABLE IF NOT EXISTS quiz_questions (
        id INT AUTO_INCREMENT PRIMARY KEY,
        question_text VARCHAR(500) NOT NULL,
        option_a VARCHAR(200) NOT NULL,
        option_b VARCHAR(200) NOT NULL,
        option_c VARCHAR(200) NOT NULL,
        option_d VARCHAR(200) NOT NULL,
        correct_answer CHAR(1) NOT NULL,
        difficulty INT DEFAULT 2,
        category VARCHAR(50) DEFAULT 'general',
        explanation VARCHAR(500),
        times_shown INT DEFAULT 0,
        times_correct INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $conn->exec($sql);
    echo "<p>题库表创建成功！</p>";
    
    // 测试插入一条测试数据
    $stmt = $conn->prepare("INSERT INTO quiz_questions
        (question_text, option_a, option_b, option_c, option_d, correct_answer, difficulty, category, explanation)
        VALUES (:q, :a, :b, :c, :d, :correct, :diff, :cat, :exp)");
    
    $testData = [
        ':q' => '测试题目：火灾时应该拨打什么电话？',
        ':a' => '110',
        ':b' => '119',
        ':c' => '120',
        ':d' => '122',
        ':correct' => 'B',
        ':diff' => 1,
        ':cat' => '测试',
        ':exp' => '119是火警电话'
    ];
    
    $stmt->execute($testData);
    echo "<p>测试数据插入成功！</p>";
    
    // 测试查询数据
    $stmt = $conn->prepare("SELECT * FROM quiz_questions ORDER BY id DESC LIMIT 1");
    $stmt->execute();
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($result) {
        echo "<h3>查询结果：</h3>";
        echo "<pre>" . print_r($result, true) . "</pre>";
    } else {
        echo "<p>查询失败，没有数据</p>";
    }
    
    $conn = null;
} catch(PDOException $e) {
    echo "<h2 style='color: red;'>数据库连接失败：</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>