<?php
// 数据库连接配置
$host = '47.109.177.190';
$dbname = 'userinfo';
$username = 'root';
$password = '9a774cb9dd1eb42f';

try {
    // 创建PDO连接
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // 检查info表是否存在
    $stmt = $pdo->query("SHOW TABLES LIKE 'info'");
    if ($stmt->rowCount() == 0) {
        throw new Exception('info表不存在');
    }
    
    // 检查是否需要添加字段
    $stmt = $pdo->query("DESCRIBE info");
    $columns = array();
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $columns[] = $row['Field'];
    }
    
    $fieldsToAdd = array();
    if (!in_array('quiz_count', $columns)) {
        $fieldsToAdd[] = 'quiz_count INT DEFAULT 0';
    }
    if (!in_array('correct_count', $columns)) {
        $fieldsToAdd[] = 'correct_count INT DEFAULT 0';
    }
    if (!in_array('correct_rate', $columns)) {
        $fieldsToAdd[] = 'correct_rate FLOAT DEFAULT 0';
    }
    
    // 添加字段
    if (!empty($fieldsToAdd)) {
        $alterQuery = "ALTER TABLE info ADD " . implode(', ADD ', $fieldsToAdd);
        $pdo->exec($alterQuery);
        echo "数据库更新成功！添加了以下字段：" . implode(', ', $fieldsToAdd) . "\n";
    } else {
        echo "数据库已经是最新状态，无需更新\n";
    }
    
    // 显示当前表结构
    echo "\n=== 更新后的info表结构 ===\n";
    $stmt = $pdo->query("DESCRIBE info");
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "{$row['Field']} ({$row['Type']}) - {$row['Default']}\n";
    }
    
} catch (Exception $e) {
    echo "错误: " . $e->getMessage() . "\n";
}
?>