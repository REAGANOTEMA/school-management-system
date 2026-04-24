<?php
require_once 'config/database.php';
require_once 'classes/Auth.php';
require_once 'classes/Student.php';
require_once 'classes/Message.php';

$database = new Database();
$auth = new Auth($database);
$student = new Student($database);
$message = new Message($database);

// Require authentication
$auth->requireAuth();
$auth->requireRole('student');

$current_user = $auth->getCurrentUser();
$student_info = $student->getStudentByUserId($current_user['user_id']);

if (!$student_info) {
    header('Location: login.php');
    exit();
}

// Handle message sending
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $receiver_id = $_POST['receiver_id'];
    $subject = $_POST['subject'];
    $message_content = $_POST['message'];
    
    $result = $message->sendMessage($current_user['user_id'], $receiver_id, $subject, $message_content);
    
    if ($result['success']) {
        $success_message = "Message sent successfully!";
    } else {
        $error_message = $result['message'];
    }
}

// Handle message actions
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    $message_id = $_GET['message_id'] ?? null;
    
    switch ($action) {
        case 'mark_read':
            if ($message_id) {
                $message->markAsRead($message_id, $current_user['user_id']);
            }
            break;
        case 'mark_all_read':
            $message->markAllAsRead($current_user['user_id']);
            header('Location: messages.php');
            exit();
            break;
        case 'delete':
            if ($message_id) {
                $message->deleteMessage($message_id, $current_user['user_id']);
            }
            header('Location: messages.php');
            exit();
            break;
    }
}

// Get message data
$messages = $message->getMessages($current_user['user_id']);
$message_threads = $message->getMessageThreads($current_user['user_id']);
$available_recipients = $message->getAvailableRecipients($current_user['user_id']);
$message_stats = $message->getMessageStats($current_user['user_id']);
$unread_count = $message->getUnreadCount($current_user['user_id']);

