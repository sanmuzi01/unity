using System.Collections;
using System.Collections.Generic;
using UnityEngine;
using UnityEngine.SceneManagement;

public class Script_JumpScence : MonoBehaviour {
    public GameObject Regist;
    public GameObject Login;

    // Use this for initialization
    void Start () {
		
	}
	
	// Update is called once per frame
	void Update () {
		
	}

    public void OpenRegistUI()
    {
        Regist.SetActive(true);
        Login.SetActive(false);
    }

    public void OpenLoginUI()
    {
        Regist.SetActive(false);
        Login.SetActive(true);
    }
}
