<?php
// 数据库连接配置
$host = '47.109.177.190';
$dbname = 'userinfo';
$username = 'root';
$password = '9a774cb9dd1eb42f';

try {
    // 获取POST数据
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['username']) || !isset($data['password'])) {
        throw new Exception('缺少必要参数');
    }
    
    // 创建PDO连接
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // 准备SQL语句
    $stmt = $pdo->prepare('UPDATE info SET password = :password, score = :score, distance = :distance, quiz_count = :quiz_count, correct_count = :correct_count, correct_rate = :correct_rate WHERE username = :username');
    
    // 绑定参数
    $stmt->bindParam(':username', $data['username']);
    $stmt->bindParam(':password', $data['password']);
    $stmt->bindParam(':score', $data['score'], PDO::PARAM_INT);
    $stmt->bindParam(':distance', $data['distance'], PDO::PARAM_STR);
    $stmt->bindParam(':quiz_count', $data['quiz_count'], PDO::PARAM_INT);
    $stmt->bindParam(':correct_count', $data['correct_count'], PDO::PARAM_INT);
    $stmt->bindParam(':correct_rate', $data['correct_rate'], PDO::PARAM_STR);
    
    // 执行更新
    $result = $stmt->execute();
    
    // 返回JSON响应
    echo json_encode([
        'success' => $result,
        'message' => $result ? '修改成功' : '修改失败'
    ]);
    
} catch (Exception $e) {
    // 错误处理
    echo json_encode([
        'success' => false,
        'message' => '修改失败: ' . $e->getMessage()
    ]);
}
?>