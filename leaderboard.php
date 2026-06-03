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
        return null;
    }
}

function initLeaderboardTable($conn) {
    $sql = "CREATE TABLE IF NOT EXISTS leaderboard (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL,
        score INT DEFAULT 0,
        correct_count INT DEFAULT 0,
        total_questions INT DEFAULT 0,
        correct_rate DECIMAL(5,2) DEFAULT 0.00,
        difficulty INT DEFAULT 2,
        completed_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_username (username),
        INDEX idx_score (score),
        INDEX idx_correct_rate (correct_rate)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $conn->exec($sql);
}

$conn = getConnection();
if (!$conn) {
    die("数据库连接失败");
}

initLeaderboardTable($conn);

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'delete') {
            $stmt = $conn->prepare("DELETE FROM leaderboard WHERE id = :id");
            $stmt->execute([':id' => intval($_POST['id'])]);
            $message = '记录删除成功';
            $messageType = 'success';
        }
        elseif ($_POST['action'] === 'delete_user') {
            $stmt = $conn->prepare("DELETE FROM leaderboard WHERE username = :username");
            $stmt->execute([':username' => $_POST['username']]);
            $message = "已删除用户 {$_POST['username']} 的所有记录";
            $messageType = 'success';
        }
        elseif ($_POST['action'] === 'clear_all') {
            $conn->exec("TRUNCATE TABLE leaderboard");
            $message = '排行榜已清空';
            $messageType = 'success';
        }
    }
}

$filterUser = isset($_GET['user']) ? $_GET['user'] : '';
$filterDifficulty = isset($_GET['difficulty']) ? intval($_GET['difficulty']) : 0;
$sortBy = isset($_GET['sort']) ? $_GET['sort'] : 'score';
$sortOrder = isset($_GET['order']) ? $_GET['order'] : 'desc';

$sql = "SELECT * FROM leaderboard WHERE 1=1";
$params = [];

if (!empty($filterUser)) {
    $sql .= " AND username LIKE :user";
    $params[':user'] = "%$filterUser%";
}

if ($filterDifficulty > 0) {
    $sql .= " AND difficulty = :diff";
    $params[':diff'] = $filterDifficulty;
}

$allowedSorts = ['score', 'correct_count', 'correct_rate', 'completed_at', 'total_questions'];
if (!in_array($sortBy, $allowedSorts)) {
    $sortBy = 'score';
}
$sortOrder = $sortOrder === 'asc' ? 'ASC' : 'DESC';
$sql .= " ORDER BY $sortBy $sortOrder";

$stmt = $conn->prepare($sql);
$stmt->execute($params);
$records = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stats = [
    'totalRecords' => $conn->query("SELECT COUNT(*) FROM leaderboard")->fetchColumn(),
    'totalUsers' => $conn->query("SELECT COUNT(DISTINCT username) FROM leaderboard")->fetchColumn(),
    'avgScore' => $conn->query("SELECT AVG(score) FROM leaderboard")->fetchColumn() ?: 0,
    'avgCorrectRate' => $conn->query("SELECT AVG(correct_rate) FROM leaderboard")->fetchColumn() ?: 0,
    'bestScore' => $conn->query("SELECT MAX(score) FROM leaderboard")->fetchColumn() ?: 0,
    'bestCorrectRate' => $conn->query("SELECT MAX(correct_rate) FROM leaderboard")->fetchColumn() ?: 0
];

