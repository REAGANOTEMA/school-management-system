<?php
/**
 * Message Class
 * Handles messaging system functionality
 */

class Message {
    private $db;
    
    public function __construct($database) {
        $this->db = $database;
    }
    
    /**
     * Send message
     */
    public function sendMessage($sender_id, $receiver_id, $subject, $message, $reply_to_id = null) {
        try {
            $message_id = $this->db->insert(
                "INSERT INTO messages (sender_id, receiver_id, subject, message, reply_to_id) 
                 VALUES (?, ?, ?, ?, ?)",
                [$sender_id, $receiver_id, $subject, $message, $reply_to_id],
                "sssss"
            );
            
            // Create notification for receiver
            $this->db->insert(
                "INSERT INTO notifications (user_id, title, message, type, related_to, action_url) 
                 VALUES (?, ?, ?, 'info', 'general', 'messages.php')",
                [
                    $receiver_id,
                    'New Message',
                    'You have received a new message: ' . substr($subject, 0, 50) . '...',
                    'sss'
                ]
            );
            
            return ['success' => true, 'message_id' => $message_id];
            
        } catch (Exception $e) {
            error_log("Message sending error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to send message'];
        }
    }
    
    /**
     * Get messages for user
     */
    public function getMessages($user_id, $limit = 50) {
        return $this->db->fetchAll(
            "SELECT m.*, 
                    sender.first_name as sender_first_name, 
                    sender.last_name as sender_last_name,
                    sender.role as sender_role,
                    receiver.first_name as receiver_first_name, 
                    receiver.last_name as receiver_last_name,
                    receiver.role as receiver_role
             FROM messages m 
             JOIN users sender ON m.sender_id = sender.id 
             JOIN users receiver ON m.receiver_id = receiver.id 
             WHERE (m.sender_id = ? OR m.receiver_id = ?) 
             ORDER BY m.created_at DESC 
             LIMIT ?",
            [$user_id, $user_id, $limit],
            "ssi"
        );
    }
    
    /**
     * Get conversation between two users
     */
    public function getConversation($user_id, $other_user_id, $limit = 100) {
        return $this->db->fetchAll(
            "SELECT m.*, 
                    sender.first_name as sender_first_name, 
                    sender.last_name as sender_last_name,
                    sender.role as sender_role,
                    receiver.first_name as receiver_first_name, 
                    receiver.last_name as receiver_last_name,
                    receiver.role as receiver_role
             FROM messages m 
             JOIN users sender ON m.sender_id = sender.id 
             JOIN users receiver ON m.receiver_id = receiver.id 
             WHERE ((m.sender_id = ? AND m.receiver_id = ?) OR (m.sender_id = ? AND m.receiver_id = ?))
             ORDER BY m.created_at ASC 
             LIMIT ?",
            [$user_id, $other_user_id, $other_user_id, $user_id, $limit],
            "ssssi"
        );
    }
    
    /**
     * Get message by ID
     */
    public function getMessage($message_id, $user_id) {
        return $this->db->fetch(
            "SELECT m.*, 
                    sender.first_name as sender_first_name, 
                    sender.last_name as sender_last_name,
                    sender.role as sender_role,
                    receiver.first_name as receiver_first_name, 
                    receiver.last_name as receiver_last_name,
                    receiver.role as receiver_role
             FROM messages m 
             JOIN users sender ON m.sender_id = sender.id 
             JOIN users receiver ON m.receiver_id = receiver.id 
             WHERE m.id = ? AND (m.sender_id = ? OR m.receiver_id = ?)",
            [$message_id, $user_id, $user_id],
            "sss"
        );
    }
    
    /**
     * Mark message as read
     */
    public function markAsRead($message_id, $user_id) {
        return $this->db->update(
            "UPDATE messages SET is_read = 1 WHERE id = ? AND receiver_id = ?",
            [$message_id, $user_id],
            "ss"
        );
    }
    
    /**
     * Mark all messages as read for user
     */
    public function markAllAsRead($user_id) {
        return $this->db->update(
            "UPDATE messages SET is_read = 1 WHERE receiver_id = ? AND is_read = 0",
            [$user_id],
            "s"
        );
    }
    
    /**
     * Delete message (soft delete - mark as deleted)
     */
    public function deleteMessage($message_id, $user_id) {
        // For simplicity, we'll actually delete the message
        // In production, you might want to implement soft delete
        return $this->db->update(
            "DELETE FROM messages WHERE id = ? AND (sender_id = ? OR receiver_id = ?)",
            [$message_id, $user_id, $user_id],
            "sss"
        );
    }
    
    /**
     * Get unread messages count
     */
    public function getUnreadCount($user_id) {
        $result = $this->db->fetch(
            "SELECT COUNT(*) as count FROM messages 
             WHERE receiver_id = ? AND is_read = 0",
            [$user_id],
            "s"
        );
        return $result['count'] ?? 0;
    }
    
    /**
     * Get message threads (conversations list)
     */
    public function getMessageThreads($user_id) {
        return $this->db->fetchAll(
            "SELECT 
                    CASE 
                        WHEN m.sender_id = ? THEN m.receiver_id 
                        ELSE m.sender_id 
                    END as other_user_id,
                    CASE 
                        WHEN m.sender_id = ? THEN CONCAT(receiver.first_name, ' ', receiver.last_name)
                        ELSE CONCAT(sender.first_name, ' ', sender.last_name)
                    END as other_user_name,
                    CASE 
                        WHEN m.sender_id = ? THEN receiver.role
                        ELSE sender.role
                    END as other_user_role,
                    m.subject,
                    m.message,
                    m.created_at,
                    MAX(m.created_at) as latest_message_time,
                    SUM(CASE WHEN m.receiver_id = ? AND m.is_read = 0 THEN 1 ELSE 0 END) as unread_count
             FROM messages m
             JOIN users sender ON m.sender_id = sender.id 
             JOIN users receiver ON m.receiver_id = receiver.id 
             WHERE (m.sender_id = ? OR m.receiver_id = ?)
             GROUP BY other_user_id, other_user_name, other_user_role, m.subject, m.message, m.created_at
             ORDER BY latest_message_time DESC",
            [$user_id, $user_id, $user_id, $user_id, $user_id, $user_id],
            "sssssss"
        );
    }
    
    /**
     * Get available recipients for messaging
     */
    public function getAvailableRecipients($user_id, $role = null) {
        $sql = "SELECT u.id, u.first_name, u.last_name, u.role, s.student_number 
                FROM users u 
                LEFT JOIN students s ON u.id = s.user_id 
                WHERE u.id != ? AND u.is_active = 1";
        
        $params = [$user_id];
        $types = "s";
        
        if ($role) {
            $sql .= " AND u.role = ?";
            $params[] = $role;
            $types .= "s";
        }
        
        $sql .= " ORDER BY u.role, u.first_name, u.last_name";
        
        return $this->db->fetchAll($sql, $params, $types);
    }
    
    /**
     * Search messages
     */
    public function searchMessages($user_id, $query, $limit = 20) {
        return $this->db->fetchAll(
            "SELECT m.*, 
                    sender.first_name as sender_first_name, 
                    sender.last_name as sender_last_name,
                    sender.role as sender_role,
                    receiver.first_name as receiver_first_name, 
                    receiver.last_name as receiver_last_name,
                    receiver.role as receiver_role
             FROM messages m 
             JOIN users sender ON m.sender_id = sender.id 
             JOIN users receiver ON m.receiver_id = receiver.id 
             WHERE (m.sender_id = ? OR m.receiver_id = ?) 
             AND (m.subject LIKE ? OR m.message LIKE ?)
             ORDER BY m.created_at DESC 
             LIMIT ?",
            [$user_id, $user_id, "%$query%", "%$query%", $limit],
            "ssssi"
        );
    }
    
    /**
     * Get message statistics
     */
    public function getMessageStats($user_id) {
        $stats = $this->db->fetch(
            "SELECT 
                    COUNT(*) as total_messages,
                    SUM(CASE WHEN sender_id = ? THEN 1 ELSE 0 END) as sent_messages,
                    SUM(CASE WHEN receiver_id = ? THEN 1 ELSE 0 END) as received_messages,
                    SUM(CASE WHEN receiver_id = ? AND is_read = 0 THEN 1 ELSE 0 END) as unread_messages
             FROM messages 
             WHERE sender_id = ? OR receiver_id = ?",
            [$user_id, $user_id, $user_id, $user_id, $user_id],
            "sssss"
        );
        
        return $stats;
    }
    
    /**
     * Check if user can message another user
     */
    public function canMessage($sender_id, $receiver_id) {
        // Check if both users exist and are active
        $sender = $this->db->fetch(
            "SELECT id, is_active FROM users WHERE id = ?",
            [$sender_id],
            "s"
        );
        
        $receiver = $this->db->fetch(
            "SELECT id, is_active FROM users WHERE id = ?",
            [$receiver_id],
            "s"
        );
        
        return $sender && $receiver && $sender['is_active'] && $receiver['is_active'];
    }
    
    /**
     * Get recent messages for dashboard
     */
    public function getRecentMessages($user_id, $limit = 5) {
        return $this->db->fetchAll(
            "SELECT m.*, 
                    sender.first_name as sender_first_name, 
                    sender.last_name as sender_last_name,
                    sender.role as sender_role,
                    receiver.first_name as receiver_first_name, 
                    receiver.last_name as receiver_last_name,
                    receiver.role as receiver_role
             FROM messages m 
             JOIN users sender ON m.sender_id = sender.id 
             JOIN users receiver ON m.receiver_id = receiver.id 
             WHERE (m.sender_id = ? OR m.receiver_id = ?) 
             ORDER BY m.created_at DESC 
             LIMIT ?",
            [$user_id, $user_id, $limit],
            "ssi"
        );
    }
    
    /**
     * Forward message
     */
    public function forwardMessage($original_message_id, $sender_id, $receiver_id) {
        $original_message = $this->getMessage($original_message_id, $sender_id);
        
        if (!$original_message) {
            return ['success' => false, 'message' => 'Original message not found'];
        }
        
        $subject = "Fwd: " . $original_message['subject'];
        $message = "\n\n--- Forwarded message ---\n" .
                   "From: " . $original_message['sender_first_name'] . " " . $original_message['sender_last_name'] . "\n" .
                   "Date: " . $original_message['created_at'] . "\n" .
                   "Subject: " . $original_message['subject'] . "\n\n" .
                   $original_message['message'];
        
        return $this->sendMessage($sender_id, $receiver_id, $subject, $message);
    }
    
    /**
     * Get role display name
     */
    public function getRoleDisplayName($role) {
        $roles = [
            'student' => 'Student',
            'lecturer' => 'Lecturer',
            'warden' => 'Warden',
            'matron' => 'Matron',
            'admin' => 'Administrator'
        ];
        
        return $roles[$role] ?? ucfirst($role);
    }
}
?>
