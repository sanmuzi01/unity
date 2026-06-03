using UnityEngine;
using System;
using System.Data;

public class TestDatabaseConnection : MonoBehaviour
{
    void Start()
    {
        TestDatabaseConnectionAndLoadQuestions();
    }

    void TestDatabaseConnectionAndLoadQuestions()
    {
        Debug.Log("开始测试数据库连接...");
        
        try
        {
            // 测试数据库连接
            SqlAccess sql = new SqlAccess();
            Debug.Log("数据库连接成功！");

            // 测试查询题目
            DataSet ds = sql.Select("quiz_questions");
            
            if (ds != null && ds.Tables[0] != null && ds.Tables[0].Rows.Count > 0)
            {
                int questionCount = ds.Tables[0].Rows.Count;
                Debug.Log("成功从数据库加载题目：" + questionCount + " 道");

                // 显示前5道题目
                Debug.Log("前5道题目：");
                int displayCount = Mathf.Min(5, questionCount);
                for (int i = 0; i < displayCount; i++)
                {
                    DataRow row = ds.Tables[0].Rows[i];
                    string questionText = row["question_text"].ToString();
                    string correctAnswer = row["correct_answer"].ToString();
                    int difficulty = Convert.ToInt32(row["difficulty"]);
                    string category = row["category"].ToString();

                    Debug.Log($"ID: {row["id"]}, 题目: {questionText.Substring(0, Mathf.Min(50, questionText.Length))}..., 答案: {correctAnswer}, 难度: {difficulty}, 分类: {category}");
                }
            }
            else
            {
                Debug.Log("数据库中没有题目，请先添加题目");
            }

            sql.Close();
            Debug.Log("数据库连接测试完成");
        }
        catch (Exception e)
        {
            Debug.LogError("数据库连接测试失败：" + e.Message);
        }
    }
}