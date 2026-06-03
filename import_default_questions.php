<?php
header('Content-Type: text/html; charset=utf-8');

$host = "47.109.177.190";
$id = "root";
$pwd = "9a774cb9dd1eb42f";
$database = "userinfo";

try {
    $conn = new PDO("mysql:host=$host;dbname=$database;charset=utf8mb4", $id, $pwd);
    $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    // 检查quiz_questions表是否存在
    $stmt = $conn->query("SHOW TABLES LIKE 'quiz_questions'");
    if ($stmt->rowCount() == 0) {
        // 创建表
        $sql = "CREATE TABLE quiz_questions (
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
        echo "<h2>创建quiz_questions表成功！</h2>";
    }
    
    // 检查是否已有题目
    $stmt = $conn->query("SELECT COUNT(*) FROM quiz_questions");
    $existingCount = $stmt->fetchColumn();
    
    if ($existingCount > 0) {
        echo "<h2>数据库中已有 $existingCount 道题目，跳过导入！</h2>";
        $conn = null;
        exit;
    }
    
    // Unity默认题库中的12道题目
    $defaultQuestions = [
        [
            'question_text' => '发现火灾时，应该拨打哪个电话号码报警？',
            'option_a' => '110',
            'option_b' => '119',
            'option_c' => '120',
            'option_d' => '122',
            'correct_answer' => 'B',
            'difficulty' => 1,
            'category' => '消防知识',
            'explanation' => '119是中国大陆的火警电话，24小时免费服务。报警时要讲清详细地址、起火部位、着火物质、火势大小、报警人姓名及电话号码。'
        ],
        [
            'question_text' => '使用干粉灭火器灭火时，应该对准火焰的哪个部位喷射？',
            'option_a' => '火焰顶部',
            'option_b' => '火焰中部',
            'option_c' => '火焰根部',
            'option_d' => '任意位置',
            'correct_answer' => 'C',
            'difficulty' => 1,
            'category' => '消防知识',
            'explanation' => '灭火器应对准火焰根部喷射，因为根部是火焰燃烧的源头，切断火源才能有效灭火。'
        ],
        [
            'question_text' => '火灾逃生时，正确的逃生姿势是？',
            'option_a' => '直立快速奔跑',
            'option_b' => '弯腰低姿前进',
            'option_c' => '匍匐前进',
            'option_d' => 'B和C都可以',
            'correct_answer' => 'D',
            'difficulty' => 1,
            'category' => '消防知识',
            'explanation' => '火灾时烟雾向上聚集，离地面30cm以下空气相对清洁。弯腰低姿或匍匐前进可以避免吸入有毒烟雾。'
        ],
        [
            'question_text' => '电器设备着火时，首先应该做什么？',
            'option_a' => '用水灭火',
            'option_b' => '用棉被盖住',
            'option_c' => '切断电源',
            'option_d' => '用灭火器灭火',
            'correct_answer' => 'C',
            'difficulty' => 2,
            'category' => '消防知识',
            'explanation' => '电器着火必须先切断电源，否则可能触电或导致火势扩大。断电后再用干粉灭火器或二氧化碳灭火器灭火。'
        ],
        [
            'question_text' => '厨房油锅着火时，正确的处理方法是？',
            'option_a' => '用水浇灭',
            'option_b' => '用锅盖盖住',
            'option_c' => '用面粉撒上去',
            'option_d' => '用灭火器喷射',
            'correct_answer' => 'B',
            'difficulty' => 2,
            'category' => '消防知识',
            'explanation' => '油锅着火不能用水，水会使油溅出扩大火势。正确的做法是用锅盖盖住锅子隔绝空气，或放入切好的蔬菜。'
        ],
        [
            'question_text' => '高层建筑发生火灾时，正确的逃生方法是？',
            'option_a' => '乘坐电梯下楼',
            'option_b' => '从窗户跳下',
            'option_c' => '走楼梯下楼',
            'option_d' => '躲在卫生间',
            'correct_answer' => 'C',
            'difficulty' => 1,
            'category' => '消防知识',
            'explanation' => '火灾时电梯可能断电或成为烟囱通道，非常危险。应通过消防楼梯迅速撤离。'
        ],
        [
            'question_text' => '以下哪种火灾不能用水扑救？',
            'option_a' => '木材着火',
            'option_b' => '纸张着火',
            'option_c' => '电器着火',
            'option_d' => '布料着火',
            'correct_answer' => 'C',
            'difficulty' => 2,
            'category' => '消防知识',
            'explanation' => '电器着火用水可能导致触电事故。油类火灾也不能用水，因为油会浮在水面扩散火势。'
        ],
        [
            'question_text' => '绿色的消防疏散指示标志表示什么？',
            'option_a' => '危险区域',
            'option_b' => '禁止通行',
            'option_c' => '安全出口方向',
            'option_d' => '灭火器位置',
            'correct_answer' => 'C',
            'difficulty' => 1,
            'category' => '消防知识',
            'explanation' => '绿色在消防标识中表示安全、疏散，绿色标识通常指示安全出口和疏散通道方向。'
        ],
        [
            'question_text' => '以下哪种行为容易引发火灾？',
            'option_a' => '人走断电',
            'option_b' => '私拉乱接电线',
            'option_c' => '定期检查燃气',
            'option_d' => '清理楼道杂物',
            'correct_answer' => 'B',
            'difficulty' => 1,
            'category' => '消防知识',
            'explanation' => '私拉乱接电线容易导致电线过载、短路，引发火灾。用电必须符合安全规范。'
        ],
        [
            'question_text' => '逃生时遇到浓烟，应该怎么做？',
            'option_a' => '用湿毛巾捂住口鼻',
            'option_b' => '屏住呼吸快速通过',
            'option_c' => '大声呼救',
            'option_d' => '原路返回',
            'correct_answer' => 'A',
            'difficulty' => 2,
            'category' => '消防知识',
            'explanation' => '湿毛巾可以过滤部分有毒烟雾，保护呼吸道。同时应弯腰低姿，沿墙边迅速撤离。'
        ],
        [
            'question_text' => '消防通道被占用，以下说法正确的是？',
            'option_a' => '临时停车可以占用',
            'option_b' => '可以堆放杂物',
            'option_c' => '任何时候都不能占用',
            'option_d' => '夜间可以占用',
            'correct_answer' => 'C',
            'difficulty' => 1,
            'category' => '消防知识',
            'explanation' => '消防通道是生命通道，任何时候都不能占用或堵塞，否则会延误救援时机。'
        ],
        [
            'question_text' => '干粉灭火器的压力表指针在哪个区域表示压力正常？',
            'option_a' => '红色区域',
            'option_b' => '绿色区域',
            'option_c' => '黄色区域',
            'option_d' => '蓝色区域',
            'correct_answer' => 'B',
            'difficulty' => 2,
            'category' => '消防知识',
            'explanation' => '绿色区域表示压力正常，可以正常使用；红色表示压力不足；黄色表示压力过高。'
        ]
    ];
    
    // 导入题目
    $importCount = 0;
    $stmt = $conn->prepare("INSERT INTO quiz_questions
        (question_text, option_a, option_b, option_c, option_d, correct_answer, difficulty, category, explanation)
        VALUES (:q, :a, :b, :c, :d, :correct, :diff, :cat, :exp)");
    
    foreach ($defaultQuestions as $question) {
        $stmt->execute([
            ':q' => $question['question_text'],
            ':a' => $question['option_a'],
            ':b' => $question['option_b'],
            ':c' => $question['option_c'],
            ':d' => $question['option_d'],
            ':correct' => $question['correct_answer'],
            ':diff' => $question['difficulty'],
            ':cat' => $question['category'],
            ':exp' => $question['explanation']
        ]);
        $importCount++;
    }
    
    echo "<h2>成功导入 $importCount 道默认题目！</h2>";
    echo "<p>这些题目现在可以在题库管理页面中查看和编辑。</p>";
    
    $conn = null;
} catch(PDOException $e) {
    echo "<h2 style='color: red;'>操作失败：</h2>";
    echo "<p>" . $e->getMessage() . "</p>";
}
?>