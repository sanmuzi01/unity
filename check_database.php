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
    
    // 检查info表结构
    echo "=== info表结构 ===\n";
    $stmt = $pdo->query('DESCRIBE info');
    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "{$row['Field']} ({$row['Type']}) - {$row['Null']}\n";
    }
    
    // 检查是否存在答题相关的表
    echo "\n=== 检查答题相关表 ===\n";
    $stmt = $pdo->query("SHOW TABLES LIKE '%quiz%' OR SHOW TABLES LIKE '%answer%'");
    $tables = $stmt->fetchAll(PDO::FETCH_NUM);
    
    if (empty($tables)) {
        echo "没有找到答题相关的表\n";
    } else {
        foreach ($tables as $table) {
            echo "表: {$table[0]}\n";
            $stmt = $pdo->query("DESCRIBE {$table[0]}");
            while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                echo "  {$row['Field']} ({$row['Type']})\n";
            }
        }
    }
    
} catch (Exception $e) {
    echo "错误: " . $e->getMessage() . "\n";
}
?>