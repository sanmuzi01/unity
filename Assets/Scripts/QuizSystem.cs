using System;
using UnityEngine;
using UnityEngine.UI;
using System.Collections.Generic;
using System.Data;

public class FireSafetyQuizSystem : MonoBehaviour
{
    [Header("UI组件")]
    public Text questionText;           // 题目文本
    public Button[] optionButtons;       // 4个选项按钮
    public Text[] optionTexts;           // 4个选项文本
    public Text progressText;            // 进度文本（如：第5/10题）
    public Button backButton;           // 返回按钮

    [Header("反馈面板")]
    public GameObject feedbackPanel;     // 是否正确弹出面板
    public Text feedbackResultText;      // 反馈结果（正确/错误）
    public Text feedbackAnswerText;      // 正确答案文本
    public Text feedbackExplanationText; // 答案解析文本
    public Button confirmButton;         // 确定按钮（进入下一题）

    [Header("结果面板")]
    public GameObject resultPanel;       // 最终结果面板
    public Text resultText;              // 最终结果文本

    [Header("通关设置")]
    public int requiredCorrect = 8;      // 需要答对的数量

    [Header("时间设置")]
    public Text countdownText;            // 倒计时文本
    public float timeLimitEasy = 30f;     // 简单题时间限制（秒）
    public float timeLimitMedium = 20f;   // 中等题时间限制（秒）
    public float timeLimitHard = 15f;     // 困难题时间限制（秒）

    [Header("音效设置")]
    public AudioSource audioSource;       // 音频源
    public AudioClip correctSound;        // 正确答案音效
    public AudioClip wrongSound;          // 错误答案音效
    public AudioClip buttonClickSound;    // 按钮点击音效
    public AudioClip timeUpSound;         // 时间到音效
    public AudioClip levelUpSound;        // 通关音效

    [Header("动画设置")]
    public Animator questionAnimator;     // 题目动画
    public Animator optionsAnimator;      // 选项动画
    public Animator feedbackAnimator;     // 反馈面板动画

    [Header("视觉效果")]
    public ParticleSystem correctParticle;    // 正确答案粒子效果
    public ParticleSystem wrongParticle;      // 错误答案粒子效果
    public ParticleSystem passParticle;       // 通关粒子效果
    public CanvasGroup questionCanvasGroup;   // 题目画布组（用于淡入淡出）
    public CanvasGroup optionsCanvasGroup;    // 选项画布组
    public CanvasGroup feedbackCanvasGroup;   // 反馈面板画布组

    private List<Question> questions;     // 题库
    private int currentQuestionIndex = 0; // 当前题目索引
    private int correctCount = 0;          // 答对数量
    private bool[] answerResults;          // 记录每道题的对错
    private bool hasAnswered = false;      // 当前题目是否已答
    private float currentTimeLeft;         // 当前剩余时间
    private bool isCountingDown = false;   // 是否正在倒计时

    void Start()
    {
        // 初始化题库
        InitializeQuestions();

        // 打乱题目顺序
        ShuffleQuestions();

        // 初始化答题结果数组
        answerResults = new bool[questions.Count];

        // 显示第一题
        ShowQuestion(0);

        // 隐藏面板
        if (feedbackPanel) feedbackPanel.SetActive(false);
        if (resultPanel) resultPanel.SetActive(false);

        // 为每个选项按钮添加点击事件
        for (int i = 0; i < optionButtons.Length; i++)
        {
            int index = i;
            optionButtons[i].onClick.AddListener(() => OnOptionSelected(index));
        }

        // 为确定按钮添加事件
        if (confirmButton) confirmButton.onClick.AddListener(NextQuestion);

        // 为返回按钮添加事件
        if (backButton) backButton.onClick.AddListener(OnBackButtonClick);
    }

    // 初始化题库（消防灭火知识）
    void InitializeQuestions()
    {
        questions = new List<Question>();

        // 尝试从数据库加载题目
        if (LoadQuestionsFromDatabase())
        {
            Debug.Log("成功从数据库加载题目：" + questions.Count + " 道");
        }
        else
        {
            Debug.Log("从数据库加载题目失败，使用默认题库");
            // 使用默认题库作为备份
            LoadDefaultQuestions();
        }
    }

