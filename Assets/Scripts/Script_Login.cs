using System.Collections;
using System.Collections.Generic;
using System.Data;
using System.IO;
using UnityEngine;
using UnityEngine.SceneManagement;
using UnityEngine.UI;

public class Script_Login : MonoBehaviour
{
    string txt_ID;
    string txt_Psw;
    Text txt_info;
    public GameObject Marking;
    public GameObject _Login;
    string idinfo;
    public GameObject Text;
    public GameObject Local;

    public static string currentUserName = ""; // 改为static

    void Start()
    {
        txt_info = GameObject.Find("Txt_Info").GetComponent<Text>();
    }

    public void Login()
    {
        txt_ID = GameObject.Find("IptF_ID/Text").GetComponent<Text>().text;
        txt_Psw = GameObject.Find("IptF_Psw/Text").GetComponent<Text>().text;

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

        if (Check_Login(txt_ID, txt_Psw))
        {
            txt_info.text = "登录成功";
            currentUserName = txt_ID;
            SceneManager.LoadScene(1);
        }
        else
        {
            txt_info.text = "账号或密码错误";
        }
    }

    bool Check_Login(string id, string psw)
    {
        SqlAccess sql = new SqlAccess();
        DataSet ds = sql.Select("info"); // 使用Select方法查询所有数据
        if (ds != null)
        {
            DataTable table = ds.Tables[0];
            foreach (DataRow row in table.Rows)
            {
                string user_id = row[0].ToString(); // id字段
                string user_psw = row[1].ToString(); // password字段

                if (id == user_id && psw == user_psw)
                {
                    sql.Close();
                    return true;
                }
            }
        }
        sql.Close();
        return false;
    }
}