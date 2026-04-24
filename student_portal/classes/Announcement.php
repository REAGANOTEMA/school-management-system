<?php
/**
 * Announcement Class
 * Handles announcements functionality
 */

class Announcement {
    private $db;
    
    public function __construct($database) {
        $this->db = $database;
    }
    
    /**
     * Create announcement
     */
    public function createAnnouncement($posted_by, $title, $content, $target_audience = 'all', $priority = 'medium', $expires_at = null) {
        try {
            $announcement_id = $this->db->insert(
                "INSERT INTO announcements (title, content, posted_by, target_audience, priority, expires_at) 
                 VALUES (?, ?, ?, ?, ?, ?)",
                [$title, $content, $posted_by, $target_audience, $priority, $expires_at],
                "ssssss"
            );
            
            // Notify relevant users
            $this->notifyUsers($announcement_id, $title, $target_audience);
            
            return ['success' => true, 'announcement_id' => $announcement_id];
            
        } catch (Exception $e) {
            error_log("Announcement creation error: " . $e->getMessage());
            return ['success' => false, 'message' => 'Failed to create announcement'];
        }
    }
    
    /**
     * Get announcements for user
     */
    public function getAnnouncements($user_role = 'student', $limit = 20) {
        return $this->db->fetchAll(
            "SELECT a.*, u.first_name, u.last_name, u.role,
                    (SELECT COUNT(*) FROM announcement_views av WHERE av.announcement_id = a.id AND av.user_id = ?) as viewed
             FROM announcements a 
             JOIN users u ON a.posted_by = u.id 
             WHERE a.is_active = 1 
             AND (a.expires_at IS NULL OR a.expires_at > NOW())
             AND (a.target_audience = 'all' OR a.target_audience = ? OR a.target_audience = 'students')
             ORDER BY a.priority DESC, a.created_at DESC 
             LIMIT ?",
            [$_SESSION['user_id'] ?? 0, $user_role, $limit],
            "ssi"
        );
    }
    
    /**
     * Get announcement by ID
     */
    public function getAnnouncement($announcement_id) {
        return $this->db->fetch(
            "SELECT a.*, u.first_name, u.last_name, u.role 
             FROM announcements a 
             JOIN users u ON a.posted_by = u.id 
             WHERE a.id = ? AND a.is_active = 1",
            [$announcement_id],
            "s"
        );
    }
    
    /**
     * Mark announcement as viewed
     */
    public function markAsViewed($announcement_id, $user_id) {
        // Check if already viewed
        $existing = $this->db->fetch(
            "SELECT id FROM announcement_views WHERE announcement_id = ? AND user_id = ?",
            [$announcement_id, $user_id],
            "ss"
        );
        
        if (!$existing) {
            $this->db->insert(
                "INSERT INTO announcement_views (announcement_id, user_id) VALUES (?, ?)",
                [$announcement_id, $user_id],
                "ss"
            );
        }
        
        return true;
    }
    
    /**
     * Update announcement
     */
    public function updateAnnouncement($announcement_id, $title, $content, $target_audience, $priority, $expires_at) {
        return $this->db->update(
            "UPDATE announcements 
             SET title = ?, content = ?, target_audience = ?, priority = ?, expires_at = ?, updated_at = NOW() 
             WHERE id = ?",
            [$title, $content, $target_audience, $priority, $expires_at, $announcement_id],
            "ssssss"
        );
    }
    
    /**
     * Delete announcement (soft delete)
     */
    public function deleteAnnouncement($announcement_id) {
        return $this->db->update(
            "UPDATE announcements SET is_active = 0 WHERE id = ?",
            [$announcement_id],
            "s"
        );
    }
    
    /**
     * Get all announcements (for admin)
     */
    public function getAllAnnouncements($limit = 50) {
        return $this->db->fetchAll(
            "SELECT a.*, u.first_name, u.last_name, u.role 
             FROM announcements a 
             JOIN users u ON a.posted_by = u.id 
             ORDER BY a.created_at DESC 
             LIMIT ?",
            [$limit],
            "s"
        );
    }
    
    /**
     * Search announcements
     */
    public function searchAnnouncements($query, $user_role = 'student', $limit = 20) {
        return $this->db->fetchAll(
            "SELECT a.*, u.first_name, u.last_name, u.role,
                    (SELECT COUNT(*) FROM announcement_views av WHERE av.announcement_id = a.id AND av.user_id = ?) as viewed
             FROM announcements a 
             JOIN users u ON a.posted_by = u.id 
             WHERE a.is_active = 1 
             AND (a.expires_at IS NULL OR a.expires_at > NOW())
             AND (a.target_audience = 'all' OR a.target_audience = ? OR a.target_audience = 'students')
             AND (a.title LIKE ? OR a.content LIKE ?)
             ORDER BY a.priority DESC, a.created_at DESC 
             LIMIT ?",
            [$_SESSION['user_id'] ?? 0, $user_role, "%$query%", "%$query%", $limit],
            "ssssi"
        );
    }
    