    // 从数据库加载题目
    bool LoadQuestionsFromDatabase()
    {
        try
        {
            SqlAccess sql = new SqlAccess();
            DataSet ds = sql.Select("quiz_questions");
            
            if (ds != null && ds.Tables[0] != null && ds.Tables[0].Rows.Count > 0)
            {
                DataTable table = ds.Tables[0];
                foreach (DataRow row in table.Rows)
                {
                    string questionText = row["question_text"].ToString();
                    string optionA = row["option_a"].ToString();
                    string optionB = row["option_b"].ToString();
                    string optionC = row["option_c"].ToString();
                    string optionD = row["option_d"].ToString();
                    string correctAnswer = row["correct_answer"].ToString();
                    string explanation = row["explanation"] != DBNull.Value ? row["explanation"].ToString() : "";
                    int difficultyValue = row["difficulty"] != DBNull.Value ? int.Parse(row["difficulty"].ToString()) : 2;

                    // 确定正确选项的索引
                    int correctIndex = 0;
                    switch (correctAnswer)
                    {
                        case "A": correctIndex = 0; break;
                        case "B": correctIndex = 1; break;
                        case "C": correctIndex = 2; break;
                        case "D": correctIndex = 3; break;
                    }

                    // 确定难度级别
                    DifficultyLevel difficulty = DifficultyLevel.Medium;
                    switch (difficultyValue)
                    {
                        case 1: difficulty = DifficultyLevel.Easy; break;
                        case 2: difficulty = DifficultyLevel.Medium; break;
                        case 3: difficulty = DifficultyLevel.Hard; break;
                    }

                    // 创建题目对象
                    Question question = new Question(
                        questionText,
                        new string[] { optionA, optionB, optionC, optionD },
                        correctIndex,
                        correctAnswer,
                        explanation,
                        difficulty
                    );

                    questions.Add(question);
                }

                sql.Close();
                return questions.Count > 0;
            }
            else
            {
                sql.Close();
                return false;
            }
        }
        catch (System.Exception e)
        {
            Debug.LogError("从数据库加载题目失败：" + e.Message);
            return false;
        }
    }

