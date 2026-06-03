using System;
using System.Collections;
using System.Collections.Generic;
using System.Data;
using System.IO;
using UnityEngine;
using UnityEngine.UI;

public class Script_Regist : MonoBehaviour
{
    string txt_ID;
    string txt_Psw;
    string txt_Psw_2;
    bool b_IfLoginSuccess;
    Text txt_info;
    StreamWriter sw;

    void Start()
    {
        txt_info = GameObject.Find("Txt_Info").GetComponent<Text>();

        // 检查并修改info表结构，添加距离和金币字段
        CheckAndUpdateInfoTable();
    }

    void CheckAndUpdateInfoTable()
    {
        try
        {
            SqlAccess sql = new SqlAccess();

            // 获取表结构
            DataSet ds = sql.Select("info");

            if (ds != null)
            {
                DataTable table = ds.Tables[0];

                // 检查是否有score字段
                bool hasScore = table.Columns.Contains("score");
                // 检查是否有distance字段
                bool hasDistance = table.Columns.Contains("distance");

                // 如果没有这些字段，需要在MySQL中手动添加
                if (!hasScore || !hasDistance)
                {
                    Debug.LogWarning("请手动在MySQL的info表中添加以下字段：");
                    if (!hasScore)
                        Debug.LogWarning("ALTER TABLE info ADD COLUMN score INT DEFAULT 0;");
                    if (!hasDistance)
                        Debug.LogWarning("ALTER TABLE info ADD COLUMN distance FLOAT DEFAULT 0;");
                }
            }

            sql.Close();
        }
        catch (Exception e)
        {
            Debug.LogError("检查数据表失败: " + e.Message);
        }
    }

    public void Regist()
    {
        txt_ID = GameObject.Find("IptF_ID/Text").GetComponent<Text>().text;
        txt_Psw = GameObject.Find("IptF_Psw/Text").GetComponent<Text>().text;
        txt_Psw_2 = GameObject.Find("IptF_Psw_2/Text").GetComponent<Text>().text;

        if (txt_ID == "")
        {
            txt_info.text = "请输入账号";
            return;
        }
        if (txt_Psw == "")
        {
            txt_info.text = "请输入密码";
            return;
        }
        if (txt_Psw_2 == "")
        {
            txt_info.text = "请输入密码";
            return;
        }

        if (txt_Psw != txt_Psw_2)
        {
            txt_info.text = "两次输入的密码不一致";
        }
        else
        {
            if (CheckID(txt_ID) == false)
            {
                txt_info.text = "已存在相同账号";
            }
            else
            {
                txt_info.text = "注册成功";
                WriteUserInfo(txt_ID, txt_Psw);
            }
        }
    }

    void WriteUserInfo(string id, string psw)
    {
        try
        {
            SqlAccess sql = new SqlAccess();
            // 插入用户信息
            sql.InsertInto("info", new string[] { "username", "password" }, new string[] { id, psw });
            sql.Close();
        }
        catch (Exception e)
        {
            Debug.LogError("写入用户信息失败: " + e.Message);
        }
    }

    bool CheckID(string id)
    {
        SqlAccess sql = new SqlAccess();
        DataSet ds = sql.Select("info");
        if (ds != null)
        {
            DataTable table = ds.Tables[0];
            foreach (DataRow row in table.Rows)
            {
                string user_id = row[0].ToString(); // id字段
                if (id == user_id)
                {
                    sql.Close();
                    return false;
                }
            }
        }
        sql.Close();
        return true;
    }
}