// Handle conversation view
$conversation = null;
$other_user_id = $_GET['conversation'] ?? null;
if ($other_user_id) {
    $conversation = $message->getConversation($current_user['user_id'], $other_user_id);
    // Mark messages as read
    foreach ($conversation as $msg) {
        if ($msg['receiver_id'] == $current_user['user_id'] && !$msg['is_read']) {
            $message->markAsRead($msg['id'], $current_user['user_id']);
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - Student Portal - ISNM</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --primary-color: #0a1628;
            --secondary-color: #FFD700;
            --accent-color: #1e3a5f;
            --success-color: #28a745;
            --warning-color: #ffc107;
            --danger-color: #dc3545;
            --text-light: #ffffff;
            --text-dark: #333333;
        }
        
        body {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            min-height: 100vh;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }
        
        .dashboard-container {
            background: rgba(255, 255, 255, 0.95);
            min-height: 100vh;
            backdrop-filter: blur(10px);
        }
        
        .sidebar {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            min-height: 100vh;
            color: var(--text-light);
            padding: 20px 0;
        }
        
        .sidebar-header {
            padding: 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            text-align: center;
        }
        
        .user-avatar {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            border: 3px solid var(--secondary-color);
            margin-bottom: 15px;
        }
        
        .sidebar-nav {
            padding: 20px 0;
        }
        
        .nav-item {
            margin-bottom: 5px;
        }
        
        .nav-link {
            color: var(--text-light);
            padding: 12px 20px;
            display: flex;
            align-items: center;
            text-decoration: none;
            transition: all 0.3s ease;
            border-radius: 0 25px 25px 0;
            margin-left: 10px;
        }
        
        .nav-link:hover, .nav-link.active {
            background: rgba(255, 215, 0, 0.2);
            color: var(--secondary-color);
            transform: translateX(5px);
        }
        
        .nav-link i {
            margin-right: 10px;
            width: 20px;
        }
        
        .main-content {
            padding: 30px;
        }
        
        .page-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            color: var(--text-light);
            padding: 30px;
            border-radius: 15px;
            margin-bottom: 30px;
        }
        
        .message-container {
            background: white;
            border-radius: 15px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }
        
        .message-list {
            height: 600px;
            overflow-y: auto;
        }
        
        .message-thread {
            padding: 15px;
            border-bottom: 1px solid #e9ecef;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .message-thread:hover {
            background: rgba(10, 22, 40, 0.05);
        }
        
        .message-thread.active {
            background: rgba(255, 215, 0, 0.1);
            border-left: 4px solid var(--secondary-color);
        }
        
        .message-thread.unread {
            background: rgba(10, 22, 40, 0.02);
            font-weight: 600;
        }
        
        .thread-avatar {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            color: white;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            margin-right: 15px;
        }
        
        .thread-info {
            flex: 1;
        }
        
        .thread-name {
            font-weight: 600;
            color: var(--primary-color);
            margin-bottom: 5px;
        }
        
        .thread-subject {
            color: #6c757d;
            font-size: 0.9rem;
            margin-bottom: 3px;
        }
        
        .thread-preview {
            color: #6c757d;
            font-size: 0.8rem;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        
        .thread-time {
            color: #6c757d;
            font-size: 0.8rem;
            text-align: right;
        }
        
        .unread-badge {
            background: var(--secondary-color);
            color: var(--primary-color);
            border-radius: 50%;
            width: 20px;
            height: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.7rem;
            font-weight: 600;
            margin-left: 10px;
        }
        
        .conversation-view {
            height: 600px;
            display: flex;
            flex-direction: column;
        }
        
        .conversation-header {
            padding: 20px;
            border-bottom: 1px solid #e9ecef;
            background: rgba(10, 22, 40, 0.05);
        }
        
        .conversation-messages {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            background: #f8f9fa;
        }
        
        .message-bubble {
            max-width: 70%;
            margin-bottom: 15px;
            padding: 12px 15px;
            border-radius: 15px;
            position: relative;
        }
        
        .message-bubble.sent {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            color: white;
            margin-left: auto;
        }
        
        .message-bubble.received {
            background: white;
            color: var(--text-dark);
            border: 1px solid #e9ecef;
        }
        
        .message-time {
            font-size: 0.7rem;
            opacity: 0.7;
            margin-top: 5px;
        }
        
        .message-compose {
            padding: 20px;
            border-top: 1px solid #e9ecef;
            background: white;
        }
        
        .compose-form {
            display: flex;
            gap: 10px;
        }
        
        .compose-input {
            flex: 1;
            border: 1px solid #e9ecef;
            border-radius: 25px;
            padding: 10px 20px;
            outline: none;
            transition: all 0.3s ease;
        }
        
        .compose-input:focus {
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 0.2rem rgba(255, 215, 0, 0.25);
        }
        
        .btn-primary-custom {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            color: white;
            border: none;
            border-radius: 25px;
            padding: 10px 20px;
            transition: all 0.3s ease;
        }
        
        .btn-primary-custom:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(10, 22, 40, 0.3);
        }
        
        .new-message-modal .modal-content {
            border-radius: 15px;
            border: none;
        }
        
        .modal-header {
            background: linear-gradient(135deg, var(--primary-color) 0%, var(--accent-color) 100%);
            color: white;
            border-radius: 15px 15px 0 0;
        }
        
        .form-control, .form-select {
            border-radius: 10px;
            border: 1px solid #e9ecef;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--secondary-color);
            box-shadow: 0 0 0 0.2rem rgba(255, 215, 0, 0.25);
        }
        
        .stats-card {
            background: white;
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }
        
        .stat-item {
            text-align: center;
            padding: 15px;
        }
        
        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 5px;
        }
        
        .stat-label {
            color: #6c757d;
            font-size: 0.9rem;
        }
        
        .alert-custom {
            border-radius: 10px;
            border: none;
            padding: 15px;
            margin-bottom: 20px;
        }
        
        .alert-success-custom {
            background: rgba(40, 167, 69, 0.1);
            color: var(--success-color);
            border-left: 4px solid var(--success-color);
        }
        
        .alert-danger-custom {
            background: rgba(220, 53, 69, 0.1);
            color: var(--danger-color);
            border-left: 4px solid var(--danger-color);
        }
        
        @media (max-width: 768px) {
            .sidebar {
                min-height: auto;
                padding: 15px 0;
            }
            
            .main-content {
                padding: 20px 15px;
            }
            
            .message-list {
                height: 400px;
            }
            
            .conversation-view {
                height: 500px;
            }
            
            .message-bubble {
                max-width: 85%;
            }
        }
    </style>
