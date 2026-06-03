using System.Collections;
using System.Collections.Generic;
using UnityEngine;

public class AudioManager : MonoBehaviour
{
    public static AudioManager instance;
    List<AudioSource> listAudios = new List<AudioSource>();
    List<AudioClip> listVoiceAudios = new List<AudioClip>();
    List<AudioClip> listBGMAudios = new List<AudioClip>();
    List<AudioClip> listEffectAudios = new List<AudioClip>();
    private void Awake()
    {
        instance = this;
    }
    // Start is called before the first frame update
    void Start()
    {
        for (int i = 0; i < transform.childCount; i++)
        {
            listAudios.Add(transform.GetChild(i).GetComponent<AudioSource>());
        }
        for (int i = 0; i < 21; i++)
        {
            listVoiceAudios.Add(Resources.Load<AudioClip>("Audio/Voice" + i));
        }
        for (int i = 0; i < 6; i++)
        {
            listBGMAudios.Add(Resources.Load<AudioClip>("BGM/bgm" + i));
        }
        for (int i = 0; i < 5; i++)
        {
            listEffectAudios.Add(Resources.Load<AudioClip>("Effect/bgm" + i));
        }
    }
    public void PlayVoiceAudio(int index)
    {
        listAudios[0].clip = listVoiceAudios[index];
        listAudios[0].Play();
    }
    public void PlayEffectAudio(int index)
    {
        listAudios[1].clip = listEffectAudios[index];
        listAudios[1].Play();
    }
    public void PlayBGMAudio(int index)
    {
        listAudios[4].clip = listBGMAudios[index];
        listAudios[4].Play();
    }
    public void CloseBGMAudio(int index)
    {
        listAudios[4].clip = listBGMAudios[index];
        listAudios[4].Stop();
    }
    // Update is called once per frame
    void Update()
    {
        
    }
}
