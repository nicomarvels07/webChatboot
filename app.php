<?php
// chatbot_uud45.php
session_start();

// Konfigurasi API
$apiKey = "AIzaSyAZFmHEbXY4DprgdJzisDPRqt_iAW63Ac0";
$modelName = "gemini-2.0-flash-exp";
$apiUrl = "https://generativelanguage.googleapis.com/v1beta/models/{$modelName}:generateContent?key={$apiKey}";

// Inisialisasi riwayat chat
if (!isset($_SESSION['chat_history'])) {
    $_SESSION['chat_history'] = [];
}

// Proses permintaan AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    if ($_POST['action'] === 'send_message') {
        $userMessage = trim($_POST['message']);
        
        if (empty($userMessage)) {
            echo json_encode(['error' => 'Pesan tidak boleh kosong']);
            exit;
        }
        
        // Simpan pesan user ke riwayat
        $_SESSION['chat_history'][] = [
            'role' => 'user',
            'message' => $userMessage,
            'time' => date('H:i')
        ];
        
        // Buat prompt dengan konteks UUD 45
        $systemPrompt = "Anda adalah asisten AI yang ahli dalam Undang-Undang Dasar 1945 (UUD 45) Indonesia. Tugas Anda adalah menjawab pertanyaan tentang UUD 45 dengan akurat, jelas, dan informatif. Berikan penjelasan yang mudah dipahami dan sertakan pasal-pasal yang relevan jika diperlukan. Jika pertanyaan di luar topik UUD 45, arahkan kembali ke topik UUD 45.";
        
        $fullPrompt = $systemPrompt . "\n\nPertanyaan: " . $userMessage;
        
        // Siapkan data untuk API
        $data = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $fullPrompt]
                    ]
                ]
            ],
            'generationConfig' => [
                'temperature' => 0.7,
                'maxOutputTokens' => 1000
            ]
        ];
        
        // Kirim request ke Gemini API
        $ch = curl_init($apiUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json'
        ]);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200) {
            $result = json_decode($response, true);
            
            if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
                $botResponse = $result['candidates'][0]['content']['parts'][0]['text'];
                
                // Simpan respons bot ke riwayat
                $_SESSION['chat_history'][] = [
                    'role' => 'bot',
                    'message' => $botResponse,
                    'time' => date('H:i')
                ];
                
                echo json_encode([
                    'success' => true,
                    'message' => $botResponse,
                    'time' => date('H:i')
                ]);
            } else {
                echo json_encode(['error' => 'Format respons tidak valid']);
            }
        } else {
            echo json_encode(['error' => 'Gagal menghubungi API. Kode: ' . $httpCode]);
        }
        exit;
    }
    
    if ($_POST['action'] === 'clear_history') {
        $_SESSION['chat_history'] = [];
        echo json_encode(['success' => true]);
        exit;
    }
}

