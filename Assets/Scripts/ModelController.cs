using System.Collections;
using System.Collections.Generic;
using UnityEngine;

public class ModelController : MonoBehaviour
{
    Vector3[] poss;
    int pointCount;
    Transform mark;
    GameObject player;
    int currentIndex;
    GameObject louDao;
    GameObject classroom;
    GameObject classroomSmoke;
    GameObject brake;
    GameObject classroomLight;
    GameObject JL;
    GameObject sLT;
    GameObject waterPs;//水龙头流水
    GameObject towel;
    GameObject DT;
    GameObject door;
    GameObject boom;
    bool isFirst = true;
    GameObject MHQParent;
    GameObject MHQ;
    GameObject MHQSmoke;
    GameObject rightHand;
    GameObject leftHand;
    Vector3 pos;
    Vector3 eu;
    GameObject fire;
    public static ModelController instance;
    private void Awake()
    {
        instance = this;
    }
    // Start is called before the first frame update
    void Start()
    {
        pointCount = GameObject.Find("Positions").transform.childCount;
        poss = new Vector3[pointCount];
        for (int i = 0; i < GameObject.Find("Positions").transform.childCount; i++)
        {
            poss[i] = GameObject.Find("Positions").transform.GetChild(i).position;
        }
        mark = GameObject.Find("PositionMarker").transform;
        player = FindObjectOfType<RayController>().gameObject;
        louDao = transform.GetChild(0).gameObject;
        fire = louDao.transform.GetChild(2).GetChild(0).GetChild(2).gameObject;
        MHQParent = louDao.transform.GetChild(0).Find("miehuoqi_dh_01").gameObject;
        MHQ = MHQParent.transform.GetChild(2).gameObject;
        pos = MHQ.transform.localPosition;
        eu = MHQ.transform.localEulerAngles;
        MHQSmoke = MHQ.transform.GetChild(1).gameObject;
        leftHand = MHQParent.transform.GetChild(0).gameObject;
        rightHand = MHQParent.transform.GetChild(1).gameObject;

        JL = louDao.transform.GetChild(0).Find("LouDao-49").gameObject;
        DT = JL.transform.parent.Find("elevatorOpen").gameObject;
        door = DT.transform.parent.Find("door break").gameObject;
        sLT = louDao.transform.GetChild(0).Find("ShuiLongTou").gameObject;
        waterPs = louDao.transform.GetChild(2).GetChild(1).gameObject;
        boom = waterPs.transform.parent.GetChild(3).gameObject;
        towel = sLT.transform.parent.Find("Towel").gameObject;

        classroom = transform.GetChild(1).gameObject;
        classroomLight = classroom.transform.GetChild(1).gameObject;
        classroomSmoke = classroom.transform.GetChild(0).gameObject;
        brake = classroom.transform.GetChild(2).Find("Brake").gameObject;
        InitState();
    }
    public void InitState()//开始初始化状态
    {
        AudioManager.instance.PlayVoiceAudio(11);
        currentIndex = 0;//楼道开始`
        Teleport();
        louDao.SetActive(true);
        classroom.SetActive(false);
        UIView.instance.ShowPanel(17, true);
    }
    public void GoToClassroom()
    {
        currentIndex = 1;//移到教室门口
        Teleport();
        louDao.SetActive(false);
        classroom.SetActive(true);
        UIView.instance.ShowPanel(17, false);
    }
    public void GoToLouDao()
    {
        AudioManager.instance.PlayVoiceAudio(8);
        currentIndex = 11;//移到楼道警铃处
        louDao.SetActive(true);
        classroom.SetActive(false);
        UIView.instance.ShowPanel(17, false);
        Teleport();
    }
    public void GoToLouTi()
    {
        UIView.instance.ShowPanel(16, false);
        currentIndex = 26;
        Teleport();
    }
    public void Teleport()
    {
        if (currentIndex!=19&&currentIndex!=22)
        {
             player.transform.position = poss[currentIndex] + Vector3.up * 1.5f;
        }
        if (currentIndex==1)//教室门口
        {
            AudioManager.instance.PlayVoiceAudio(0);
            ShowMark(2);
        }
        else if (currentIndex==2)//门口和座位之间
        {
            ShowMark(3);
        }
        else if (currentIndex==3)//座位处
        {
            Invoke("WaitForFire", 3);
        }
        else if (currentIndex==4)//座位和电闸之间
        {
            UIView.instance.ShowPanel(0,true);
            ShowMark(5);
        }
        else if (currentIndex==5)//电闸前
        {
            UIView.instance.ShowPanel(0, false);
            UIView.instance.ShowBrakeArrow(true);
            MaterialEmission.Instance.OpenEmission(brake);
        }
        else if (currentIndex==6)//打电话
        {
            AudioManager.instance.PlayVoiceAudio(3);
            UIView.instance.ShowPanel(1, true);
        }
        else if (currentIndex==7)//打电话和前门中间位置
        {
            UIView.instance.ShowPanel(4, false);
            ShowMark(8);
        }
        else if (currentIndex==8)//前门位置，测试门温
        {
            AudioManager.instance.PlayVoiceAudio(5);
            UIView.instance.ShowPanel(5, true);
            Invoke("EnableGrayHand", 2);
        }
        else if (currentIndex==9)
        {
            ShowMark(10);
        }
        else if (currentIndex==10)//后门位置
        {
            UIView.instance.ResetBackDoorPos();
            UIView.instance.ShowPanel(5, true);
            Invoke("BackGrayHand", 2);
        }
        else if (currentIndex==11)//警铃前
        {
            UIView.instance.ShowPanel(8, true);
            MaterialEmission.Instance.OpenEmission(JL);
            player.transform.LookAt(JL.transform);
            JL.GetComponent<MeshCollider>().enabled = true;
        }
        else if (currentIndex==12)//警铃和水池中间位置
        {
            ShowMark(13);
        }
        else if (currentIndex==13)//进入水池前的位置
        {
            AudioManager.instance.PlayVoiceAudio(9);
            UIView.instance.ShowPanel(9, true);
            ShowMark(14);
        }
        else if (currentIndex==14)//洗手池内
        {
            AudioManager.instance.CloseBGMAudio(3);
            AudioManager.instance.PlayVoiceAudio(10);
            UIView.instance.ShowPanel(9, false);
            UIView.instance.ShowPanel(10, true);
            MaterialEmission.Instance.OpenEmission(sLT.transform.GetChild(0).GetChild(0).gameObject);
        }
        else if (currentIndex==15)//离开洗手池
        {
            ShowMark(16);
            AudioManager.instance.CloseBGMAudio(4);
        }
        else if (currentIndex==16)//洗手池和电梯之间的点1
        {
            AudioManager.instance.PlayVoiceAudio(12);
            AudioManager.instance.PlayBGMAudio(0);
            UIView.instance.ShowPanel(11, true);
            ShowMark(17);
        }
        else if (currentIndex==17)//洗手池和电梯之间的点2
        {
            AudioManager.instance.PlayVoiceAudio(13);
            UIView.instance.ShowPanel(11, false);
            UIView.instance.ShowPanel(12, true);
            ShowMark(18);
        }
        else if (currentIndex==18)//电梯门口
        {
            UIView.instance.ShowPanel(12, false);
            Invoke("WaitDING", 2);
        }
        else if (currentIndex==19)//电梯内
        {
            AudioManager.instance.PlayVoiceAudio(15);
            UIView.instance.ShowPanel(14, true);
            ShowMark(20);
        }
        else if (currentIndex==20)//离开电梯
        {
            ShowMark(21);
            UIView.instance.ShowPanel(14, false);
        }
        else if (currentIndex==21)//实验室前门
        {
            ShowMark(22);
        }
        else if (currentIndex==22)//实验室后门
        {
            if (isFirst)
            {
                mark.gameObject.SetActive(false);
                AudioManager.instance.PlayEffectAudio(1);
                door.GetComponent<Animation>().Play();
                boom.SetActive(true);
                Invoke("DoorBoom", 2);
            }
            else
            {
                player.transform.position = poss[currentIndex] + Vector3.up * 1.5f;
                UIView.instance.ShowPanel(13, false);
                ShowMark(23);
            }
        }
        else if (currentIndex==23)//灭火器前点
        {
            UIView.instance.ShowPanel(15, true);
            ShowMark(24);
        }
        else if (currentIndex==24)//灭火器位置
        {
            AudioManager.instance.PlayVoiceAudio(16);
            MaterialEmission.Instance.OpenEmission(MHQ);
            UIView.instance.ShowPanel(15, false);
        }
        else if (currentIndex==25)//楼道的最后一个点
        {
            UIView.instance.ShowPanel(16, true);
        }
        else if (currentIndex==26)//楼梯出发点
        {
            AudioManager.instance.PlayVoiceAudio(17);
            UIView.instance.ShowPanel(18, true);
            UIView.instance.ShowPanel(16, false);
            ShowMark(27);
        }
        else if (currentIndex==27)//拐角第一个点
        {
            AudioManager.instance.PlayBGMAudio(5);
            UIView.instance.ShowPanel(18, false);
            ShowMark(28);
        }
        else if (currentIndex==28)//拐角第二个点
        {
            ShowMark(29);
        }
        else if (currentIndex==29)//逃生点
        {
            AudioManager.instance.PlayVoiceAudio(20);
            UIView.instance.ShowPanel(19, true);
        }
    }
    public void MHQSource()
    {
        AudioManager.instance.PlayEffectAudio(3);
        Invoke("FireSmallOver", 2);
    }
    public void FireSmallOver()
    {
        fire.GetComponent<Animation>().Play();
        Invoke("ResetMHQ", 5);
    }
    