    // 加载默认题库（作为备份）
    void LoadDefaultQuestions()
    {
        // 1. 火警电话
        questions.Add(new Question(
            "发现火灾时，应该拨打哪个电话号码报警？",
            new string[] { "110", "119", "120", "122" },
            1,
            "119",
            "119是中国大陆的火警电话，24小时免费服务。报警时要讲清详细地址、起火部位、着火物质、火势大小、报警人姓名及电话号码。",
            DifficultyLevel.Easy
        ));

        // 2. 灭火器使用方法
        questions.Add(new Question(
            "使用干粉灭火器灭火时，应该对准火焰的哪个部位喷射？",
            new string[] { "火焰顶部", "火焰中部", "火焰根部", "任意位置" },
            2,
            "火焰根部",
            "灭火器应对准火焰根部喷射，因为根部是火焰燃烧的源头，切断火源才能有效灭火。",
            DifficultyLevel.Easy
        ));

        // 3. 火灾逃生姿势
        questions.Add(new Question(
            "火灾逃生时，正确的逃生姿势是？",
            new string[] { "直立快速奔跑", "弯腰低姿前进", "匍匐前进", "B和C都可以" },
            3,
            "B和C都可以",
            "火灾时烟雾向上聚集，离地面30cm以下空气相对清洁。弯腰低姿或匍匐前进可以避免吸入有毒烟雾。",
            DifficultyLevel.Easy
        ));

        // 4. 电器火灾处理
        questions.Add(new Question(
            "电器设备着火时，首先应该做什么？",
            new string[] { "用水灭火", "用棉被盖住", "切断电源", "用灭火器灭火" },
            2,
            "切断电源",
            "电器着火必须先切断电源，否则可能触电或导致火势扩大。断电后再用干粉灭火器或二氧化碳灭火器灭火。",
            DifficultyLevel.Medium
        ));

        // 5. 油锅着火处理
        questions.Add(new Question(
            "厨房油锅着火时，正确的处理方法是？",
            new string[] { "用水浇灭", "用锅盖盖住", "用面粉撒上去", "用灭火器喷射" },
            1,
            "用锅盖盖住",
            "油锅着火不能用水，水会使油溅出扩大火势。正确的做法是用锅盖盖住锅子隔绝空气，或放入切好的蔬菜。",
            DifficultyLevel.Medium
        ));

        // 6. 疏散逃生
        questions.Add(new Question(
            "高层建筑发生火灾时，正确的逃生方法是？",
            new string[] { "乘坐电梯下楼", "从窗户跳下", "走楼梯下楼", "躲在卫生间" },
            2,
            "走楼梯下楼",
            "火灾时电梯可能断电或成为烟囱通道，非常危险。应通过消防楼梯迅速撤离。",
            DifficultyLevel.Easy
        ));

        // 7. 灭火器种类
        questions.Add(new Question(
            "以下哪种火灾不能用水扑救？",
            new string[] { "木材着火", "纸张着火", "电器着火", "布料着火" },
            2,
            "电器着火",
            "电器着火用水可能导致触电事故。油类火灾也不能用水，因为油会浮在水面扩散火势。",
            DifficultyLevel.Medium
        ));

        // 8. 消防标识
        questions.Add(new Question(
            "绿色的消防疏散指示标志表示什么？",
            new string[] { "危险区域", "禁止通行", "安全出口方向", "灭火器位置" },
            2,
            "安全出口方向",
            "绿色在消防标识中表示安全、疏散，绿色标识通常指示安全出口和疏散通道方向。",
            DifficultyLevel.Easy
        ));

        // 9. 火灾预防
        questions.Add(new Question(
            "以下哪种行为容易引发火灾？",
            new string[] { "人走断电", "私拉乱接电线", "定期检查燃气", "清理楼道杂物" },
            1,
            "私拉乱接电线",
            "私拉乱接电线容易导致电线过载、短路，引发火灾。用电必须符合安全规范。",
            DifficultyLevel.Easy
        ));

        // 10. 浓烟逃生
        questions.Add(new Question(
            "逃生时遇到浓烟，应该怎么做？",
            new string[] { "用湿毛巾捂住口鼻", "屏住呼吸快速通过", "大声呼救", "原路返回" },
            0,
            "用湿毛巾捂住口鼻",
            "湿毛巾可以过滤部分有毒烟雾，保护呼吸道。同时应弯腰低姿，沿墙边迅速撤离。",
            DifficultyLevel.Medium
        ));

        // 11. 消防通道
        questions.Add(new Question(
            "消防通道被占用，以下说法正确的是？",
            new string[] { "临时停车可以占用", "可以堆放杂物", "任何时候都不能占用", "夜间可以占用" },
            2,
            "任何时候都不能占用",
            "消防通道是生命通道，任何时候都不能占用或堵塞，否则会延误救援时机。",
            DifficultyLevel.Easy
        ));

        // 12. 灭火器检查
        questions.Add(new Question(
            "干粉灭火器的压力表指针在哪个区域表示压力正常？",
            new string[] { "红色区域", "绿色区域", "黄色区域", "蓝色区域" },
            1,
            "绿色区域",
            "绿色区域表示压力正常，可以正常使用；红色表示压力不足；黄色表示压力过高。",
            DifficultyLevel.Medium
        ));

        // 13. 火灾预防 - 电器使用
        questions.Add(new Question(
            "下列哪种电器使用习惯容易引发火灾？",
            new string[] { "使用符合规格的插座", "长时间使用电热设备无人看管", "定期检查电器线路", "使用完电器后及时断电" },
            1,
            "长时间使用电热设备无人看管",
            "长时间使用电热设备无人看管容易导致设备过热，引发火灾。使用电热设备时应有人在场，避免长时间连续使用。",
            DifficultyLevel.Medium
        ));

        // 14. 火灾预防 - 吸烟
        questions.Add(new Question(
            "在室内吸烟后，正确的处理方式是？",
            new string[] { "将烟头扔进垃圾桶", "将烟头扔出窗外", "将烟头完全熄灭后再丢弃", "将烟头放在烟灰缸里不管" },
            2,
            "将烟头完全熄灭后再丢弃",
            "烟头的温度很高，容易引发火灾。必须将烟头完全熄灭后再丢弃到专门的烟灰缸中。",
            DifficultyLevel.Easy
        ));

        // 15. 火灾预防 - 燃气使用
        questions.Add(new Question(
            "发现燃气泄漏时，下列做法正确的是？",
            new string[] { "立即打开电灯检查", "立即关闭燃气阀门", "立即使用明火检查泄漏点", "立即打开抽油烟机" },
            1,
            "立即关闭燃气阀门",
            "燃气泄漏时应立即关闭阀门，打开门窗通风，不要使用任何电器或明火，以免引发爆炸。",
            DifficultyLevel.Medium
        ));

        // 16. 灭火器使用 - 种类选择
        questions.Add(new Question(
            "扑救电器火灾应使用哪种灭火器？",
            new string[] { "泡沫灭火器", "干粉灭火器", "水基灭火器", "二氧化碳灭火器" },
            3,
            "二氧化碳灭火器",
            "二氧化碳灭火器适用于扑救电器火灾，不会导电，不会损坏电器设备。",
            DifficultyLevel.Hard
        ));

        // 17. 灭火器使用 - 操作步骤
        questions.Add(new Question(
            "使用灭火器的正确步骤是？",
            new string[] { "拔销→对准→按压→扫射", "对准→拔销→按压→扫射", "按压→拔销→对准→扫射", "拔销→按压→对准→扫射" },
            0,
            "拔销→对准→按压→扫射",
            "正确的灭火器使用步骤是：拔掉保险销，对准火焰根部，按下压把，左右扫射。",
            DifficultyLevel.Medium
        ));

        // 18. 逃生技巧 - 烟雾处理
        questions.Add(new Question(
            "火灾中遇到浓烟时，正确的做法是？",
            new string[] { "直立快速奔跑", "用湿毛巾捂住口鼻弯腰低姿前进", "躲在房间里等待救援", "乘坐电梯逃生" },
            1,
            "用湿毛巾捂住口鼻弯腰低姿前进",
            "浓烟比空气轻，会向上漂浮，贴近地面的空气相对清洁。用湿毛巾捂住口鼻可以过滤部分有毒气体。",
            DifficultyLevel.Easy
        ));

        // 19. 逃生技巧 - 楼梯选择
        questions.Add(new Question(
            "高层建筑发生火灾时，应该选择哪种方式逃生？",
            new string[] { "乘坐电梯", "走消防楼梯", "从窗户跳下", "躲在房间里" },
            1,
            "走消防楼梯",
            "火灾时电梯可能断电或成为烟囱通道，非常危险。应通过消防楼梯迅速撤离。",
            DifficultyLevel.Easy
        ));

        // 20. 逃生技巧 - 被困处理
        questions.Add(new Question(
            "如果被困在房间里无法逃生，正确的做法是？",
            new string[] { "打开门窗等待救援", "用湿布堵塞门缝", "从窗户跳下", "使用明火照明" },
            1,
            "用湿布堵塞门缝",
            "用湿布堵塞门缝可以防止烟雾进入，同时向窗外发出求救信号，等待救援。",
            DifficultyLevel.Medium
        ));

        // 21. 消防法规 - 消防通道
        questions.Add(new Question(
            "消防通道的宽度不应小于多少米？",
            new string[] { "1米", "1.5米", "2米", "3米" },
            2,
            "2米",
            "根据消防法规，消防通道的宽度不应小于2米，以确保消防车和人员能够顺利通过。",
            DifficultyLevel.Hard
        ));

        // 22. 消防法规 - 灭火器配置
        questions.Add(new Question(
            "一般场所每多少平方米应配置一具灭火器？",
            new string[] { "50平方米", "100平方米", "150平方米", "200平方米" },
            1,
            "100平方米",
            "根据消防法规，一般场所每100平方米应配置一具灭火器，且每个配置点不应少于2具。",
            DifficultyLevel.Hard
        ));

        // 23. 特殊场所防火 - 厨房
        questions.Add(new Question(
            "厨房油锅着火时，下列做法错误的是？",
            new string[] { "用锅盖盖住", "放入切好的蔬菜", "用水浇灭", "关闭燃气阀门" },
            2,
            "用水浇灭",
            "油锅着火不能用水浇灭，水会使油溅出扩大火势。正确的做法是用锅盖盖住或放入蔬菜。",
            DifficultyLevel.Medium
        ));

        // 24. 特殊场所防火 - 仓库
        questions.Add(new Question(
            "仓库内物品堆放的高度不应超过？",
            new string[] { "1米", "2米", "3米", "根据建筑高度确定" },
            3,
            "根据建筑高度确定",
            "仓库内物品堆放高度应根据建筑高度、消防设施等因素确定，一般不应超过仓库高度的2/3。",
            DifficultyLevel.Hard
        ));

        // 25. 消防设备维护 - 检查周期
        questions.Add(new Question(
            "灭火器的检查周期是？",
            new string[] { "每月一次", "每季度一次", "每半年一次", "每年一次" },
            0,
            "每月一次",
            "灭火器应每月检查一次，确保压力正常、配件完好、无腐蚀现象。",
            DifficultyLevel.Medium
        ));

        // 26. 消防设备维护 - 更换周期
        questions.Add(new Question(
            "干粉灭火器的更换周期是？",
            new string[] { "1年", "3年", "5年", "10年" },
            2,
            "5年",
            "干粉灭火器的更换周期一般为5年，超过使用年限的灭火器应及时更换。",
            DifficultyLevel.Hard
        ));

        // 27. 初期火灾扑救 - 扑救时机
        questions.Add(new Question(
            "发现初期火灾时，下列做法正确的是？",
            new string[] { "立即逃离现场", "立即报警并尝试扑救", "等待专业消防人员", "打开所有门窗" },
            1,
            "立即报警并尝试扑救",
            "初期火灾火势较小，及时扑救可以有效控制火灾蔓延。同时应立即拨打119报警。",
            DifficultyLevel.Medium
        ));

        // 28. 初期火灾扑救 - 火势判断
        questions.Add(new Question(
            "当火势较大无法控制时，应该？",
            new string[] { "继续尝试扑救", "立即撤离并报警", "等待他人帮助", "寻找灭火器" },
            1,
            "立即撤离并报警",
            "当火势较大无法控制时，应立即撤离到安全区域，并拨打119报警，等待专业消防人员扑救。",
            DifficultyLevel.Easy
        ));

        // 29. 火灾报警 - 报警内容
        questions.Add(new Question(
            "拨打119报警时，不需要说明的是？",
            new string[] { "火灾地点", "火势大小", "着火物质", "报警人姓名" },
            3,
            "报警人姓名",
            "拨打119报警时，应说明火灾地点、火势大小、着火物质等信息，报警人姓名可以选择是否提供。",
            DifficultyLevel.Easy
        ));

        // 30. 火灾报警 - 报警时间
        questions.Add(new Question(
            "发现火灾后，应该在多长时间内报警？",
            new string[] { "立即报警", "5分钟后报警", "10分钟后报警", "确认火势后报警" },
            0,
            "立即报警",
            "发现火灾后应立即报警，不要等待确认火势，早报警可以争取更多的救援时间。",
            DifficultyLevel.Easy
        ));

        // 31. 消防标识 - 含义
        questions.Add(new Question(
            "红色消防标识表示什么？",
            new string[] { "安全", "禁止", "警告", "指示" },
            1,
            "禁止",
            "红色在消防标识中表示禁止、停止，如禁止吸烟、禁止明火等。",
            DifficultyLevel.Easy
        ));

        // 32. 消防标识 - 疏散指示
        questions.Add(new Question(
            "疏散指示标志的箭头方向表示？",
            new string[] { "火灾方向", "安全出口方向", "灭火器位置", "楼梯位置" },
            1,
            "安全出口方向",
            "疏散指示标志的箭头方向指向最近的安全出口，帮助人员快速找到逃生路线。",
            DifficultyLevel.Easy
        ));

        // 33. 电气防火 - 线路检查
        questions.Add(new Question(
            "电气线路应多久检查一次？",
            new string[] { "每周一次", "每月一次", "每季度一次", "每年一次" },
            2,
            "每季度一次",
            "电气线路应每季度检查一次，确保线路无老化、破损现象，避免因线路问题引发火灾。",
            DifficultyLevel.Medium
        ));

        // 34. 电气防火 - 过载保护
        questions.Add(new Question(
            "家庭电路应安装什么保护装置？",
            new string[] { "断路器", "熔断器", "漏电保护器", "以上都是" },
            3,
            "以上都是",
            "家庭电路应安装断路器、熔断器和漏电保护器等保护装置，防止电路过载和漏电引发火灾。",
            DifficultyLevel.Medium
        ));

        // 35. 消防知识 - 燃烧三要素
        questions.Add(new Question(
            "燃烧的三要素不包括？",
            new string[] { "可燃物", "助燃物", "点火源", "二氧化碳" },
            3,
            "二氧化碳",
            "燃烧的三要素是可燃物、助燃物和点火源，缺少任何一个要素都无法燃烧。",
            DifficultyLevel.Hard
        ));

        // 36. 消防知识 - 火灾分类
        questions.Add(new Question(
            "A类火灾是指什么火灾？",
            new string[] { "液体火灾", "气体火灾", "固体物质火灾", "金属火灾" },
            2,
            "固体物质火灾",
            "A类火灾是指固体物质火灾，如木材、纸张、布料等燃烧引起的火灾。",
            DifficultyLevel.Hard
        ));

        // 37. 消防知识 - 烟气危害
        questions.Add(new Question(
            "火灾中最主要的危害是？",
            new string[] { "高温", "烟气", "火焰", "爆炸" },
            1,
            "烟气",
            "火灾中最主要的危害是烟气，烟气中含有有毒气体，会导致人员窒息死亡。",
            DifficultyLevel.Medium
        ));

        // 38. 消防知识 - 防火门
        questions.Add(new Question(
            "防火门的作用是？",
            new string[] { "防止火势蔓延", "防止烟雾扩散", "延缓火灾发展", "以上都是" },
            3,
            "以上都是",
            "防火门可以防止火势蔓延、烟雾扩散，延缓火灾发展，为人员疏散和消防救援争取时间。",
            DifficultyLevel.Medium
        ));

        // 39. 消防知识 - 消防栓
        questions.Add(new Question(
            "室外消防栓的颜色是？",
            new string[] { "红色", "绿色", "黄色", "蓝色" },
            0,
            "红色",
            "室外消防栓的颜色是红色，便于识别和使用。",
            DifficultyLevel.Easy
        ));

        // 40. 消防知识 - 自救方法
        questions.Add(new Question(
            "当身上着火时，正确的做法是？",
            new string[] { "奔跑呼救", "就地打滚", "用水浇灭", "用灭火器喷射" },
            1,
            "就地打滚",
            "当身上着火时，应就地打滚压灭火焰，或用厚重衣物覆盖灭火，不要奔跑，以免火势扩大。",
            DifficultyLevel.Easy
        ));
    }

