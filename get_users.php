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
    
    // 查询所有用户数据
    $stmt = $pdo->query('SELECT username, password, score, distance, quiz_count, correct_count, correct_rate FROM info');
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // 处理数据，确保所有字段都有值
    foreach ($users as &$user) {
        $user['quiz_count'] = $user['quiz_count'] ?? 0;
        $user['correct_count'] = $user['correct_count'] ?? 0;
        $user['correct_rate'] = $user['correct_rate'] ?? 0;
    }
    
    // 返回JSON响应
    echo json_encode([
        'success' => true,
        'users' => $users
    ]);
    
} catch (PDOException $e) {
    // 错误处理
    echo json_encode([
        'success' => false,
        'message' => '数据库连接失败: ' . $e->getMessage()
    ]);
}
?>