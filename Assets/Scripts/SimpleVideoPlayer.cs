using UnityEngine;
using UnityEngine.UI;
using UnityEngine.Video;

public class SimpleVideoPlayer : MonoBehaviour
{
    // 直接在 Inspector 中拖拽赋值
    public VideoPlayer videoPlayer;          // 场景中已有的 VideoPlayer 组件
    public VideoClip[] videoClips;           // 视频列表
    public Button playPauseButton;           // 播放/暂停按钮
    public Button prevButton;                // 上一个按钮
    public Button nextButton;                // 下一个按钮

    private int currentIndex = 0;
    private bool isPlaying = true;

    void Start()
    {
        // 播放第一个视频
        SetVideo(currentIndex);

        // 绑定按钮事件
        playPauseButton.onClick.AddListener(TogglePlayPause);
        prevButton.onClick.AddListener(PlayPrevVideo);
        nextButton.onClick.AddListener(PlayNextVideo);

        // 设置按钮初始文字
        SetButtonText("暂停");
    }

    void Update()
    {
       
    }

    void SetVideo(int index)
    {
        currentIndex = (index + videoClips.Length) % videoClips.Length;
        videoPlayer.clip = videoClips[currentIndex];
        videoPlayer.Play();
        isPlaying = true;
        SetButtonText("暂停");
    }

    public void PlayNextVideo()
    {
        SetVideo(currentIndex + 1);
    }

    public void PlayPrevVideo()
    {
        SetVideo(currentIndex - 1);
    }

    public void TogglePlayPause()
    {
        if (isPlaying)
        {
            videoPlayer.Pause();
            SetButtonText("播放");
        }
        else
        {
            videoPlayer.Play();
            SetButtonText("暂停");
        }
        isPlaying = !isPlaying;
    }

    void SetButtonText(string text)
    {
        Text btnText = playPauseButton.GetComponentInChildren<Text>();
        if (btnText != null)
        {
            btnText.text = text;
        }
    }
}