    /**
     * Get announcement statistics
     */
    public function getAnnouncementStats($user_id = null) {
        $sql = "SELECT 
                    COUNT(*) as total_announcements,
                    SUM(CASE WHEN priority = 'urgent' THEN 1 ELSE 0 END) as urgent_count,
                    SUM(CASE WHEN priority = 'high' THEN 1 ELSE 0 END) as high_count,
                    SUM(CASE WHEN priority = 'medium' THEN 1 ELSE 0 END) as medium_count,
                    SUM(CASE WHEN priority = 'low' THEN 1 ELSE 0 END) as low_count
                FROM announcements 
                WHERE is_active = 1 
                AND (expires_at IS NULL OR expires_at > NOW())";
        
        if ($user_id) {
            $sql .= " AND (target_audience = 'all' OR target_audience = 'students')";
        }
        
        return $this->db->fetch($sql, [], "");
    }
    
    /**
     * Get unread announcements count for user
     */
    public function getUnreadCount($user_id, $user_role = 'student') {
        $result = $this->db->fetch(
            "SELECT COUNT(*) as count 
             FROM announcements a 
             WHERE a.is_active = 1 
             AND (a.expires_at IS NULL OR a.expires_at > NOW())
             AND (a.target_audience = 'all' OR a.target_audience = ? OR a.target_audience = 'students')
             AND a.id NOT IN (
                 SELECT announcement_id FROM announcement_views WHERE user_id = ?
             )",
            [$user_role, $user_id],
            "ss"
        );
        
        return $result['count'] ?? 0;
    }
    
    /**
     * Notify users about new announcement
     */
    private function notifyUsers($announcement_id, $title, $target_audience) {
        // Get users to notify based on target audience
        $sql = "SELECT id FROM users WHERE is_active = 1";
        $params = [];
        $types = "";
        
        if ($target_audience !== 'all') {
            $sql .= " AND role = ?";
            $params[] = $target_audience;
            $types .= "s";
        }
        
        $users = $this->db->fetchAll($sql, $params, $types);
        
        foreach ($users as $user) {
            $this->db->insert(
                "INSERT INTO notifications (user_id, title, message, type, related_to, action_url) 
                 VALUES (?, ?, ?, 'info', 'general', 'announcements.php')",
                [
                    $user['id'],
                    'New Announcement',
                    substr($title, 0, 100) . '...',
                    'sss'
                ]
            );
        }
    }
    
    /**
     * Get recent announcements for dashboard
     */
    public function getRecentAnnouncements($user_role = 'student', $limit = 5) {
        return $this->db->fetchAll(
            "SELECT a.*, u.first_name, u.last_name,
                    (SELECT COUNT(*) FROM announcement_views av WHERE av.announcement_id = a.id AND av.user_id = ?) as viewed
             FROM announcements a 
             JOIN users u ON a.posted_by = u.id 
             WHERE a.is_active = 1 
             AND (a.expires_at IS NULL OR a.expires_at > NOW())
             AND (a.target_audience = 'all' OR a.target_audience = ? OR a.target_audience = 'students')
             ORDER BY a.priority DESC, a.created_at DESC 
             LIMIT ?",
            [$_SESSION['user_id'] ?? 0, $user_role, $limit],
            "ssi"
        );
    }
    
    /**
     * Get priority display name
     */
    public function getPriorityDisplayName($priority) {
        $priorities = [
            'low' => 'Low',
            'medium' => 'Medium',
            'high' => 'High',
            'urgent' => 'Urgent'
        ];
        
        return $priorities[$priority] ?? ucfirst($priority);
    }
    
    /**
     * Get priority color class
     */
    public function getPriorityColorClass($priority) {
        $colors = [
            'low' => 'success',
            'medium' => 'info',
            'high' => 'warning',
            'urgent' => 'danger'
        ];
        
        return $colors[$priority] ?? 'secondary';
    }
    
    /**
     * Get target audience display name
     */
    public function getTargetAudienceDisplayName($target_audience) {
        $audiences = [
            'all' => 'All Users',
            'students' => 'Students Only',
            'staff' => 'Staff Only',
            'lecturers' => 'Lecturers Only',
            'specific' => 'Specific Users'
        ];
        
        return $audiences[$target_audience] ?? ucfirst($target_audience);
    }
    
    /**
     * Clean up expired announcements
     */
    public function cleanupExpiredAnnouncements() {
        return $this->db->update(
            "UPDATE announcements SET is_active = 0 WHERE expires_at < NOW()",
            [],
            ""
        );
    }
}
?>
