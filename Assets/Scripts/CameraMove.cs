using System.Collections;
using System.Collections.Generic;
using UnityEngine;

public class CameraMove : MonoBehaviour
{
    Transform mark;
    Vector3[] poss;
    int roadPoints;
    int curentIndex;
    // Start is called before the first frame update
    void Start()
    {
        mark = GameObject.Find("PositionMarker").transform;
        roadPoints = GameObject.Find("Positions").transform.childCount;
        poss = new Vector3[roadPoints];
        for (int i = 0; i < roadPoints; i++)//路点坐标存储
        {
            poss[i] = GameObject.Find("Positions").transform.GetChild(i).position;
        }
        ResetPos();
    }
    public void ResetPos()
    {
        curentIndex = 0;
        Teleport();
    }
    public void Teleport()
    {
        transform.position = poss[curentIndex] + Vector3.up * 1.5f;
        if (curentIndex==0)
        {
            ShowMark(1);
        }
        else if(curentIndex==1)
        {
            ShowMark(2);
        }
        else if (curentIndex == 2)
        {
            ShowMark(3);
        }
        else if (curentIndex == 3)
        {
            ShowMark(4);
        }
        else if (curentIndex == 4)
        {
            ShowMark(5);
        }
        else if (curentIndex == 5)
        {
            ShowMark(6);
        }
        else if (curentIndex == 6)
        {
            ShowMark(7);
        }
    }
    public void ShowMark(int index)
    {
        if (index >= roadPoints) return;
        mark.position = poss[index] + Vector3.up * 0.05f;
        curentIndex = index;
    }

    // Update is called once per frame
    void Update()
    {
        if (Input.GetMouseButton(1))
        {
            transform.Rotate(-Input.GetAxis("Mouse Y") * 2, Input.GetAxis("Mouse X") * 2, 0);
            transform.eulerAngles = new Vector3(transform.eulerAngles.x,transform.eulerAngles.y, 0);
        }
        Ray ray = Camera.main.ScreenPointToRay(Input.mousePosition);
        RaycastHit hit;
        if (Physics.Raycast(ray,out hit)&&Input.GetMouseButtonDown(0))
        {
            if (hit.collider.name=="PositionMarker")
            {
                Teleport();
            }
        }
        mark.GetChild(0).LookAt(transform);
    }
}