// Ambil riwayat chat
$chatHistory = $_SESSION['chat_history'] ?? [];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Portal UUD 45 - Chatbot Assistant</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f093fb 100%);
            background-size: 400% 400%;
            animation: gradientShift 15s ease infinite;
            min-height: 100vh;
            padding: 20px;
        }
        
        @keyframes gradientShift {
            0% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
            100% { background-position: 0% 50%; }
        }
        
        .main-content {
            max-width: 1200px;
            margin: 0 auto;
            padding: 40px 20px;
        }
        
        .hero {
            text-align: center;
            color: white;
            margin-bottom: 50px;
        }
        
        .hero h1 {
            font-size: 48px;
            margin-bottom: 20px;
            text-shadow: 2px 2px 4px rgba(0,0,0,0.2);
        }
        
        .hero p {
            font-size: 20px;
            opacity: 0.9;
        }
        
        .info-section {
            background: white;
            border-radius: 20px;
            padding: 40px;
            margin-bottom: 30px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        
        .info-section h2 {
            color: #667eea;
            margin-bottom: 20px;
            font-size: 28px;
        }
        
        .info-section p {
            line-height: 1.8;
            color: #555;
            margin-bottom: 15px;
        }
        
        /* Chat Widget Styles */
        .chat-widget {
            position: fixed;
            bottom: 30px;
            right: 30px;
            z-index: 9999;
        }
        
        .chat-button {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            cursor: pointer;
            box-shadow: 0 4px 20px rgba(102, 126, 234, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
            transition: all 0.3s ease;
            position: relative;
        }
        
        .chat-button:hover {
            transform: scale(1.1);
            box-shadow: 0 6px 30px rgba(102, 126, 234, 0.7);
        }
        
        .chat-button.active {
            background: #e74c3c;
        }
        
        .notification-badge {
            position: absolute;
            top: -5px;
            right: -5px;
            background: #e74c3c;
            color: white;
            width: 20px;
            height: 20px;
            border-radius: 50%;
            font-size: 12px;
            font-weight: bold;
            display: none;
            align-items: center;
            justify-content: center;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.1); }
        }
        
        .chat-window {
            position: fixed;
            bottom: 100px;
            right: 30px;
            width: 380px;
            height: 550px;
            background: white;
            border-radius: 20px;
            box-shadow: 0 10px 50px rgba(0,0,0,0.3);
            display: none;
            flex-direction: column;
            overflow: hidden;
            animation: slideUp 0.3s ease;
        }
        
        @keyframes slideUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .chat-window.active {
            display: flex;
        }
        
        .chat-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .chat-avatar {
            width: 45px;
            height: 45px;
            border-radius: 50%;
            background: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            flex-shrink: 0;
        }
        
        .chat-info {
            flex: 1;
        }
        
        .chat-info h3 {
            font-size: 16px;
            margin-bottom: 3px;
        }
        
        .chat-info p {
            font-size: 12px;
            opacity: 0.9;
        }
        
        .close-chat {
            background: rgba(255,255,255,0.2);
            border: none;
            color: white;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.3s;
        }
        
        .close-chat:hover {
            background: rgba(255,255,255,0.3);
        }
        
        .chat-body {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            background: #f8f9fa;
        }
        
        .welcome-screen {
            text-align: center;
            padding: 30px 20px;
        }
        
        .welcome-screen h2 {
            color: #667eea;
            margin-bottom: 10px;
            font-size: 20px;
        }
        
        .welcome-screen p {
            color: #6c757d;
            font-size: 14px;
            margin-bottom: 20px;
        }
        
        .quick-questions {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-top: 15px;
        }
        
        .quick-btn {
            background: white;
            border: 2px solid #667eea;
            color: #667eea;
            padding: 10px 15px;
            border-radius: 10px;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.3s;
            text-align: left;
        }
        
        .quick-btn:hover {
            background: #667eea;
            color: white;
        }
        
        .message {
            margin-bottom: 15px;
            display: flex;
            animation: slideIn 0.3s ease;
        }
        
        @keyframes slideIn {
            from {
                opacity: 0;
                transform: translateY(10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .message.user {
            justify-content: flex-end;
        }
        
        .message-content {
            max-width: 75%;
            padding: 10px 14px;
            border-radius: 15px;
            word-wrap: break-word;
            font-size: 14px;
            line-height: 1.5;
        }
        
        .message.user .message-content {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-bottom-right-radius: 5px;
        }
        
        .message.bot .message-content {
            background: white;
            color: #333;
            border: 1px solid #e0e0e0;
            border-bottom-left-radius: 5px;
            box-shadow: 0 2px 5px rgba(0,0,0,0.05);
        }
        
        .message-time {
            font-size: 10px;
            opacity: 0.7;
            margin-top: 5px;
        }
        
        .typing-indicator {
            display: none;
            padding: 10px 14px;
            background: white;
            border-radius: 15px;
            border-bottom-left-radius: 5px;
            width: fit-content;
        }
        
        .typing-indicator.active {
            display: block;
        }
        
        .typing-dots {
            display: flex;
            gap: 4px;
        }
        
        .typing-dots span {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #667eea;
            animation: bounce 1.4s infinite ease-in-out;
        }
        
        .typing-dots span:nth-child(1) {
            animation-delay: -0.32s;
        }
        
        .typing-dots span:nth-child(2) {
            animation-delay: -0.16s;
        }
        
        @keyframes bounce {
            0%, 80%, 100% {
                transform: scale(0);
            }
            40% {
                transform: scale(1);
            }
        }
        
        .chat-footer {
            padding: 15px;
            background: white;
            border-top: 1px solid #e0e0e0;
        }
        
        .input-wrapper {
            display: flex;
            gap: 10px;
            align-items: center;
        }
        
        #messageInput {
            flex: 1;
            padding: 10px 15px;
            border: 2px solid #e0e0e0;
            border-radius: 25px;
            font-size: 14px;
            outline: none;
            transition: border-color 0.3s;
        }
        
        #messageInput:focus {
            border-color: #667eea;
        }
        
        .send-btn {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border: none;
            color: white;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            transition: all 0.3s;
        }
        
        .send-btn:hover {
            transform: scale(1.1);
        }
        
        .send-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        .chat-actions {
            display: flex;
            justify-content: center;
            padding: 10px;
            border-top: 1px solid #f0f0f0;
        }
        
        .clear-btn {
            background: #f8f9fa;
            border: none;
            color: #6c757d;
            padding: 8px 15px;
            border-radius: 15px;
            cursor: pointer;
            font-size: 12px;
            transition: all 0.3s;
        }
        
        .clear-btn:hover {
            background: #e9ecef;
        }
        
        @media (max-width: 768px) {
            .chat-window {
                width: calc(100vw - 40px);
                height: calc(100vh - 140px);
                right: 20px;
                bottom: 100px;
            }
            
            .chat-widget {
                right: 20px;
                bottom: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="main-content">
        <div class="hero">
            <h1>🏛️ Portal UUD 1945</h1>
            <p>Pelajari dan Pahami Undang-Undang Dasar Negara Republik Indonesia</p>
        </div>
        
        <div class="info-section">
            <h2>Tentang UUD 1945</h2>
            <p>Undang-Undang Dasar Negara Republik Indonesia Tahun 1945, atau disingkat UUD 1945 atau UUD '45, adalah hukum dasar tertulis (basic law), konstitusi pemerintahan negara Republik Indonesia saat ini.</p>
            <p>UUD 1945 disahkan sebagai undang-undang dasar negara oleh PPKI pada tanggal 18 Agustus 1945. Sejak tanggal 27 Desember 1949, di Indonesia berlaku Konstitusi RIS, dan sejak tanggal 17 Agustus 1950 di Indonesia berlaku UUDS 1950.</p>
        </div>
    </div>
    
    <!-- Chat Widget -->
    <div class="chat-widget">
        <button class="chat-button" onclick="toggleChat()" id="chatBtn">
            <span id="chatIcon">💬</span>
            <div class="notification-badge" id="notifBadge">1</div>
        </button>
        
        <div class="chat-window" id="chatWindow">
            <div class="chat-header">
                <div class="chat-avatar">🤖</div>
                <div class="chat-info">
                    <h3>Asisten UUD 45</h3>
                    <p>Online - Siap membantu Anda</p>
                </div>
                <button class="close-chat" onclick="toggleChat()">×</button>
            </div>
            
            <div class="chat-body" id="chatBody">
                <?php if (empty($chatHistory)): ?>
                    <div class="welcome-screen">
                        <h2>Halo! 👋</h2>
                        <p>Saya adalah asisten virtual UUD 1945. Ada yang bisa saya bantu?</p>
                        
                        <div class="quick-questions">
                            <button class="quick-btn" onclick="sendQuickMessage('Apa isi pembukaan UUD 1945?')">
                                📜 Apa isi pembukaan UUD 1945?
                            </button>
                            <button class="quick-btn" onclick="sendQuickMessage('Jelaskan tentang Pasal 28 UUD 1945')">
                                ⚖️ Jelaskan Pasal 28 (HAM)
                            </button>
                            <button class="quick-btn" onclick="sendQuickMessage('Apa saja amandemen UUD 1945?')">
                                📋 Apa saja amandemen UUD 1945?
                            </button>
                            <button class="quick-btn" onclick="sendQuickMessage('Bagaimana sistem pemerintahan Indonesia?')">
                                🏛️ Sistem pemerintahan Indonesia
                            </button>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($chatHistory as $chat): ?>
                        <div class="message <?php echo $chat['role']; ?>">
                            <div class="message-content">
                                <?php echo nl2br(htmlspecialchars($chat['message'])); ?>
                                <div class="message-time"><?php echo $chat['time']; ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
                
                <div class="typing-indicator" id="typingIndicator">
                    <div class="typing-dots">
                        <span></span>
                        <span></span>
                        <span></span>
                    </div>
                </div>
            </div>
            
            <div class="chat-actions">
                <button class="clear-btn" onclick="clearHistory()">🗑️ Hapus Riwayat Chat</button>
            </div>
            
            <div class="chat-footer">
                <div class="input-wrapper">
                    <input 
                        type="text" 
                        id="messageInput" 
                        placeholder="Ketik pertanyaan Anda..." 
                        autocomplete="off"
                    >
                    <button class="send-btn" onclick="sendMessage()" id="sendBtn">
                        📤
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        const messageInput = document.getElementById('messageInput');
        const chatBody = document.getElementById('chatBody');
        const sendBtn = document.getElementById('sendBtn');
        const typingIndicator = document.getElementById('typingIndicator');
        const chatWindow = document.getElementById('chatWindow');
        const chatBtn = document.getElementById('chatBtn');
        const chatIcon = document.getElementById('chatIcon');
        const notifBadge = document.getElementById('notifBadge');

        function toggleChat() {
            chatWindow.classList.toggle('active');
            chatBtn.classList.toggle('active');
            
            if (chatWindow.classList.contains('active')) {
                chatIcon.textContent = '✖️';
                notifBadge.style.display = 'none';
                setTimeout(() => {
                    chatBody.scrollTop = chatBody.scrollHeight;
                    messageInput.focus();
                }, 100);
            } else {
                chatIcon.textContent = '💬';
            }
        }

        // Enter untuk kirim pesan
        messageInput.addEventListener('keypress', function(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendMessage();
            }
        });

        function sendMessage() {
            const message = messageInput.value.trim();
            if (!message) return;

            addMessageToUI('user', message);
            messageInput.value = '';
            sendBtn.disabled = true;
            typingIndicator.classList.add('active');

            fetch('', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: `action=send_message&message=${encodeURIComponent(message)}`
            })
            .then(response => response.json())
            .then(data => {
                typingIndicator.classList.remove('active');
                sendBtn.disabled = false;
                
                if (data.success) {
                    addMessageToUI('bot', data.message, data.time);
                } else {
                    addMessageToUI('bot', '❌ Maaf, terjadi kesalahan: ' + (data.error || 'Tidak dapat memproses permintaan'));
                }
            })
            .catch(error => {
                typingIndicator.classList.remove('active');
                sendBtn.disabled = false;
                addMessageToUI('bot', '❌ Maaf, terjadi kesalahan koneksi. Silakan coba lagi.');
                console.error('Error:', error);
            });
        }

        function addMessageToUI(role, message, time = null) {
            const messageDiv = document.createElement('div');
            messageDiv.className = `message ${role}`;
            
            const currentTime = time || new Date().toLocaleTimeString('id-ID', { 
                hour: '2-digit', 
                minute: '2-digit' 
            });
            
            messageDiv.innerHTML = `
                <div class="message-content">
                    ${message.replace(/\n/g, '<br>')}
                    <div class="message-time">${currentTime}</div>
                </div>
            `;
            
            const welcomeScreen = chatBody.querySelector('.welcome-screen');
            if (welcomeScreen) {
                welcomeScreen.remove();
            }
            
            chatBody.insertBefore(messageDiv, typingIndicator);
            chatBody.scrollTop = chatBody.scrollHeight;
        }

        function sendQuickMessage(text) {
            messageInput.value = text;
            sendMessage();
        }

        function clearHistory() {
            if (!confirm('Yakin ingin menghapus semua riwayat chat?')) return;
            
            fetch('', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/x-www-form-urlencoded',
                },
                body: 'action=clear_history'
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                }
            });
        }

        // Auto scroll saat load
        window.addEventListener('load', function() {
            chatBody.scrollTop = chatBody.scrollHeight;
        });

        // Tampilkan notifikasi badge
        <?php if (!empty($chatHistory)): ?>
        notifBadge.style.display = 'flex';
        <?php endif; ?>
    </script>
</body>
</html>