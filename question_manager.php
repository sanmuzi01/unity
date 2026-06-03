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

function initQuestionTable($conn) {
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
}

$conn = getConnection();
if (!$conn) {
    die("数据库连接失败");
}

initQuestionTable($conn);

$message = '';
$messageType = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'add') {
            $stmt = $conn->prepare("INSERT INTO quiz_questions
                (question_text, option_a, option_b, option_c, option_d, correct_answer, difficulty, category, explanation)
                VALUES (:q, :a, :b, :c, :d, :correct, :diff, :cat, :exp)");

            $stmt->execute([
                ':q' => $_POST['question_text'],
                ':a' => $_POST['option_a'],
                ':b' => $_POST['option_b'],
                ':c' => $_POST['option_c'],
                ':d' => $_POST['option_d'],
                ':correct' => $_POST['correct_answer'],
                ':diff' => intval($_POST['difficulty']),
                ':cat' => $_POST['category'],
                ':exp' => $_POST['explanation'] ?? ''
            ]);

            $message = '题目添加成功';
            $messageType = 'success';
        }
        elseif ($_POST['action'] === 'update') {
            $stmt = $conn->prepare("UPDATE quiz_questions SET
                question_text = :q, option_a = :a, option_b = :b, option_c = :c, option_d = :d,
                correct_answer = :correct, difficulty = :diff, category = :cat, explanation = :exp
                WHERE id = :id");

            $stmt->execute([
                ':q' => $_POST['question_text'],
                ':a' => $_POST['option_a'],
                ':b' => $_POST['option_b'],
                ':c' => $_POST['option_c'],
                ':d' => $_POST['option_d'],
                ':correct' => $_POST['correct_answer'],
                ':diff' => intval($_POST['difficulty']),
                ':cat' => $_POST['category'],
                ':exp' => $_POST['explanation'] ?? '',
                ':id' => intval($_POST['id'])
            ]);

            $message = '题目更新成功';
            $messageType = 'success';
        }
        elseif ($_POST['action'] === 'delete') {
            $stmt = $conn->prepare("DELETE FROM quiz_questions WHERE id = :id");
            $stmt->execute([':id' => intval($_POST['id'])]);
            $message = '题目删除成功';
            $messageType = 'success';
        }
        elseif ($_POST['action'] === 'import') {
            $importData = $_POST['import_data'];
            $lines = explode("\n", trim($importData));

            $importCount = 0;
            foreach ($lines as $line) {
                $parts = explode('|', trim($line));
                if (count($parts) >= 7) {
                    $stmt = $conn->prepare("INSERT INTO quiz_questions
                        (question_text, option_a, option_b, option_c, option_d, correct_answer, difficulty, category)
                        VALUES (:q, :a, :b, :c, :d, :correct, :diff, :cat)");
                    $stmt->execute([
                        ':q' => $parts[0],
                        ':a' => $parts[1],
                        ':b' => $parts[2],
                        ':c' => $parts[3],
                        ':d' => $parts[4],
                        ':correct' => $parts[5],
                        ':diff' => intval($parts[6] ?? 2),
                        ':cat' => $parts[7] ?? 'general'
                    ]);
                    $importCount++;
                }
            }
            $message = "成功导入 $importCount 道题目";
            $messageType = 'success';
        }
    }
}

$filterDifficulty = isset($_GET['difficulty']) ? intval($_GET['difficulty']) : 0;
$filterCategory = isset($_GET['category']) ? $_GET['category'] : '';

$sql = "SELECT * FROM quiz_questions WHERE 1=1";
$params = [];

if ($filterDifficulty > 0) {
    $sql .= " AND difficulty = :diff";
    $params[':diff'] = $filterDifficulty;
}

if (!empty($filterCategory)) {
    $sql .= " AND category = :cat";
    $params[':cat'] = $filterCategory;
}

$sql .= " ORDER BY id DESC";
$stmt = $conn->prepare($sql);
$stmt->execute($params);
$questions = $stmt->fetchAll(PDO::FETCH_ASSOC);

$categories = $conn->query("SELECT DISTINCT category FROM quiz_questions")->fetchAll(PDO::FETCH_COLUMN);

$stats = [
    'total' => $conn->query("SELECT COUNT(*) FROM quiz_questions")->fetchColumn(),
    'easy' => $conn->query("SELECT COUNT(*) FROM quiz_questions WHERE difficulty = 1")->fetchColumn(),
    'medium' => $conn->query("SELECT COUNT(*) FROM quiz_questions WHERE difficulty = 2")->fetchColumn(),
    'hard' => $conn->query("SELECT COUNT(*) FROM quiz_questions WHERE difficulty = 3")->fetchColumn()
];

$conn = null;
?>

<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>题库管理</title>
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Segoe UI', sans-serif; background: #f5f7fa; padding: 20px; color: #333; }
        .container { max-width: 1400px; margin: 0 auto; background: white; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.1); padding: 30px; }
        h1 { color: #2c3e50; text-align: center; margin-bottom: 30px; }
        .nav { display: flex; gap: 10px; margin-bottom: 20px; flex-wrap: wrap; }
        .nav a { padding: 10px 20px; background: #3498db; color: white; text-decoration: none; border-radius: 4px; }
        .nav a:hover { background: #2980b9; }
        .message { padding: 15px; border-radius: 4px; margin-bottom: 20px; text-align: center; }
        .message.success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .message.error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
        .stats { display: flex; gap: 20px; margin-bottom: 20px; flex-wrap: wrap; }
        .stat-card { flex: 1; min-width: 120px; background: #f8f9fa; padding: 15px; border-radius: 8px; text-align: center; }
        .stat-card h3 { font-size: 28px; color: #3498db; margin-bottom: 5px; }
        .stat-card p { color: #666; font-size: 14px; }
        .filters { display: flex; gap: 15px; margin-bottom: 20px; align-items: center; flex-wrap: wrap; }
        .filters select, .filters input { padding: 8px; border: 1px solid #ddd; border-radius: 4px; }
        .filters button { padding: 8px 16px; background: #3498db; color: white; border: none; border-radius: 4px; cursor: pointer; }
        .filters button:hover { background: #2980b9; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 12px; text-align: left; border-bottom: 1px solid #e0e0e0; }
        th { background: #3498db; color: white; font-weight: 600; }
        tr:hover { background: #f8f9fa; }
        .difficulty-badge { padding: 4px 8px; border-radius: 4px; font-size: 12px; font-weight: bold; }
        .difficulty-1 { background: #d4edda; color: #155724; }
        .difficulty-2 { background: #fff3cd; color: #856404; }
        .difficulty-3 { background: #f8d7da; color: #721c24; }
        .btn { padding: 6px 12px; border: none; border-radius: 4px; cursor: pointer; font-size: 13px; }
        .btn-edit { background: #f39c12; color: white; }
        .btn-delete { background: #e74c3c; color: white; }
        .btn:hover { opacity: 0.8; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); }
        .modal-content { background: white; margin: 5% auto; padding: 30px; border-radius: 8px; width: 90%; max-width: 600px; }
        .modal h2 { margin-bottom: 20px; color: #2c3e50; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; font-weight: 500; }
        .form-group input, .form-group select, .form-group textarea { width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 4px; font-size: 14px; }
        .form-group textarea { height: 80px; resize: vertical; }
        .form-actions { display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px; }
        .btn-primary { background: #3498db; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        .btn-secondary { background: #95a5a6; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer; }
        .close { float: right; font-size: 28px; cursor: pointer; color: #999; }
        .close:hover { color: #333; }
        .add-section { background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px; }
        .add-section h3 { margin-bottom: 15px; color: #2c3e50; }
        .import-section { margin-top: 20px; padding: 20px; background: #e7f3ff; border-radius: 8px; }
        .import-section h3 { margin-bottom: 10px; }
        .import-help { font-size: 12px; color: #666; margin-top: 5px; }
    </style>
</head>
<body>
    <div class="container">
        <h1>题库管理</h1>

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

        <div class="stats">
            <div class="stat-card">
                <h3><?= $stats['total'] ?></h3>
                <p>总题数</p>
            </div>
            <div class="stat-card">
                <h3><?= $stats['easy'] ?></h3>
                <p>简单</p>
            </div>
            <div class="stat-card">
                <h3><?= $stats['medium'] ?></h3>
                <p>中等</p>
            </div>
            <div class="stat-card">
                <h3><?= $stats['hard'] ?></h3>
                <p>困难</p>
            </div>
        </div>

        <div class="filters">
            <form method="get" style="display: flex; gap: 10px; align-items: center;">
                <span>筛选:</span>
                <select name="difficulty">
                    <option value="0">全部难度</option>
                    <option value="1" <?= $filterDifficulty == 1 ? 'selected' : '' ?>>简单</option>
                    <option value="2" <?= $filterDifficulty == 2 ? 'selected' : '' ?>>中等</option>
                    <option value="3" <?= $filterDifficulty == 3 ? 'selected' : '' ?>>困难</option>
                </select>
                <select name="category">
                    <option value="">全部分类</option>
                    <?php foreach ($categories as $cat): ?>
                    <option value="<?= htmlspecialchars($cat) ?>" <?= $filterCategory == $cat ? 'selected' : '' ?>><?= htmlspecialchars($cat) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit">应用筛选</button>
                <a href="question_manager.php" style="padding: 8px 16px; background: #95a5a6; color: white; text-decoration: none; border-radius: 4px;">清除</a>
            </form>
            <button class="btn-primary" onclick="openAddModal()">添加题目</button>
        </div>

        <table id="questionTable">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>题目</th>
                    <th>选项A</th>
                    <th>选项B</th>
                    <th>选项C</th>
                    <th>选项D</th>
                    <th>答案</th>
                    <th>难度</th>
                    <th>分类</th>
                    <th>操作</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($questions as $q): ?>
                <tr>
                    <td><?= $q['id'] ?></td>
                    <td><?= htmlspecialchars(mb_substr($q['question_text'], 0, 30)) ?><?= mb_strlen($q['question_text']) > 30 ? '...' : '' ?></td>
                    <td><?= htmlspecialchars(mb_substr($q['option_a'], 0, 15)) ?></td>
                    <td><?= htmlspecialchars(mb_substr($q['option_b'], 0, 15)) ?></td>
                    <td><?= htmlspecialchars(mb_substr($q['option_c'], 0, 15)) ?></td>
                    <td><?= htmlspecialchars(mb_substr($q['option_d'], 0, 15)) ?></td>
                    <td><strong><?= htmlspecialchars($q['correct_answer']) ?></strong></td>
                    <td><span class="difficulty-badge difficulty-<?= $q['difficulty'] ?>">
                        <?= $q['difficulty'] == 1 ? '简单' : ($q['difficulty'] == 2 ? '中等' : '困难') ?>
                    </span></td>
                    <td><?= htmlspecialchars($q['category']) ?></td>
                    <td>
                        <button class="btn btn-edit" onclick='editQuestion(<?= json_encode($q, JSON_UNESCAPED_UNICODE) ?>)'>编辑</button>
                        <button class="btn btn-delete" onclick="deleteQuestion(<?= $q['id'] ?>)">删除</button>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal()">&times;</span>
            <h2 id="modalTitle">添加题目</h2>
            <form method="post">
                <input type="hidden" name="action" id="formAction" value="add">
                <input type="hidden" name="id" id="questionId">

                <div class="form-group">
                    <label>题目内容</label>
                    <textarea name="question_text" id="questionText" required></textarea>
                </div>

                <div class="form-group">
                    <label>选项A</label>
                    <input type="text" name="option_a" id="optionA" required>
                </div>

                <div class="form-group">
                    <label>选项B</label>
                    <input type="text" name="option_b" id="optionB" required>
                </div>

                <div class="form-group">
                    <label>选项C</label>
                    <input type="text" name="option_c" id="optionC" required>
                </div>

                <div class="form-group">
                    <label>选项D</label>
                    <input type="text" name="option_d" id="optionD" required>
                </div>

                <div class="form-group">
                    <label>正确答案</label>
                    <select name="correct_answer" id="correctAnswer" required>
                        <option value="A">A</option>
                        <option value="B">B</option>
                        <option value="C">C</option>
                        <option value="D">D</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>难度</label>
                    <select name="difficulty" id="difficulty">
                        <option value="1">简单</option>
                        <option value="2">中等</option>
                        <option value="3">困难</option>
                    </select>
                </div>

                <div class="form-group">
                    <label>分类</label>
                    <input type="text" name="category" id="category" placeholder="例如: 消防知识">
                </div>

                <div class="form-group">
                    <label>解析说明</label>
                    <textarea name="explanation" id="explanation" placeholder="选填"></textarea>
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
            document.getElementById('modalTitle').textContent = '添加题目';
            document.getElementById('formAction').value = 'add';
            document.getElementById('questionId').value = '';
            document.querySelector('#editModal form').reset();
            document.getElementById('editModal').style.display = 'block';
        }

        function editQuestion(data) {
            document.getElementById('modalTitle').textContent = '编辑题目';
            document.getElementById('formAction').value = 'update';
            document.getElementById('questionId').value = data.id;
            document.getElementById('questionText').value = data.question_text;
            document.getElementById('optionA').value = data.option_a;
            document.getElementById('optionB').value = data.option_b;
            document.getElementById('optionC').value = data.option_c;
            document.getElementById('optionD').value = data.option_d;
            document.getElementById('correctAnswer').value = data.correct_answer;
            document.getElementById('difficulty').value = data.difficulty;
            document.getElementById('category').value = data.category || '';
            document.getElementById('explanation').value = data.explanation || '';
            document.getElementById('editModal').style.display = 'block';
        }

        function closeModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function deleteQuestion(id) {
            if (confirm('确定要删除这道题目吗？')) {
                const form = document.createElement('form');
                form.method = 'post';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="${id}">
                `;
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