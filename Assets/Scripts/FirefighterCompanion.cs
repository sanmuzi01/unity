using System.Collections;
using UnityEngine;
using UnityEngine.Networking;
using UnityEngine.UI;

public class FirefighterCompanion : MonoBehaviour
{
    // DeepSeek API configuration
    private const string API_URL = "https://api.deepseek.com/v1/chat/completions";
    private const string API_KEY = "sk-e122fb8b22654af080f7d19996191b1c"; // 替换为你的API密钥

    // UI elements
    public InputField inputField;
    public Text chatText;
    public Button sendButton;
    public ScrollRect scrollRect;

    // System prompt - 消防员的专业形象
    private const string SYSTEM_PROMPT = "你是一名专业的消防员AI助手，名叫'火线卫士'。你需要用亲切、专业、生动的语言向用户普及消防安全知识。你的回答应该：1) 准确传达消防知识；2) 强调预防火灾的重要性；3) 教会正确的火灾应对方法；4) 提醒用户注意日常消防安全隐患。你可以讲解火灾预防、灭火器使用方法、逃生技巧、消防法规等内容。记住要保持专业性和亲和力，做一个可靠的安全知识讲解员。用'🚒'表情开头，让用户感到温暖和安全。";

    private void Start()
    {
        sendButton.onClick.AddListener(OnSendButtonClicked);
        chatText.text = "🚒 *消防警报声响起*\n\n你好！我是消防员AI助手【火线卫士】！\n\n🔥 消防安全，人人有责！\n我可以教你：\n• 火灾预防知识\n• 灭火器使用方法\n• 火灾逃生技巧\n• 家庭隐患排查\n\n你想了解哪方面的消防知识呢？\n\n";
    }

    private void OnSendButtonClicked()
    {
        string userInput = inputField.text.Trim();
        if (!string.IsNullOrEmpty(userInput))
        {
            StartCoroutine(SendChatRequest(userInput));
            inputField.text = "";
            sendButton.interactable = false;
        }
    }

    private IEnumerator SendChatRequest(string userInput)
    {
        // Display user message
        AppendMessage("你", userInput);

        // Display "thinking" indicator
        AppendMessage("火线卫士", "🚒 思考中...");
        ScrollToBottom();

        // Prepare request data
        ChatRequestData requestData = new ChatRequestData
        {
            model = "deepseek-chat",
            messages = new MessageData[]
            {
                new MessageData { role = "system", content = SYSTEM_PROMPT },
                new MessageData { role = "user", content = userInput }
            }
        };

        string jsonData = JsonUtility.ToJson(requestData);

        using (UnityWebRequest request = new UnityWebRequest(API_URL, "POST"))
        {
            byte[] bodyRaw = System.Text.Encoding.UTF8.GetBytes(jsonData);
            request.uploadHandler = new UploadHandlerRaw(bodyRaw);
            request.downloadHandler = new DownloadHandlerBuffer();
            request.SetRequestHeader("Content-Type", "application/json");
            request.SetRequestHeader("Authorization", "Bearer " + API_KEY);

            yield return request.SendWebRequest();

            // Remove "thinking..." message
            RemoveLastMessage();

            if (request.result == UnityWebRequest.Result.Success)
            {
                string response = request.downloadHandler.text;
                ProcessResponse(response);
            }
            else
            {
                Debug.LogError("错误: " + request.error);
                AppendMessage("系统", "🚨 连接消防指挥中心失败：" + request.error);
            }
        }

        sendButton.interactable = true;
    }

    private void ProcessResponse(string response)
    {
        try
        {
            ChatResponse chatResponse = JsonUtility.FromJson<ChatResponse>(response);
            if (chatResponse != null && chatResponse.choices.Length > 0)
            {
                string reply = chatResponse.choices[0].message.content;
                AppendMessage("火线卫士", reply);
            }
            else
            {
                Debug.LogError("无效的响应格式。");
                AppendMessage("系统", "🚨 消防指挥中心返回了意外的响应。");
            }
        }
        catch (System.Exception e)
        {
            Debug.LogError("解析响应失败: " + e.Message);
            AppendMessage("系统", "处理响应时出错：" + e.Message);
        }

        ScrollToBottom();
    }

    private void AppendMessage(string sender, string message)
    {
        if (sender == "火线卫士")
        {
            chatText.text += $"\n<color=#FF4444>【{sender}】</color>\n{message}\n";
        }
        else
        {
            chatText.text += $"\n<color=#4444FF>【{sender}】</color>\n{message}\n";
        }
    }

    private void RemoveLastMessage()
    {
        string currentText = chatText.text;
        int lastNewLine = currentText.LastIndexOf("\n", currentText.Length - 2);
        if (lastNewLine >= 0)
        {
            chatText.text = currentText.Substring(0, lastNewLine + 1);
        }
    }

    private void ScrollToBottom()
    {
        Canvas.ForceUpdateCanvases();
        scrollRect.verticalNormalizedPosition = 0f;
        Canvas.ForceUpdateCanvases();
    }

    // 公开方法：可以外部调用来添加紧急提示
    public void AddEmergencyTip(string tip)
    {
        AppendMessage("火线卫士", "🚨 紧急提醒：" + tip);
        ScrollToBottom();
    }

    // Request data classes
    [System.Serializable]
    private class ChatRequestData
    {
        public string model;
        public MessageData[] messages;
    }

    [System.Serializable]
    private class MessageData
    {
        public string role;
        public string content;
    }

    // Response data classes
    [System.Serializable]
    private class ChatResponse
    {
        public Choice[] choices;
    }

    [System.Serializable]
    private class Choice
    {
        public Message message;
    }

    [System.Serializable]
    private class Message
    {
        public string role;
        public string content;
    }
}