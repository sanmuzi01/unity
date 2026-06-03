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

function initTables($conn) {
    $sql1 = "CREATE TABLE IF NOT EXISTS achievements (
        id INT AUTO_INCREMENT PRIMARY KEY,
        achievement_id VARCHAR(50) UNIQUE NOT NULL,
        name VARCHAR(100) NOT NULL,
        description VARCHAR(255),
        icon VARCHAR(100),
        category VARCHAR(50) DEFAULT 'general',
        requirement_type VARCHAR(50),
        requirement_value INT DEFAULT 1,
        reward_points INT DEFAULT 0,
        is_active TINYINT(1) DEFAULT 1,
        display_order INT DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $conn->exec($sql1);

    $sql2 = "CREATE TABLE IF NOT EXISTS user_achievements (
        id INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(50) NOT NULL,
        achievement_id VARCHAR(50) NOT NULL,
        unlocked_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_user_achievement (username, achievement_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4";
    $conn->exec($sql2);

    $defaultAchievements = [
        ['first_quiz', '初次答题', '完成第一次答题', 'trophy', 'quiz', 'quiz_count', 1, 10],
        ['quiz_master', '答题达人', '累计完成50次答题', 'star', 'quiz', 'quiz_count', 50, 50],
        ['perfect_score', '满分选手', '单次答题正确率达到100%', 'medal', 'quiz', 'perfect_score', 1, 30],
        ['streak_3', '三连胜', '连续答对3题', 'fire', 'quiz', 'streak', 3, 20],
        ['streak_5', '五连胜', '连续答对5题', 'flame', 'quiz', 'streak', 5, 40],
        ['first_login', '初次登录', '首次登录游戏', 'login', 'system', 'login_count', 1, 5],
        ['daily_player', '每日玩家', '连续登录3天', 'calendar', 'system', 'daily_streak', 3, 25],
        ['explorer', '探索者', '查看所有场景', 'compass', 'exploration', 'scenes_visited', 5, 30],
        ['fire_expert', '消防专家', '消防知识题正确率达到90%', 'shield', 'category', 'category_rate', 90, 60],
        ['speed_demon', '速度达人', '在30秒内完成答题', 'timer', 'quiz', 'speed答题', 1, 35]
    ];

    $stmt = $conn->prepare("SELECT COUNT(*) FROM achievements");
    $stmt->execute();
    if ($stmt->fetchColumn() == 0) {
        $insert = $conn->prepare("INSERT INTO achievements
            (achievement_id, name, description, icon, category, requirement_type, requirement_value, reward_points)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        foreach ($defaultAchievements as $a) {
            $insert->execute($a);
        }
    }
}

$conn = getConnection();
if (!$conn) {
    die("数据库连接失败");
}

initTables($conn);

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $stmt = $conn->prepare("INSERT INTO achievements
                (achievement_id, name, description, icon, category, requirement_type, requirement_value, reward_points)
                VALUES (:aid, :name, :desc, :icon, :cat, :rtype, :rvalue, :reward)");
            $stmt->execute([
                ':aid' => $_POST['achievement_id'],
                ':name' => $_POST['name'],
                ':desc' => $_POST['description'] ?? '',
                ':icon' => $_POST['icon'] ?? 'trophy',
                ':cat' => $_POST['category'] ?? 'general',
                ':rtype' => $_POST['requirement_type'],
                ':rvalue' => intval($_POST['requirement_value']),
                ':reward' => intval($_POST['reward_points'] ?? 0)
            ]);
            $message = '成就添加成功';
            $messageType = 'success';
        }
        elseif ($_POST['action'] === 'update') {
            $stmt = $conn->prepare("UPDATE achievements SET
                name = :name, description = :desc, icon = :icon, category = :cat,
                requirement_type = :rtype, requirement_value = :rvalue, reward_points = :reward
                WHERE id = :id");
            $stmt->execute([
                ':name' => $_POST['name'],
                ':desc' => $_POST['description'] ?? '',
                ':icon' => $_POST['icon'] ?? 'trophy',
                ':cat' => $_POST['category'] ?? 'general',
                ':rtype' => $_POST['requirement_type'],
                ':rvalue' => intval($_POST['requirement_value']),
                ':reward' => intval($_POST['reward_points'] ?? 0),
                ':id' => intval($_POST['id'])
            ]);
            $message = '成就更新成功';
            $messageType = 'success';
        }
        elseif ($_POST['action'] === 'delete') {
            $stmt = $conn->prepare("DELETE FROM achievements WHERE id = :id");
            $stmt->execute([':id' => intval($_POST['id'])]);
            $message = '成就删除成功';
            $messageType = 'success';
        }
        elseif ($_POST['action'] === 'toggle') {
            $stmt = $conn->prepare("UPDATE achievements SET is_active = NOT is_active WHERE id = :id");
            $stmt->execute([':id' => intval($_POST['id'])]);
        }
        elseif ($_POST['action'] === 'reset_user') {
            $stmt = $conn->prepare("DELETE FROM user_achievements WHERE username = :username");
            $stmt->execute([':username' => $_POST['username']]);
            $message = "已重置用户 {$_POST['username']} 的成就";
            $messageType = 'success';
        }
    }
}

$achievements = $conn->query("SELECT * FROM achievements ORDER BY display_order, id")->fetchAll(PDO::FETCH_ASSOC);

$userStats = $conn->query("
    SELECT a.name, COUNT(ua.id) as unlocked_count
    FROM achievements a
    LEFT JOIN user_achievements ua ON a.achievement_id = ua.achievement_id
    GROUP BY a.id, a.name
")->fetchAll(PDO::FETCH_ASSOC);

$topUsers = $conn->query("
    SELECT username, COUNT(*) as achievement_count
    FROM user_achievements
    GROUP BY username
    ORDER BY achievement_count DESC
    LIMIT 10
")->fetchAll(PDO::FETCH_ASSOC);

$conn = null;
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>成就管理</title>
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
        .dashboard { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; border-radius: 8px; text-align: center; }
        .stat-card h3 { font-size: 36px; margin-bottom: 5px; }
        .stat-card p { opacity: 0.9; font-size: 14px; }
        .stat-card.orange { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .stat-card.green { background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%); }
        .stat-card.yellow { background: linear-gradient(135deg, #ffecd2 0%, #fcb69f 100%); color: #333; }
        .content-grid { display: grid; grid-template-columns: 2fr 1fr; gap: 20px; }
        @media (max-width: 1000px) { .content-grid { grid-template-columns: 1fr; } }
        .achievement-card { display: flex; gap: 15px; padding: 15px; border: 1px solid #e0e0e0; border-radius: 8px; margin-bottom: 10px; transition: all 0.3s; }
        .achievement-card:hover { box-shadow: 0 4px 12px rgba(0,0,0,0.1); transform: translateY(-2px); }
        .achievement-icon { width: 60px; height: 60px; background: #3498db; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px; color: white; flex-shrink: 0; }
        .achievement-info { flex: 1; }
        .achievement-info h4 { color: #2c3e50; margin-bottom: 5px; }
        .achievement-info p { color: #666; font-size: 13px; margin-bottom: 5px; }
        .achievement-meta { display: flex; gap: 15px; font-size: 12px; color: #999; }
        .achievement-actions { display: flex; gap: 5px; align-items: flex-start; }
        .btn { padding: 6px 12px; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; }
        .btn-edit { background: #f39c12; color: white; }
        .btn-delete { background: #e74c3c; color: white; }
        .btn-toggle { background: #3498db; color: white; }
        .btn:hover { opacity: 0.8; }
        .btn-add { background: #27ae60; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        .sidebar { background: #f8f9fa; padding: 20px; border-radius: 8px; }
        .sidebar h3 { color: #2c3e50; margin-bottom: 15px; border-bottom: 2px solid #3498db; padding-bottom: 8px; }
        .leaderboard-item { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #e0e0e0; }
        .leaderboard-item:last-child { border-bottom: none; }
        .leaderboard-rank { font-weight: bold; color: #3498db; width: 30px; }
        .leaderboard-user { flex: 1; }
        .leaderboard-count { background: #3498db; color: white; padding: 2px 8px; border-radius: 10px; font-size: 12px; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); }
        .modal-content { background: white; margin: 5% auto; padding: 30px; border-radius: 8px; width: 90%; max-width: 500px; }
        .modal h2 { margin-bottom: 20px; color: #2c3e50; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 500; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; }
        .form-actions { display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px; }
        .btn-primary { background: #3498db; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        .btn-secondary { background: #95a5a6; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        .close { float: right; font-size: 28px; cursor: pointer; color: #999; }
        .close:hover { color: #333; }
        .inactive { opacity: 0.5; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 11px; margin-left: 5px; }
        .badge-active { background: #d4edda; color: #155724; }
        .badge-inactive { background: #f8d7da; color: #721c24; }
        .reset-section { margin-top: 20px; padding: 15px; background: #fff3cd; border-radius: 8px; }
        .reset-section h4 { margin-bottom: 10px; color: #856404; }
    </style>
</head>
<body>
    <div class="container">
        <h1>成就管理系统</h1>

        <div class="nav">
            <a href="user_list.html">用户管理</a>
            <a href="question_manager.php">题库管理</a>
            <a href="achievement_manager.php" class="active">成就管理</a>
            <a href="leaderboard.php">排行榜</a>
            <a href="settings_manager.html">系统设置</a>
        </div>

        <?php if ($message): ?>
        <div class="message <?= $messageType ?>"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <div class="dashboard">
            <div class="stat-card">
                <h3><?= count($achievements) ?></h3>
                <p>成就总数</p>
            </div>
            <div class="stat-card orange">
                <h3><?= array_sum(array_column($userStats, 'unlocked_count')) ?></h3>
                <p>已解锁次数</p>
            </div>
            <div class="stat-card green">
                <h3><?= count($topUsers) ?></h3>
                <p>获奖用户</p>
            </div>
            <div class="stat-card yellow">
                <h3><?= isset($topUsers[0]) ? $topUsers[0]['achievement_count'] : 0 ?></h3>
                <p>最高成就数</p>
            </div>
        </div>

        <div class="content-grid">
            <div class="main-content">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                    <h3>成就列表</h3>
                    <button class="btn-add" onclick="openAddModal()">+ 添加成就</button>
                </div>

                <?php foreach ($achievements as $a): ?>
                <div class="achievement-card <?= $a['is_active'] ? '' : 'inactive' ?>">
                    <div class="achievement-icon"><?= htmlspecialchars($a['icon'] ?? '🏆') ?></div>
                    <div class="achievement-info">
                        <h4>
                            <?= htmlspecialchars($a['name']) ?>
                            <span class="badge <?= $a['is_active'] ? 'badge-active' : 'badge-inactive' ?>">
                                <?= $a['is_active'] ? '已启用' : '已禁用' ?>
                            </span>
                        </h4>
                        <p><?= htmlspecialchars($a['description'] ?? '') ?></p>
                        <div class="achievement-meta">
                            <span>分类: <?= htmlspecialchars($a['category']) ?></span>
                            <span>条件: <?= htmlspecialchars($a['requirement_type']) ?> × <?= $a['requirement_value'] ?></span>
                            <span>奖励: <?= $a['reward_points'] ?> 积分</span>
                        </div>
                    </div>
                    <div class="achievement-actions">
                        <button class="btn btn-toggle" onclick="toggleAchievement(<?= $a['id'] ?>)">切换</button>
                        <button class="btn btn-edit" onclick='editAchievement(<?= json_encode($a, JSON_UNESCAPED_UNICODE) ?>)'>编辑</button>
                        <button class="btn btn-delete" onclick="deleteAchievement(<?= $a['id'] ?>)">删除</button>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <div class="sidebar">
                <h3>🏆 成就排行榜</h3>
                <?php if (empty($topUsers)): ?>
                <p style="color: #999; text-align: center; padding: 20px;">暂无数据</p>
                <?php else: ?>
                    <?php foreach ($topUsers as $i => $user): ?>
                    <div class="leaderboard-item">
                        <span class="leaderboard-rank"><?= $i + 1 ?></span>
                        <span class="leaderboard-user"><?= htmlspecialchars($user['username']) ?></span>
                        <span class="leaderboard-count"><?= $user['achievement_count'] ?></span>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <div class="reset-section">
                    <h4>重置用户成就</h4>
                    <form method="post">
                        <input type="hidden" name="action" value="reset_user">
                        <div style="display: flex; gap: 10px;">
                            <input type="text" name="username" placeholder="输入用户名" style="flex: 1; padding: 8px;">
                            <button type="submit" class="btn" style="background: #e74c3c; color: white;">重置</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2 id="modalTitle">添加成就</h2>
            <form method="post">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="achievementId">

                <div class="form-group">
                    <label>成就ID（唯一标识）</label>
                    <input type="text" name="achievement_id" id="achievementIdInput" required placeholder="例如: first_quiz">
                </div>

                <div class="form-group">
                    <label>成就名称</label>
                    <input type="text" name="name" id="achievementName" required>
                </div>

                <div class="form-group">
                    <label>描述</label>
                    <textarea name="description" id="achievementDesc" placeholder="成就描述"></textarea>
                </div>

                <div class="form-group">
                    <label>图标（表情符号）</label>
                    <input type="text" name="icon" id="achievementIcon" placeholder="例如: 🏆">
                </div>

                <div class="form-group">
                    <label>分类</label>
                    <select name="category" id="achievementCategory">
                        <option value="quiz">答题</option>
                        <option value="system">系统</option>
                        <option value="exploration">探索</option>
                        <option value="general">通用</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>条件类型</label>
                    <select name="requirement_type" id="requirementType">
                        <option value="quiz_count">答题次数</option>
                        <option value="correct_count">正确次数</option>
                        <option value="perfect_score">满分</option>
                        <option value="streak">连胜</option>
                        <option value="login_count">登录次数</option>
                        <option value="daily_streak">连续天数</option>
                        <option value="category_rate">分类正确率</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>条件数值</label>
                    <input type="number" name="requirement_value" id="requirementValue" value="1" min="1">
                </div>

                <div class="form-group">
                    <label>奖励积分</label>
                    <input type="number" name="reward_points" id="rewardPoints" value="0" min="0">
                </div>

                <div class="form-actions">
                    <button type="button" class="btn-secondary" onclick="closeModal()">取消</button>
                    <button type="submit" class="btn-primary">保存</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function openAddModal() {
            document.getElementById('modalTitle').textContent = '添加成就';
            document.getElementById('formAction').value = 'add';
            document.getElementById('achievementId').value = '';
            document.getElementById('achievementIdInput').disabled = false;
            document.querySelector('#editModal form').reset();
            document.getElementById('editModal').style.display = 'block';
        }

        function editAchievement(data) {
            document.getElementById('modalTitle').textContent = '编辑成就';
            document.getElementById('formAction').value = 'update';
            document.getElementById('achievementId').value = data.id;
            document.getElementById('achievementIdInput').value = data.achievement_id;
            document.getElementById('achievementIdInput').disabled = true;
            document.getElementById('achievementName').value = data.name;
            document.getElementById('achievementDesc').value = data.description || '';
            document.getElementById('achievementIcon').value = data.icon || '';
            document.getElementById('achievementCategory').value = data.category || 'general';
            document.getElementById('requirementType').value = data.requirement_type || 'quiz_count';
            document.getElementById('requirementValue').value = data.requirement_value || 1;
            document.getElementById('rewardPoints').value = data.reward_points || 0;
            document.getElementById('editModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function toggleAchievement(id) {
            const form = document.createElement('form');
            form.method = 'post';
            form.innerHTML = `<input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="${id}">`;
            document.body.appendChild(form);
            form.submit();
        }

        function deleteAchievement(id) {
            if (confirm('确定要删除这个成就吗？')) {
                const form = document.createElement('form');
                form.method = 'post';
                form.innerHTML = `<input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="${id}">`;
                document.body.appendChild(form);
                form.submit();
            }
        }

        window.onclick = function(event) {
            if (event.target == document.getElementById('editModal')) {
                closeModal();
            }
        }
    </script>
</body>
</html>