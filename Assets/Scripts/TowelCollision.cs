using System.Collections;
using System.Collections.Generic;
using UnityEngine;

public class TowelCollision : MonoBehaviour
{
    float t = 0;
    bool isWet = false;
    // Start is called before the first frame update
    void Start()
    {

    }
    private void OnParticleCollision(GameObject other)
    {
        print(other.name);
        if (isWet)
        {
            t += Time.fixedDeltaTime;
            if (t >= 3)
            {

                isWet = false;
                MaterialEmission.Instance.CloseEmission(this.gameObject);
                ModelController.instance.GoToFace();
                print("Over");
            }
        }
    }
    public void GoToWater()
    {
        isWet = true;
    }

    // Update is called once per frame
    void Update()
    {

    }
}
