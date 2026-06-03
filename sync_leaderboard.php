<?php
header('Content-Type: text/html; charset=utf-8');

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
        die("数据库连接失败: " . $e->getMessage());
    }
}

$conn = getConnection();

echo "<h2>数据同步工具</h2>";
echo "<p>正在从 info 表同步数据到 leaderboard 表...</p>";

// 先检查 leaderboard 表是否存在，不存在则创建
try {
    $sql = "CREATE TABLE IF NOT EXISTS leaderboard (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL,
        score INT DEFAULT 0,
        correct_count INT DEFAULT 0,
        total_questions INT DEFAULT 40,
        correct_rate DECIMAL(5,2) DEFAULT 0.00,
        difficulty INT DEFAULT 2,
        completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_username (username),
        INDEX idx_score (score),
        INDEX idx_correct_rate (correct_rate)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $conn->exec($sql);
    echo "<p>✓ leaderboard 表已准备好</p>";
} catch(PDOException $e) {
    echo "<p>错误: " . $e->getMessage() . "</p>";
}

// 获取 info 表中所有有答题记录的用户
$sql = "SELECT username, quiz_count, correct_count, correct_rate, max_score FROM info WHERE quiz_count > 0";
$stmt = $conn->query($sql);
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

$syncCount = 0;

foreach ($users as $user) {
    $username = $user['username'];
    $quizCount = $user['quiz_count'];
    $correctCount = $user['correct_count'];
    $correctRate = $user['correct_rate'];
    $maxScore = $user['max_score'];

    // 检查该用户的最高分答题是否已存在于 leaderboard
    $checkSql = "SELECT id FROM leaderboard WHERE username = :username ORDER BY score DESC LIMIT 1";
    $checkStmt = $conn->prepare($checkSql);
    $checkStmt->execute([':username' => $username]);
    $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);

    if (!$existing) {
        // 插入最高分记录
        $insertSql = "INSERT INTO leaderboard (username, score, correct_count, total_questions, correct_rate, difficulty, completed_at)
                      VALUES (:username, :score, :correct_count, 40, :correct_rate, 2, NOW())";
        $insertStmt = $conn->prepare($insertSql);
        $insertStmt->execute([
            ':username' => $username,
            ':score' => $maxScore > 0 ? $maxScore : round($correctRate),
            ':correct_count' => round($correctCount / $quizCount),
            ':correct_rate' => $correctRate
        ]);
        $syncCount++;
        echo "<p>✓ 已同步用户: $username (最高分: {$maxScore}, 正确率: {$correctRate}%)</p>";
    }
}

if ($syncCount > 0) {
    echo "<h3>✓ 同步完成！共同步 $syncCount 条记录</h3>";
} else {
    echo "<h3>没有需要同步的新数据（或数据已存在）</h3>";
}

// 显示当前排行榜数据
echo "<h3>当前排行榜数据：</h3>";
$leaderboardSql = "SELECT username, MAX(score) as best_score, AVG(correct_rate) as avg_rate, COUNT(*) as attempt_count
                    FROM leaderboard GROUP BY username ORDER BY avg_rate DESC LIMIT 10";
$leaderboardStmt = $conn->query($leaderboardSql);
$leaderboard = $leaderboardStmt->fetchAll(PDO::FETCH_ASSOC);

if (count($leaderboard) > 0) {
    echo "<table border='1' cellpadding='5' cellspacing='0'>";
    echo "<tr><th>排名</th><th>用户名</th><th>平均正确率</th><th>最高分</th><th>答题次数</th></tr>";
    $rank = 1;
    foreach ($leaderboard as $row) {
        echo "<tr>";
        echo "<td>" . $rank++ . "</td>";
        echo "<td>" . htmlspecialchars($row['username']) . "</td>";
        echo "<td>" . round($row['avg_rate'], 1) . "%</td>";
        echo "<td>" . $row['best_score'] . "</td>";
        echo "<td>" . $row['attempt_count'] . "</td>";
        echo "</tr>";
    }
    echo "</table>";
} else {
    echo "<p>暂无排行榜数据</p>";
}

echo "<p><a href='leaderboard.php'>返回排行榜</a></p>";

$conn = null;
?>