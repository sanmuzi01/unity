using System.Collections;
using System.Collections.Generic;
using UnityEngine;

public class MHQSmokeCollision : MonoBehaviour
{
    bool isCollision = false;
    // Start is called before the first frame update
    void Start()
    {
        
    }
    private void OnParticleCollision(GameObject other)
    {
        if (other.name== "MieHuoQiSmoke"&&!isCollision)
        {
            ModelController.instance.MHQSource();
            isCollision = true;
        }
    }
    // Update is called once per frame
    void Update()
    {
        
    }
}