    // 选项被点击
    void OnOptionSelected(int optionIndex)
    {
        if (hasAnswered) return;

        hasAnswered = true;
        isCountingDown = false; // 停止倒计时

        Question q = questions[currentQuestionIndex];
        bool isCorrect = (optionIndex == q.correctIndex);

        answerResults[currentQuestionIndex] = isCorrect;
        if (isCorrect) correctCount++;

        ShowFeedback(isCorrect, q);
    }

    void ShowFeedback(bool isCorrect, Question q)
    {
        // 直接使用硬编码文本
        feedbackResultText.text = isCorrect ? "✅ 回答正确！消防安全意识+1" : "❌ 回答错误";
        feedbackAnswerText.text = $"正确答案：{q.correctAnswer}";
        feedbackExplanationText.text = $"📖 消防知识：{q.explanation}";

        // 播放音效
        PlaySound(isCorrect ? correctSound : wrongSound);

        // 播放粒子效果
        if (isCorrect && correctParticle != null)
        {
            correctParticle.Play();
        }
        else if (!isCorrect && wrongParticle != null)
        {
            wrongParticle.Play();
        }

        // 触发反馈面板动画
        if (feedbackAnimator != null)
        {
            feedbackAnimator.SetTrigger("ShowFeedback");
        }

        // 淡入反馈面板
        if (feedbackCanvasGroup != null)
        {
            StartCoroutine(FadeIn(feedbackCanvasGroup, 0.5f));
        }

        feedbackPanel.SetActive(true);
        SetButtonsInteractable(false);
    }

