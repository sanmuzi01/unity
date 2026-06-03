<?php
// 数据库连接配置
$host = '47.109.177.190';
$dbname = 'userinfo';
$username = 'root';
$password = '9a774cb9dd1eb42f';

try {
    // 获取POST数据
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (!isset($data['username'])) {
        throw new Exception('缺少必要参数');
    }
    
    // 创建PDO连接
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // 准备SQL语句
    $stmt = $pdo->prepare('DELETE FROM info WHERE username = :username');
    
    // 绑定参数
    $stmt->bindParam(':username', $data['username']);
    
    // 执行删除
    $result = $stmt->execute();
    
    // 返回JSON响应
    echo json_encode([
        'success' => $result,
        'message' => $result ? '删除成功' : '删除失败'
    ]);
    
} catch (Exception $e) {
    // 错误处理
    echo json_encode([
        'success' => false,
        'message' => '删除失败: ' . $e->getMessage()
    ]);
}
?>