using System.Collections;
using System.Collections.Generic;
using UnityEngine;
using UnityEngine.UI;

public class UIView : MonoBehaviour
{
    public static UIView instance;
    List<GameObject> panels = new List<GameObject>();
    List<GameObject> headPanels = new List<GameObject>();
    GameObject brakeArrow;
    GameObject handArrow;
    GameObject redHand;
    GameObject grayHand;
    private void Awake()
    {
        instance = this;
    }
    // Start is called before the first frame update
    void OnEnable()
    {
        for (int i = 0; i < 20; i++)
        {
            panels.Add(transform.GetChild(i).gameObject);
            panels[i].SetActive(false);
        }
        for (int i = 0; i < 3; i++)
        {
            headPanels.Add(FindObjectOfType<RayController>().transform.GetChild(0).GetChild(i).gameObject);
        }
        brakeArrow = transform.Find("BrakeArrow").gameObject;
        redHand = transform.Find("PanelRedHand").gameObject;
        grayHand = transform.Find("PanelGrayHand").gameObject;
        handArrow = transform.Find("HandArrow").gameObject;
    }
    public void ResetBackDoorPos()
    {
        panels[5].transform.localPosition = new Vector3(panels[5].transform.localPosition.x, panels[5].transform.localPosition.y, -1375);
        grayHand.transform.localPosition = new Vector3(grayHand.transform.localPosition.x, grayHand.transform.localPosition.y, -1420);
    }
    public void ShowHandArrow(bool isShow)
    {
        handArrow.SetActive(isShow);
    }
    public void ShowRedHand(bool isShow)
    {
        redHand.SetActive(isShow);
    }
    public void ShowGrayHand(bool isShow)
    {
        grayHand.SetActive(isShow);
    }
    public void ShowBrakeArrow(bool isShow)
    {
        brakeArrow.SetActive(isShow);
    }
    public void ShowPanel(int index,bool isShow)
    {
        panels[index].SetActive(isShow);
    }
    public void ShowHeadPanel(int index, bool isShow)
    {
        headPanels[index].SetActive(isShow);
    }
    public void GetButtonIndex(string buttonName)
    {
        int index = int.Parse(buttonName.Substring(buttonName.Length - 1));
        if (index==8)
        {
            ModelController.instance.GoToClassroom();
            //ModelController.instance.GoToLouDao();
        }
        if (index==1)
        {
            ShowPanel(1, false);
            ShowPanel(2,true);
        }
        if (index==3)//选择错误
        {
            ShowPanel(3, false);
            ShowPanel(2, true);
        }
        if (index==6)//门温过高，往后门逃生
        {
            ShowPanel(6, false);
            ModelController.instance.ShowMark(9);
        }
        if (index==7)
        {
            ModelController.instance.GoToLouDao();
            ShowPanel(7, false);
        }
        if (index==9)
        {
            UnityEngine.SceneManagement.SceneManager.LoadScene(1);
        }
    }
    public void CloseButtonIndex(string buttonName)
    {
        int index = int.Parse(buttonName.Substring(buttonName.Length - 1));
        ShowPanel(2, false);
        if (index==1)//拨打119
        {
            AudioManager.instance.PlayVoiceAudio(18);
            AudioManager.instance.CloseBGMAudio(1);
            ShowPanel(4, true);
            ModelController.instance.ShowMark(7);
        }
        else
        {
            AudioManager.instance.PlayVoiceAudio(4);
            ShowPanel(3, true);
        }
    }
    // Update is called once per frame
    void Update()
    {
        
    }
}