    System.Collections.IEnumerator FadeIn(CanvasGroup canvasGroup, float duration)
    {
        float startAlpha = canvasGroup.alpha;
        float time = 0f;

        while (time < duration)
        {
            time += Time.deltaTime;
            canvasGroup.alpha = Mathf.Lerp(startAlpha, 1f, time / duration);
            yield return null;
        }

        canvasGroup.alpha = 1f;
    }

    System.Collections.IEnumerator FadeOut(CanvasGroup canvasGroup, float duration)
    {
        float startAlpha = canvasGroup.alpha;
        float time = 0f;

        while (time < duration)
        {
            time += Time.deltaTime;
            canvasGroup.alpha = Mathf.Lerp(startAlpha, 0f, time / duration);
            yield return null;
        }

        canvasGroup.alpha = 0f;
    }

    void PlaySound(AudioClip clip)
    {
        if (audioSource != null && clip != null)
        {
            audioSource.clip = clip;
            audioSource.Play();
        }
    }

    void NextQuestion()
    {
        // 播放按钮点击音效
        PlaySound(buttonClickSound);

        feedbackPanel.SetActive(false);

        currentQuestionIndex++;

        if (currentQuestionIndex < questions.Count)
        {
            // 触发题目切换动画
            if (questionAnimator != null)
            {
                questionAnimator.SetTrigger("NextQuestion");
            }
            if (optionsAnimator != null)
            {
                optionsAnimator.SetTrigger("NextQuestion");
            }

            ShowQuestion(currentQuestionIndex);
        }
        else
        {
            ShowFinalResult();
            SaveQuizResult();
        }
    }

