<?php
session_start();
require '../../config/database.php';

if (!isset($_SESSION['user_type']) || $_SESSION['user_type'] !== 'doctor') {
    header('Location: ../../auth/login.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $receiver_id = $_POST['receiver_id'];
    $message = $_POST['message'];

    if (!empty($message)) {
        try {
            $pdo = getDBConnection();
            $stmt = $pdo->prepare("INSERT INTO chat_messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
            $stmt->execute([$_SESSION['user_id'], $receiver_id, $message]);
        } catch (PDOException $e) {
            $error = 'Error sending message: ' . $e->getMessage();
        }
    } else {
        $error = 'Message cannot be empty.';
    }
}

try {
    $pdo = getDBConnection();

    // Get patients who have sent messages to this doctor
    $stmt = $pdo->prepare("
        SELECT DISTINCT u.id, u.full_name, u.profile_picture
        FROM chat_messages m
        JOIN users u ON m.sender_id = u.id
        WHERE m.receiver_id = ? AND u.user_type = 'patient'
        ORDER BY u.full_name
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $patient_contacts = $stmt->fetchAll();

    // Get all patients for new conversations
    $stmt = $pdo->query("
        SELECT id, full_name, profile_picture FROM users
        WHERE user_type = 'patient' AND is_active = 1
        ORDER BY full_name
    ");
    $all_patients = $stmt->fetchAll();

    // Get chat messages for this doctor
    $stmt = $pdo->prepare("
        SELECT m.*, u.full_name as sender_name, u.user_type as sender_type
        FROM chat_messages m
        JOIN users u ON m.sender_id = u.id
        WHERE (m.sender_id = ? OR m.receiver_id = ?)
        ORDER BY m.created_at ASC
    ");
    $stmt->execute([$_SESSION['user_id'], $_SESSION['user_id']]);
    $messages = $stmt->fetchAll();

} catch (PDOException $e) {
    die('Database error: ' . $e->getMessage());
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat - MedsAssist</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../../assets/css/style.css" rel="stylesheet">
    <style>
        .contact-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-right: 15px;
            flex-shrink: 0;
        }
        .avatar-img {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            object-fit: cover;
        }
        .avatar-placeholder {
            width: 100%;
            height: 100%;
            border-radius: 50%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 20px;
        }
        .contact-item {
            display: flex;
            align-items: center;
            padding: 15px;
            border-bottom: 1px solid #eee;
            cursor: pointer;
            transition: background-color 0.2s;
        }
        .contact-item:hover {
            background-color: #f8f9fa;
        }
        .contact-info {
            flex: 1;
        }
        .contact-name {
            font-weight: 600;
            margin-bottom: 5px;
        }
        .contact-type {
            color: #6c757d;
            font-size: 14px;
        }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark bg-success">
    <div class="container">
        <a class="navbar-brand" href="../../dashboards/doctor_dashboard.php">
            <i class="fas fa-stethoscope"></i> MedsAssist
        </a>
        <div class="navbar-nav ms-auto">
            <span class="nav-link">Welcome, <?php echo $_SESSION['user_name']; ?></span>
            <a class="nav-link" href="../../auth/logout.php">Logout</a>
        </div>
    </div>
</nav>
<div class="chat-container">
    <div class="contacts-sidebar">
        <div class="contacts-header">
            <h5>Contacts</h5>
            <div class="search-box">
                <input type="text" class="search-input form-control" id="userSearchInput" placeholder="Search contacts...">
            </div>
        </div>
        <ul class="contacts-list" id="searchResults">
            <?php foreach ($patient_contacts as $contact): ?>
                <li class="contact-item" onclick="selectContact(<?php echo htmlspecialchars(json_encode($contact)); ?>)">
                    <div class="contact-avatar">
                        <?php if ($contact['profile_picture'] && file_exists('../../uploads/profile_pictures/' . $contact['profile_picture'])): ?>
                            <img src="../../uploads/profile_pictures/<?php echo htmlspecialchars($contact['profile_picture']); ?>" 
                                 alt="Profile" class="avatar-img">
                        <?php else: ?>
                            <div class="avatar-placeholder">
                                <?php echo strtoupper(substr($contact['full_name'], 0, 1)); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="contact-info">
                        <div class="contact-name">
                            <?php echo htmlspecialchars($contact['full_name']); ?>
                        </div>
                        <div class="contact-type">
                            Patient
                        </div>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    </div>
    <div class="chat-main">
        <div class="chat-header">
            <div id="chat-header-info">
                <h6>Select a contact to chat</h6>
            </div>
        </div>
        <div class="chat-messages" id="messageList">
            <p class="no-chat-selected">No conversation selected.</p>
        </div>
        <div class="message-input">
            <div class="input-group">
                <textarea class="form-control message-textarea" disabled id="messageInput" placeholder="Type a message..."></textarea>
                <button class="btn btn-success send-button" disabled id="sendButton">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
        </div>
    </div>
</div>
<script>
    let activeContactId = null;
    const searchInput = document.getElementById('userSearchInput');
    const searchResults = document.getElementById('searchResults');
    const messageList = document.getElementById('messageList');
    const messageInput = document.getElementById('messageInput');
    const sendButton = document.getElementById('sendButton');
    const chatHeaderInfo = document.getElementById('chat-header-info');

    searchInput.addEventListener('input', function() {
        const query = this.value;
        if (query.length > 2) {
            fetch(`../../api/search_users.php?query=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                    displayContacts(data);
                });
        }
    });

    function displayContacts(contacts) {
        searchResults.innerHTML = '';
        contacts.forEach(contact => {
            const contactItem = document.createElement('li');
            contactItem.classList.add('contact-item');
            contactItem.innerHTML = `
                <div class="contact-avatar">
                    ${contact.full_name.charAt(0)}
                </div>
                <div class="contact-info">
                    <div class="contact-name">
                        ${contact.full_name}
                    </div>
                    <div class="contact-type">
                        ${contact.user_type.charAt(0).toUpperCase() + contact.user_type.slice(1)}
                    </div>
                </div>
            `;
            contactItem.addEventListener('click', () => {
                selectContact(contact);
            });
            searchResults.appendChild(contactItem);
        });
    }

    function selectContact(contact) {
        activeContactId = contact.id;
        chatHeaderInfo.innerHTML = `
            <h6>Chat with ${contact.full_name}</h6>
        `;
        messageInput.disabled = false;
        sendButton.disabled = false;
        fetchMessages();
    }

    function fetchMessages() {
        fetch(`../../api/get_messages.php?contact_id=${activeContactId}`)
            .then(response => response.json())
            .then(data => {
                displayMessages(data.messages);
            });
    }

    function displayMessages(messages) {
        messageList.innerHTML = '';
        messages.forEach(msg => {
            const messageItem = document.createElement('div');
            messageItem.classList.add('message', msg.sender_id == activeContactId ? 'received' : 'sent');
            messageItem.innerHTML = `
                <div class="message-bubble">
                    ${msg.message}
                </div>
                <div class="message-time">
                    ${msg.created_at}
                </div>
            `;
            messageList.appendChild(messageItem);
        });
    }

    sendButton.addEventListener('click', function() {
        const message = messageInput.value;
        if (message.trim().length === 0) return;
        // API call to send message
        fetch('../../api/send_message.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json'
            },
            body: JSON.stringify({ receiver_id: activeContactId, message: message.trim() })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                messageInput.value = '';
                displayMessages([...data.message, data.message]);
            }
        });
    });
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