    public void ResetMHQ()
    {
        AudioManager.instance.CloseBGMAudio(0);
        MHQ.transform.parent = MHQParent.transform;
        MHQ.transform.localPosition = pos;
        MHQ.transform.localEulerAngles = eu;
        ShowMark(25);
    }
    public void EnableMHQSmoke(bool isOpen)
    {
        MHQSmoke.SetActive(isOpen);
    }
    public void PickUpMHQ()
    {
        MaterialEmission.Instance.CloseEmission(rightHand);
        rightHand.SetActive(false);
        leftHand.SetActive(false);
        UIView.instance.ShowHandArrow(false);
        MHQ.transform.parent = player.transform;
        MHQ.transform.localPosition = new Vector3(0.438f, -0.364f, 0.849f);
        MHQ.transform.localEulerAngles = new Vector3(-120.1f, -1.525f, 82);
        MHQSmoke.SetActive(true);
    }
    public void HitMHQ()
    {
        MaterialEmission.Instance.CloseEmission(MHQ);
        rightHand.SetActive(true);
        leftHand.SetActive(true);
        MHQParent.GetComponent<Animation>().Play();
        MHQ.GetComponent<BoxCollider>().enabled = false;
        Invoke("EnableRightHandEmission", 3);
    }
    public void EnableRightHandEmission()
    {
        MaterialEmission.Instance.OpenEmission(rightHand);
        UIView.instance.ShowHandArrow(true);
    }
    public void DoorBoom()
    {
        AudioManager.instance.PlayVoiceAudio(14);
        UIView.instance.ShowPanel(13, true);
        mark.gameObject.SetActive(true);
        ShowMark(22);
        isFirst = false;
    }
    public void WaitDING()
    {
        AudioManager.instance.PlayEffectAudio(0);
        Invoke("WaitDTOpen", 0.8f);
    }
    public void WaitDTOpen()
    {
        DT.GetComponent<Animation>().Play();
        ShowMark(19);
    }
    public void OpenWaterTap()
    {
        AudioManager.instance.PlayBGMAudio(4);
        MaterialEmission.Instance.CloseEmission(sLT.transform.GetChild(0).GetChild(0).gameObject);
        sLT.GetComponent<Animation>().Play();
        Invoke("EnableWaterPs", 0.6f);
    }
    public void EnableWaterPs()
    {
        waterPs.SetActive(true);
        MaterialEmission.Instance.OpenEmission(towel);
    }
    public void PickUpTowel()
    {
        towel.transform.GetChild(0).gameObject.SetActive(true);
        towel.GetComponent<Animation>().Play();
    }
    public void GoToFace()
    {
        RayController.isRotate = false;
        player.transform.eulerAngles = new Vector3(20, 0, 0);
        towel.transform.parent = player.transform;
        towel.GetComponent<Animation>().Play("TowelMoveToFace");
        Invoke("FaceOver", 6);
    }
    public void FaceOver()
    {
        AudioManager.instance.PlayVoiceAudio(19);
        UIView.instance.ShowPanel(10, false);
        ShowMark(15);
        RayController.isRotate = true;
    }
    public void HitJL()
    {
        UIView.instance.ShowPanel(8, false);
        AudioManager.instance.PlayBGMAudio(3);
        MaterialEmission.Instance.CloseEmission(JL);
        ShowMark(12);
        //JL.GetComponent<MeshCollider>().enabled = true;
    }
    public void BackGrayHand()
    {
        UIView.instance.ShowPanel(5, false);
        UIView.instance.ShowGrayHand(true);
        Invoke("DisableBackGray", 1.5f);
    }
    public void DisableBackGray()
    {
        AudioManager.instance.PlayVoiceAudio(7);
        UIView.instance.ShowGrayHand(false);
        UIView.instance.ShowPanel(7, true);
    }
    public void EnableGrayHand()
    {
        UIView.instance.ShowPanel(5, false);
        UIView.instance.ShowGrayHand(true);
        Invoke("DisableGrayHand", 1.5f);
    }
    public void DisableGrayHand()
    {
        UIView.instance.ShowGrayHand(false);
        UIView.instance.ShowRedHand(true);
        Invoke("DisableRedHand", 1.5f);
    }
    public void DisableRedHand()
    {
        AudioManager.instance.PlayVoiceAudio(6);
        UIView.instance.ShowRedHand(false);
        UIView.instance.ShowPanel(6,true);
    }
    //关闭电闸，影响灯关闭
    public void CloseOffBrake()
    {
        //AudioManager.instance.PlayBGMAudio(8);
        AudioManager.instance.PlayVoiceAudio(2);
        UIView.instance.ShowBrakeArrow(false);
        MaterialEmission.Instance.CloseEmission(brake);
        brake.GetComponent<Animation>().Play();//默认播放当前拖拽的动画
        Invoke("CloseLight", 1);
    }
    public void CloseLight()
    {
        for (int i = 0; i < 2; i++)
        {
            classroomLight.transform.GetChild(i).GetComponent<Light>().intensity = 0;
        }
        Invoke("OpenLight", 2);
    }
    public void OpenLight()
    {
        for (int i = 0; i < 2; i++)
        {
            classroomLight.transform.GetChild(i).GetComponent<Light>().intensity = 0.3f;
        }
        ShowMark(6);//打电话
    }
    public void WaitForFire()
    {
        AudioManager.instance.PlayVoiceAudio(1);
        AudioManager.instance.PlayBGMAudio(1);
        classroomSmoke.SetActive(true);
        UIView.instance.ShowHeadPanel(0, true);
        Invoke("FireTipsEnd", 2);
    }
    public void FireTipsEnd()
    {
        UIView.instance.ShowHeadPanel(0, false);
        ShowMark(4);
    }
    public void ShowMark(int index)
    {
        if (index>=pointCount)
        {
            return;
        }
        mark.position = poss[index] + Vector3.up * 0.05f;
        currentIndex = index;
    }
    public void ChangeMarkScale(bool isChange)
    {
        if (isChange) mark.localScale = Vector3.one * 0.8f;
        else mark.localScale = Vector3.one * 0.5f;
    }
    // Update is called once per frame
    void Update()
    {
        mark.GetChild(0).LookAt(player.transform);
    }
}