    void ShowQuestion(int index)
    {
        Question q = questions[index];
        questionText.text = q.question;

        for (int i = 0; i < optionTexts.Length; i++)
        {
            optionTexts[i].text = q.options[i];
        }

        progressText.text = $"第 {index + 1}/{questions.Count} 题";

        hasAnswered = false;
        SetButtonsInteractable(true);

        // 初始化倒计时
        InitializeCountdown(q.difficulty);
    }

    void InitializeCountdown(DifficultyLevel difficulty)
    {
        // 根据难度设置时间限制
        switch (difficulty)
        {
            case DifficultyLevel.Easy:
                currentTimeLeft = timeLimitEasy;
                break;
            case DifficultyLevel.Medium:
                currentTimeLeft = timeLimitMedium;
                break;
            case DifficultyLevel.Hard:
                currentTimeLeft = timeLimitHard;
                break;
        }

        isCountingDown = true;
        UpdateCountdownText();
    }

    void UpdateCountdownText()
    {
        if (countdownText != null)
        {
            int seconds = Mathf.CeilToInt(currentTimeLeft);
            countdownText.text = $"时间: {seconds}秒";

            // 根据剩余时间改变文本颜色
            if (currentTimeLeft <= 5f)
            {
                countdownText.color = Color.red;
            }
            else if (currentTimeLeft <= 10f)
            {
                countdownText.color = Color.yellow;
            }
            else
            {
                countdownText.color = Color.green;
            }
        }
    }

