using System.Collections;
using System.Collections.Generic;
using UnityEngine;

public class RayController : MonoBehaviour
{
    public static bool isRotate = true;
    bool isHand = false;
    // Start is called before the first frame update
    void Start()
    {
        
    }

    // Update is called once per frame
    void Update()
    {
        Ray ray = Camera.main.ScreenPointToRay(Input.mousePosition);
        RaycastHit hit;
        if (Physics.Raycast(ray,out hit))
        {

            if (hit.collider.name== "PositionMarker")
            {
                ModelController.instance.ChangeMarkScale(true);
            }
            else
            {
                ModelController.instance.ChangeMarkScale(false);
            }
            if (Input.GetMouseButtonDown(0))
            {
                if (hit.collider.name.Contains("ConfirmButton"))
                {
                    UIView.instance.GetButtonIndex(hit.collider.name);
                }
                if (hit.collider.name=="PositionMarker")
                {
                    ModelController.instance.Teleport();
                }
                if (hit.collider.name=="Brake")
                {
                    AudioManager.instance.PlayEffectAudio(2);
                    ModelController.instance.CloseOffBrake();
                }
                if (hit.collider.name.Contains("ChoseButton"))
                {
                    UIView.instance.CloseButtonIndex(hit.collider.name);
                }
                if (hit.collider.name== "LouDao-49")
                {
                    ModelController.instance.HitJL();
                }
                if (hit.collider.name== "WaterTap")
                {
                    ModelController.instance.OpenWaterTap();
                }
                if (hit.collider.name == "Towel")
                {
                    ModelController.instance.PickUpTowel ();
                }
                if (hit.collider.name== "loidao_dong_03")
                {
                    ModelController.instance.HitMHQ();
                }
                if (hit.collider.name== "body002")
                {
                    ModelController.instance.PickUpMHQ();
                    isHand = true;
                }
                if (hit.collider.name== "OkButton")
                {
                    ModelController.instance.GoToLouTi();
                }
            }
        }
        else
        {
            ModelController.instance.ChangeMarkScale(false);
        }
        if (Input.GetMouseButton(1)&&isRotate)
        {
            transform.Rotate(-Input.GetAxis("Mouse Y") * 2, Input.GetAxis("Mouse X") * 2, 0);
            transform.eulerAngles = new Vector3(transform.eulerAngles.x, transform.eulerAngles.y, 0);
        }
        if (Input.GetMouseButton(2)&&isHand)
        {
            ModelController.instance.EnableMHQSmoke(true);
        }
        else
        {
            ModelController.instance.EnableMHQSmoke(false);
        }
    }
}