$topUsers = $conn->query("
    SELECT username, MAX(score) as best_score, AVG(correct_rate) as avg_rate, COUNT(*) as attempt_count
    FROM leaderboard
    GROUP BY username
    ORDER BY avg_rate DESC, best_score DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

$recentRecords = $conn->query("
    SELECT * FROM leaderboard
    ORDER BY completed_at DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

$difficultyStats = $conn->query("
    SELECT difficulty, COUNT(*) as count, AVG(correct_rate) as avg_rate
    FROM leaderboard
    GROUP BY difficulty
")->fetchAll(PDO::FETCH_ASSOC);

$conn = null;
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>用户学习统计</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f5f7fa; padding: 20px; color: #333; }
        .container { max-width: 1400px; margin: 0 auto; background: white; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); padding: 30px; }
        h1 { color: #2c3e50; text-align: center; margin-bottom: 30px; }
        .nav { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .nav a { padding: 10px 20px; background: #3498db; color: white; text-decoration: none; border-radius: 4px; }
        .nav a:hover { background: #2980b9; }
        .nav a.active { background: #2c3e50; }
        .message { padding: 15px; border-radius: 4px; margin-bottom: 20px; text-align: center; }
        .message.success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .message.error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px; text-align: center; }
        .stat-card h3 { font-size: 32px; margin-bottom: 5px; }
        .stat-card p { opacity: 0.9; font-size: 14px; }
        .stat-card.green { background: linear-gradient(135deg, #11998e 0%, #38ef7d 100%); }
        .stat-card.blue { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        .stat-card.orange { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .stat-card.yellow { background: linear-gradient(135deg, #f12711 0%, #f5af19 100%); }
        .content-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; }
        @media (max-width: 1000px) { .content-grid { grid-template: auto; } }
        .section { background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .section h3 { color: #2c3e50; margin-bottom: 15px; border-bottom: 2px solid #3498db; padding-bottom: 8px; }
        .filters { display: flex; gap: 15px; margin-bottom: 20px; flex-wrap: wrap; align-items: center; }
        .filters select, .filters input { padding: 8px 12px; border: 1px solid #ddd; border-radius: 4px; }
        .filters button { padding: 8px 16px; background: #3498db; color: white; border: none; border-radius: 4px; cursor: pointer; }
        .filters button:hover { background: #2980b9; }
        .filters .btn-reset { background: #95a5a6; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e0e0e0; }
        th { background: #3498db; color: white; font-weight: 600; cursor: pointer; white-space: nowrap; }
        th:hover { background: #2980b9; }
        tr:hover { background: #f8f9fa; }
        .rate-high { color: #27ae60; font-weight: bold; }
        .rate-medium { color: #f39c12; font-weight: bold; }
        .rate-low { color: #e74c3c; font-weight: bold; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 12px; }
        .badge-easy { background: #d4edda; color: #155724; }
        .badge-medium { background: #fff3cd; color: #856404; }
        .badge-hard { background: #f8d7da; color: #721c24; }
        .btn { padding: 6px 12px; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; }
        .btn-delete { background: #e74c3c; color: white; }
        .btn:hover { opacity: 0.8; }
        .leaderboard-item { display: flex; justify-content: space-between; align-items: center; padding: 12px; border-bottom: 1px solid #e0e0e0; }
        .leaderboard-item:last-child { border-bottom: none; }
        .rank-badge { width: 30px; height: 30px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; color: white; margin-right: 10px; }
        .rank-1 { background: linear-gradient(135deg, #ffd700, #ffaa00); }
        .rank-2 { background: linear-gradient(135deg, #c0c0c0, #a0a0a0); }
        .rank-3 { background: linear-gradient(135deg, #cd7f32, #b8720d); }
        .rank-default { background: #95a5a6; }
        .leaderboard-user { flex: 1; display: flex; align-items: center; }
        .leaderboard-stats { text-align: right; font-size: 13px; color: #666; }
        .difficulty-chart { display: flex; gap: 20px; margin-top: 15px; flex-wrap: wrap; }
        .difficulty-bar { flex: 1; min-width: 150px; }
        .bar-label { display: flex; justify-content: space-between; margin-bottom: 5px; font-size: 13px; }
        .bar-bg { height: 20px; background: #e0e0e0; border-radius: 10px; overflow: hidden; }
        .bar-fill { height: 100%; border-radius: 10px; transition: width 0.3s; }
        .recent-item { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #e0e0e0; font-size: 13px; }
        .recent-item:last-child { border-bottom: none; }
        .danger-zone { margin-top: 30px; padding: 20px; background: #fff3cd; border-radius: 8px; border: 1px solid #ffc107; }
        .danger-zone h4 { color: #856404; margin-bottom: 10px; }
        .chart-container { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-top: 15px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>用户学习统计</h1>

        <div class="nav">
            <a href="user_list.html">用户管理</a>
            <a href="question_manager.php">题库管理</a>
            <a href="achievement_manager.php">成就管理</a>
            <a href="leaderboard.php">排行榜</a>
            <a href="settings_manager.html">系统设置</a>
        </div>

        <?php if ($message): ?>
        <div class="message <?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <div class="stats-grid">
            <div class="stat-card">
                <h3><?= $stats['totalRecords'] ?></h3>
                <p>总答题记录</p>
            </div>
            <div class="stat-card green">
                <h3><?= $stats['totalUsers'] ?></h3>
                <p>参与用户数</p>
            </div>
            <div class="stat-card blue">
                <h3><?= round($stats['avgScore'], 1) ?></h3>
                <p>平均分数</p>
            </div>
            <div class="stat-card orange">
                <h3><?= round($stats['avgCorrectRate'], 1) ?>%</h3>
                <p>平均正确率</p>
            </div>
            <div class="stat-card yellow">
                <h3><?= $stats['bestScore'] ?></h3>
                <p>最高分数</p>
            </div>
        </div>

        <div class="content-grid">
            <div class="main-content">
                <div class="section">
                    <h3>答题记录</h3>

                    <div class="filters">
                        <form method="get" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                            <input type="text" name="user" placeholder="搜索用户名" value="<?= htmlspecialchars($filterUser) ?>">
                            <select name="difficulty">
                                <option value="0">全部难度</option>
                                <option value="1" <?= $filterDifficulty == 1 ? 'selected' : '' ?>>简单</option>
                                <option value="2" <?= $filterDifficulty == 2 ? 'selected' : '' ?>>中等</option>
                                <option value="3" <?= $filterDifficulty == 3 ? 'selected' : '' ?>>困难</option>
                            </select>
                            <select name="sort">
                                <option value="score" <?= $sortBy == 'score' ? 'selected' : '' ?>>按分数</option>
                                <option value="correct_rate" <?= $sortBy == 'correct_rate' ? 'selected' : '' ?>>按正确率</option>
                                <option value="correct_count" <?= $sortBy == 'correct_count' ? 'selected' : '' ?>>按答对数</option>
                                <option value="completed_at" <?= $sortBy == 'completed_at' ? 'selected' : '' ?>>按时间</option>
                            </select>
                            <select name="order">
                                <option value="desc" <?= $sortOrder == 'DESC' ? 'selected' : '' ?>>降序</option>
                                <option value="asc" <?= $sortOrder == 'ASC' ? 'selected' : '' ?>>升序</option>
                            </select>
                            <button type="submit">筛选</button>
                            <a href="leaderboard.php" class="btn btn-reset" style="padding: 8px 16px; background: #95a5a6; color: white; text-decoration: none; border-radius: 4px;">重置</a>
                        </form>
                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>用户名</th>
                                <th>分数</th>
                                <th>答对/总题</th>
                                <th>正确率</th>
                                <th>难度</th>
                                <th>时间</th>
                                <th>操作</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($records as $r): ?>
                            <?php
                                $rate = floatval($r['correct_rate']);
                                $rateClass = $rate >= 80 ? 'rate-high' : ($rate >= 60 ? 'rate-medium' : 'rate-low');
                                $diffClass = $r['difficulty'] == 1 ? 'badge-easy' : ($r['difficulty'] == 2 ? 'badge-medium' : 'badge-hard');
                                $diffText = $r['difficulty'] == 1 ? '简单' : ($r['difficulty'] == 2 ? '中等' : '困难');
                            ?>
                            <tr>
                                <td><?= $r['id'] ?></td>
                                <td><?= htmlspecialchars($r['username']) ?></td>
                                <td><strong><?= $r['score'] ?></strong></td>
                                <td><?= $r['correct_count'] ?>/<?= $r['total_questions'] ?></td>
                                <td class="<?= $rateClass ?>"><?= number_format($rate, 1) ?>%</td>
                                <td><span class="badge <?= $diffClass ?>"><?= $diffText ?></span></td>
                                <td><?= date('m-d H:i', strtotime($r['completed_at'])) ?></td>
                                <td><button class="btn btn-delete" onclick="deleteRecord(<?= $r['id'] ?>)">删除</button></td>
                            </tr>
                            <?php endforeach; ?>
                            <?php if (empty($records)): ?>
                            <tr><td colspan="8" style="text-align: center; padding: 40px; color: #999;">暂无答题记录</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="danger-zone">
                    <h4>⚠️ 危险操作区</h4>
                    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
                        <form method="post" onsubmit="return confirm('确定要清空所有排行榜记录吗？此操作不可撤销！')">
                            <input type="hidden" name="action" value="clear_all">
                            <button type="submit" class="btn btn-delete">清空所有记录</button>
                        </form>
                    </div>
                </div>
            </div>

            <div class="sidebar">
                <div class="section">
                    <h3>🏆 Top 10 用户（正确率排名）</h3>
                    <?php if (empty($topUsers)): ?>
                    <p style="text-align: center; color: #999; padding: 20px;">暂无数据</p>
                    <?php else: ?>
                        <?php foreach ($topUsers as $i => $user): ?>
                        <?php
                            $rankClass = $i == 0 ? 'rank-1' : ($i == 1 ? 'rank-2' : ($i == 2 ? 'rank-3' : 'rank-default'));
                        ?>
                        <div class="leaderboard-item">
                            <div style="display: flex; align-items: center;">
                                <span class="rank-badge <?= $rankClass ?>"><?= $i + 1 ?></span>
                                <span><?= htmlspecialchars($user['username']) ?></span>
                            </div>
                            <div class="leaderboard-stats">
                                <div><strong style="color: <?= $user['avg_rate'] >= 80 ? '#27ae60' : ($user['avg_rate'] >= 60 ? '#f39c12' : '#e74c3c') ?>"><?= round($user['avg_rate'], 1) ?></strong>%</div>
                                <div style="color: #999; font-size: 12px;">最高 <?= $user['best_score'] ?>分</div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>

                <div class="section">
                    <h3>📊 难度分布</h3>
                    <div class="chart-container">
                        <?php
                        $totalCount = array_sum(array_column($difficultyStats, 'count')) ?: 1;
                        foreach ($difficultyStats as $ds):
                            $percent = round(($ds['count'] / $totalCount) * 100, 1);
                            $color = $ds['difficulty'] == 1 ? '#27ae60' : ($ds['difficulty'] == 2 ? '#f39c12' : '#e74c3c');
                            $label = $ds['difficulty'] == 1 ? '简单' : ($ds['difficulty'] == 2 ? '中等' : '困难');
                        ?>
                        <div class="difficulty-bar">
                            <div class="bar-label">
                                <span><?= $label ?></span>
                                <span><?= $ds['count'] ?>次 (<?= $percent ?>%)</span>
                            </div>
                            <div class="bar-bg">
                                <div class="bar-fill" style="width: <?= $percent ?>%; background: <?= $color ?>;"></div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <div class="section">
                    <h3>🕐 最近答题</h3>
                    <?php if (empty($recentRecords)): ?>
                    <p style="text-align: center; color: #999; padding: 20px;">暂无记录</p>
                    <?php else: ?>
                        <?php foreach ($recentRecords as $r): ?>
                        <div class="recent-item">
                            <div>
                                <strong><?= htmlspecialchars($r['username']) ?></strong>
                                <div style="font-size: 12px; color: #666;"><?= $r['score'] ?>分 | <?= number_format($r['correct_rate'], 1) ?>%</div>
                            </div>
                            <div style="color: #999; font-size: 12px;"><?= date('H:i', strtotime($r['completed_at'])) ?></div>
                        </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        function deleteRecord(id) {
            if (confirm('确定要删除这条记录吗？')) {
                const form = document.createElement('form');
                form.method = 'post';
                form.innerHTML = `<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="${id}">`;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>