    void ShowFinalResult()
    {
        feedbackPanel.SetActive(false);

        if (correctCount >= requiredCorrect)
        {
            resultText.text = $"🎉 恭喜通过消防考核！🎉\n\n✅ 答对：{correctCount}题\n❌ 答错：{questions.Count - correctCount}题\n\n🏆 获得【消防卫士】称号！\n\n你已经成为一名合格的消防安全员了！";
            Debug.Log("通关成功！获得消防卫士称号");
            // 播放通关音效
            PlaySound(levelUpSound);
            // 播放通关粒子效果
            if (passParticle != null)
            {
                passParticle.Play();
            }
        }
        else
        {
            resultText.text = $"❌ 消防考核未通过\n\n✅ 答对：{correctCount}题\n🎯 需要答对{requiredCorrect}题才能通关\n\n💪 请重新挑战，学习消防知识！";
        }

        resultPanel.SetActive(true);
    }

    void SetButtonsInteractable(bool interactable)
    {
        foreach (Button btn in optionButtons)
        {
            btn.interactable = interactable;
        }
    }

    void Update()
    {
        // 测试专用：按Q键自动选择正确答案
        if (Input.GetKeyDown(KeyCode.Q))
        {
            AutoSelectCorrect();
        }

        // 倒计时逻辑
        if (isCountingDown && !hasAnswered)
        {
            currentTimeLeft -= Time.deltaTime;
            UpdateCountdownText();

            if (currentTimeLeft <= 0f)
            {
                // 时间到，自动选择错误答案
                TimeUp();
            }
        }
    }

    void TimeUp()
    {
        if (hasAnswered) return;

        hasAnswered = true;
        isCountingDown = false;

        // 播放时间到音效
        PlaySound(timeUpSound);

        Question q = questions[currentQuestionIndex];
        bool isCorrect = false; // 时间到视为答错

        answerResults[currentQuestionIndex] = isCorrect;

        ShowFeedback(isCorrect, q);
    }

    void AutoSelectCorrect()
    {
        if (hasAnswered) return;

        Question q = questions[currentQuestionIndex];
        OnOptionSelected(q.correctIndex);
        Debug.Log("【测试模式】自动选择了正确答案：" + q.options[q.correctIndex]);
    }

    void ShuffleQuestions()
    {
        for (int i = 0; i < questions.Count; i++)
        {
            int randomIndex = UnityEngine.Random.Range(i, questions.Count);
            Question temp = questions[i];
            questions[i] = questions[randomIndex];
            questions[randomIndex] = temp;
        }
    }