</head>
<body>
    <div class="container-fluid dashboard-container">
        <div class="row">
            <!-- Sidebar -->
            <div class="col-md-3 col-lg-2 sidebar">
                <div class="sidebar-header">
                    <img src="../images/school-logo.png" alt="School Logo" class="user-avatar">
                    <h5><?php echo htmlspecialchars($current_user['first_name'] . ' ' . $current_user['last_name']); ?></h5>
                    <p class="mb-0"><?php echo htmlspecialchars($student_info['student_number']); ?></p>
                    <small><?php echo htmlspecialchars($student_info['program']); ?></small>
                </div>
                
                <nav class="sidebar-nav">
                    <div class="nav-item">
                        <a href="dashboard.php" class="nav-link">
                            <i class="fas fa-tachometer-alt"></i>
                            Dashboard
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="fees.php" class="nav-link">
                            <i class="fas fa-money-bill-wave"></i>
                            Fees
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="transcript.php" class="nav-link">
                            <i class="fas fa-file-alt"></i>
                            Transcript
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="messages.php" class="nav-link active">
                            <i class="fas fa-envelope"></i>
                            Messages
                            <?php if ($unread_count > 0): ?>
                                <span class="unread-badge"><?php echo $unread_count; ?></span>
                            <?php endif; ?>
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="announcements.php" class="nav-link">
                            <i class="fas fa-bullhorn"></i>
                            Announcements
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="profile.php" class="nav-link">
                            <i class="fas fa-user"></i>
                            Profile
                        </a>
                    </div>
                    <div class="nav-item">
                        <a href="logout.php" class="nav-link">
                            <i class="fas fa-sign-out-alt"></i>
                            Logout
                        </a>
                    </div>
                </nav>
            </div>
            
            <!-- Main Content -->
            <div class="col-md-9 col-lg-10 main-content">
                <!-- Page Header -->
                <div class="page-header">
                    <div class="row align-items-center">
                        <div class="col-md-8">
                            <h1 class="mb-2">Messages</h1>
                            <p class="mb-0">Communicate with staff and administrators</p>
                        </div>
                        <div class="col-md-4 text-end">
                            <button class="btn btn-primary-custom" data-bs-toggle="modal" data-bs-target="#newMessageModal">
                                <i class="fas fa-plus me-2"></i>
                                New Message
                            </button>
                            <?php if ($unread_count > 0): ?>
                                <a href="messages.php?action=mark_all_read" class="btn btn-outline-primary btn-sm ms-2">
                                    Mark All Read
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <?php if (isset($success_message)): ?>
                    <div class="alert alert-success-custom alert-custom">
                        <i class="fas fa-check-circle me-2"></i>
                        <?php echo htmlspecialchars($success_message); ?>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($error_message)): ?>
                    <div class="alert alert-danger-custom alert-custom">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        <?php echo htmlspecialchars($error_message); ?>
                    </div>
                <?php endif; ?>
                
                <!-- Message Statistics -->
                <div class="stats-card">
                    <div class="row">
                        <div class="col-md-3">
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $message_stats['total_messages'] ?? 0; ?></div>
                                <div class="stat-label">Total Messages</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $message_stats['sent_messages'] ?? 0; ?></div>
                                <div class="stat-label">Sent</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $message_stats['received_messages'] ?? 0; ?></div>
                                <div class="stat-label">Received</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="stat-item">
                                <div class="stat-value"><?php echo $message_stats['unread_messages'] ?? 0; ?></div>
                                <div class="stat-label">Unread</div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Message Interface -->
                <div class="message-container">
                    <div class="row g-0">
                        <!-- Message List -->
                        <div class="col-md-4">
                            <div class="message-list">
                                <?php if (!empty($message_threads)): ?>
                                    <?php foreach ($message_threads as $thread): ?>
                                        <a href="messages.php?conversation=<?php echo $thread['other_user_id']; ?>" 
                                           class="message-thread <?php echo ($thread['other_user_id'] == $other_user_id) ? 'active' : ''; ?> <?php echo ($thread['unread_count'] > 0) ? 'unread' : ''; ?>">
                                            <div class="d-flex align-items-center">
                                                <div class="thread-avatar">
                                                    <?php echo strtoupper(substr($thread['other_user_name'], 0, 1)); ?>
                                                </div>
                                                <div class="thread-info">
                                                    <div class="thread-name">
                                                        <?php echo htmlspecialchars($thread['other_user_name']); ?>
                                                        <small class="text-muted">(<?php echo htmlspecialchars($message->getRoleDisplayName($thread['other_user_role'])); ?>)</small>
                                                    </div>
                                                    <div class="thread-subject"><?php echo htmlspecialchars($thread['subject']); ?></div>
                                                    <div class="thread-preview"><?php echo htmlspecialchars(substr($thread['message'], 0, 50)); ?></div>
                                                </div>
                                                <div>
                                                    <div class="thread-time"><?php echo date('M d', strtotime($thread['latest_message_time'])); ?></div>
                                                    <?php if ($thread['unread_count'] > 0): ?>
                                                        <div class="unread-badge"><?php echo $thread['unread_count']; ?></div>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </a>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <div class="text-center p-4">
                                        <i class="fas fa-envelope" style="font-size: 3rem; color: #6c757d; margin-bottom: 20px;"></i>
                                        <h5>No Messages</h5>
                                        <p class="text-muted">Start a conversation by sending a new message.</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <!-- Conversation View -->
                        <div class="col-md-8">
                            <?php if ($conversation): ?>
                                <div class="conversation-view">
                                    <div class="conversation-header">
                                        <div class="d-flex align-items-center">
                                            <div class="thread-avatar me-3">
                                                <?php echo strtoupper(substr($conversation[0]['sender_first_name'] == $current_user['first_name'] ? $conversation[0]['receiver_first_name'] : $conversation[0]['sender_first_name'], 0, 1)); ?>
                                            </div>
                                            <div>
                                                <h5 class="mb-0">
                                                    <?php echo htmlspecialchars($conversation[0]['sender_first_name'] == $current_user['first_name'] ? $conversation[0]['receiver_first_name'] . ' ' . $conversation[0]['receiver_last_name'] : $conversation[0]['sender_first_name'] . ' ' . $conversation[0]['sender_last_name']); ?>
                                                </h5>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($message->getRoleDisplayName($conversation[0]['sender_first_name'] == $current_user['first_name'] ? $conversation[0]['receiver_role'] : $conversation[0]['sender_role'])); ?>
                                                </small>
                                            </div>
                                        </div>
                                    </div>
                                    
                                    <div class="conversation-messages">
                                        <?php foreach ($conversation as $msg): ?>
                                            <div class="message-bubble <?php echo ($msg['sender_id'] == $current_user['user_id']) ? 'sent' : 'received'; ?>">
                                                <div><?php echo htmlspecialchars($msg['message']); ?></div>
                                                <div class="message-time">
                                                    <?php echo date('M d, H:i', strtotime($msg['created_at'])); ?>
                                                    <?php if ($msg['sender_id'] == $current_user['user_id'] && $msg['is_read']): ?>
                                                        <i class="fas fa-check-double ms-1"></i>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    
                                    <div class="message-compose">
                                        <form method="POST" action="messages.php?conversation=<?php echo $other_user_id; ?>" class="compose-form">
                                            <input type="hidden" name="receiver_id" value="<?php echo $other_user_id; ?>">
                                            <input type="hidden" name="subject" value="Re: <?php echo htmlspecialchars($conversation[0]['subject']); ?>">
                                            <input type="text" name="message" class="compose-input" placeholder="Type your message..." required>
                                            <button type="submit" name="send_message" class="btn btn-primary-custom">
                                                <i class="fas fa-paper-plane"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            <?php else: ?>
                                <div class="conversation-view d-flex align-items-center justify-content-center">
                                    <div class="text-center">
                                        <i class="fas fa-comments" style="font-size: 4rem; color: #6c757d; margin-bottom: 20px;"></i>
                                        <h5>Select a Conversation</h5>
                                        <p class="text-muted">Choose a conversation from the list to start messaging.</p>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- New Message Modal -->
    <div class="modal fade new-message-modal" id="newMessageModal" tabindex="-1">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">New Message</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="messages.php">
                    <div class="modal-body">
                        <div class="mb-3">
                            <label for="receiver_id" class="form-label">Recipient</label>
                            <select class="form-select" id="receiver_id" name="receiver_id" required>
                                <option value="">Select Recipient</option>
                                <?php if (!empty($available_recipients)): ?>
                                    <?php 
                                    $grouped_recipients = [];
                                    foreach ($available_recipients as $recipient) {
                                        $grouped_recipients[$recipient['role']][] = $recipient;
                                    }
                                    
                                    foreach ($grouped_recipients as $role => $recipients): 
                                    ?>
                                        <optgroup label="<?php echo htmlspecialchars(ucfirst($role) . 's'); ?>">
                                            <?php foreach ($recipients as $recipient): ?>
                                                <option value="<?php echo $recipient['id']; ?>">
                                                    <?php echo htmlspecialchars($recipient['first_name'] . ' ' . $recipient['last_name']); ?>
                                                    <?php if ($recipient['student_number']): ?>
                                                        (<?php echo htmlspecialchars($recipient['student_number']); ?>)
                                                    <?php endif; ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </optgroup>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="subject" class="form-label">Subject</label>
                            <input type="text" class="form-control" id="subject" name="subject" required>
                        </div>
                        <div class="mb-3">
                            <label for="message" class="form-label">Message</label>
                            <textarea class="form-control" id="message" name="message" rows="5" required></textarea>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" name="send_message" class="btn btn-primary-custom">
                            <i class="fas fa-paper-plane me-2"></i>
                            Send Message
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Auto-refresh messages every 30 seconds
        setInterval(function() {
            if (!document.hidden) {
                location.reload();
            }
        }, 30000);
        
        // Scroll to bottom of conversation
        const conversationMessages = document.querySelector('.conversation-messages');
        if (conversationMessages) {
            conversationMessages.scrollTop = conversationMessages.scrollHeight;
        }
        
        // Auto-hide alerts after 5 seconds
        setTimeout(function() {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(function(alert) {
                alert.style.transition = 'opacity 0.5s';
                alert.style.opacity = '0';
                setTimeout(function() {
                    alert.remove();
                }, 500);
            });
        }, 5000);
    </script>
</body>
</html>