    void SaveQuizResult()
    {
        // 检查是否有当前登录用户
        if (string.IsNullOrEmpty(Script_Login.currentUserName))
        {
            Debug.Log("没有登录用户，无法保存答题结果");
            return;
        }

        try
        {
            SqlAccess sql = new SqlAccess();
            
            // 计算本次答题分数（满分100分）
            float score = (float)correctCount / questions.Count * 100;
            float correctRate = (float)correctCount / questions.Count * 100;
            
            // 检查info表是否有quiz相关字段
            DataSet ds = sql.Select("info");
            if (ds != null && ds.Tables[0] != null)
            {
                DataTable table = ds.Tables[0];
                bool hasQuizFields = table.Columns.Contains("quiz_count") && 
                                   table.Columns.Contains("correct_count") && 
                                   table.Columns.Contains("correct_rate");
                
                if (!hasQuizFields)
                {
                    Debug.LogWarning("info表缺少答题相关字段，请先运行数据库更新脚本");
                    sql.Close();
                    return;
                }
            }
            
            // 查询用户当前的答题记录
            ds = sql.Select("info");
            if (ds != null && ds.Tables[0] != null)
            {
                DataTable table = ds.Tables[0];
                foreach (DataRow row in table.Rows)
                {
                    if (row["username"].ToString() == Script_Login.currentUserName)
                    {
                        // 获取当前值
                        int currentQuizCount = row["quiz_count"] != DBNull.Value ? int.Parse(row["quiz_count"].ToString()) : 0;
                        int currentCorrectCount = row["correct_count"] != DBNull.Value ? int.Parse(row["correct_count"].ToString()) : 0;
                        int currentMaxScore = row["max_score"] != DBNull.Value ? int.Parse(row["max_score"].ToString()) : 0;
                        
                        // 更新值
                        currentQuizCount++;
                        currentCorrectCount += correctCount;
                        float overallCorrectRate = (float)currentCorrectCount / (currentQuizCount * questions.Count) * 100;
                        
                        // 更新最高分（只记录最高分）
                        if (score > currentMaxScore)
                        {
                            currentMaxScore = (int)score;
                        }
                        
                        // 更新数据库（包含最高分）
                        sql.UpdateInto("info",
                            new string[] { "quiz_count", "correct_count", "correct_rate", "max_score" },
                            new string[] { currentQuizCount.ToString(), currentCorrectCount.ToString(), overallCorrectRate.ToString("F2"), currentMaxScore.ToString() },
                            "username",
                            $"'{Script_Login.currentUserName}'");

                        // 同时插入排行榜记录（排除自增ID字段）
                        string[] leaderboardCols = new string[] { "username", "score", "correct_count", "total_questions", "correct_rate", "difficulty", "completed_at" };
                        string[] leaderboardValues = new string[] {
                            Script_Login.currentUserName,
                            ((int)score).ToString(),
                            correctCount.ToString(),
                            questions.Count.ToString(),
                            correctRate.ToString("F2"),
                            "2",
                            System.DateTime.Now.ToString("yyyy-MM-dd HH:mm:ss")
                        };
                        sql.InsertInto("leaderboard", leaderboardCols, leaderboardValues);

                        Debug.Log($"答题结果已保存：用户 {Script_Login.currentUserName}，本次得分 {score:F0}分，最高分 {currentMaxScore}分");
                        break;
                    }
                }
            }
            
            sql.Close();
        }
        catch (System.Exception e)
        {
            Debug.LogError("保存答题结果失败：" + e.Message);
        }
    }

    public void RestartQuiz()
    {
        currentQuestionIndex = 0;
        correctCount = 0;
        answerResults = new bool[questions.Count];
        hasAnswered = false;

        ShuffleQuestions();

        feedbackPanel.SetActive(false);
        resultPanel.SetActive(false);

        ShowQuestion(0);
    }

    void OnBackButtonClick()
    {
        Debug.Log("返回按钮被点击");
        UnityEngine.SceneManagement.SceneManager.LoadScene(1);
    }
}

[System.Serializable]
public enum DifficultyLevel
{
    Easy = 1,
    Medium = 2,
    Hard = 3
}

[System.Serializable]
public class Question
{
    public string question;
    public string[] options;
    public int correctIndex;
    public string correctAnswer;
    public string explanation;
    public DifficultyLevel difficulty;

    public Question(string q, string[] opts, int correct, string answer, string exp, DifficultyLevel diff = DifficultyLevel.Medium)
    {
        question = q;
        options = opts;
        correctIndex = correct;
        correctAnswer = answer;
        explanation = exp;
        difficulty = diff;
    }
}