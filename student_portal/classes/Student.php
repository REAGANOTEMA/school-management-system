<?php
/**
 * Student Class
 * Handles student-related operations
 */

class Student {
    private $db;
    
    public function __construct($database) {
        $this->db = $database;
    }
    
    /**
     * Get student information by user ID
     */
    public function getStudentByUserId($user_id) {
        return $this->db->fetch(
            "SELECT s.*, u.email, u.role 
             FROM students s 
             JOIN users u ON s.user_id = u.id 
             WHERE s.user_id = ?",
            [$user_id],
            "s"
        );
    }
    
    /**
     * Get student financial status
     */
    public function getFinancialStatus($student_id) {
        $current_year = $this->getCurrentAcademicYear();
        $current_semester = $this->getCurrentSemester();
        
        $balance = $this->db->fetch(
            "SELECT * FROM student_balances 
             WHERE student_id = ? AND academic_year = ? AND semester = ?",
            [$student_id, $current_year, $current_semester],
            "sis"
        );
        
        if (!$balance) {
            // Create balance record if not exists
            $this->createBalanceRecord($student_id, $current_year, $current_semester);
            $balance = $this->db->fetch(
                "SELECT * FROM student_balances 
                 WHERE student_id = ? AND academic_year = ? AND semester = ?",
                [$student_id, $current_year, $current_semester],
                "sis"
            );
        }
        
        return $balance;
    }
    
    /**
     * Create balance record for student
     */
    private function createBalanceRecord($student_id, $academic_year, $semester) {
        $student = $this->getStudentById($student_id);
        
        if (!$student) return false;
        
        $fee_structure = $this->db->fetch(
            "SELECT * FROM fee_structure 
             WHERE program = ? AND year_of_study = ? AND semester = ? AND academic_year = ?",
            [$student['program'], $student['year_of_study'], $semester, $academic_year],
            "ssis"
        );
        
        $total_fee = $fee_structure['total_fee'] ?? 0;
        
        $this->db->insert(
            "INSERT INTO student_balances (student_id, academic_year, semester, total_fee, amount_paid, balance, has_hold) 
             VALUES (?, ?, ?, ?, ?, ?, ?)",
            [$student_id, $academic_year, $semester, $total_fee, 0, $total_fee, true],
            "sisiddi"
        );
        
        return true;
    }
    
    /**
     * Get student by ID
     */
    public function getStudentById($student_id) {
        return $this->db->fetch(
            "SELECT * FROM students WHERE id = ?",
            [$student_id],
            "s"
        );
    }
    
    /**
     * Get payment history
     */
    public function getPaymentHistory($student_id, $limit = 10) {
        return $this->db->fetchAll(
            "SELECT * FROM payments 
             WHERE student_id = ? 
             ORDER BY payment_date DESC 
             LIMIT ?",
            [$student_id, $limit],
            "si"
        );
    }
    
    /**
     * Get academic records
     */
    public function getAcademicRecords($student_id) {
        return $this->db->fetchAll(
            "SELECT ar.*, u.first_name, u.last_name 
             FROM academic_records ar 
             LEFT JOIN users u ON ar.lecturer_id = u.id 
             WHERE ar.student_id = ? 
             ORDER BY ar.academic_year DESC, ar.semester DESC",
            [$student_id],
            "s"
        );
    }
    
    /**
     * Get notifications for student
     */
    public function getNotifications($user_id, $limit = 10) {
        return $this->db->fetchAll(
            "SELECT * FROM notifications 
             WHERE user_id = ? AND (expires_at IS NULL OR expires_at > NOW()) 
             ORDER BY created_at DESC 
             LIMIT ?",
            [$user_id, $limit],
            "si"
        );
    }
    
    /**
     * Mark notification as read
     */
    public function markNotificationRead($notification_id, $user_id) {
        return $this->db->update(
            "UPDATE notifications SET is_read = 1 WHERE id = ? AND user_id = ?",
            [$notification_id, $user_id],
            "ss"
        );
    }
    
    /**
     * Get unread notifications count
     */
    public function getUnreadNotificationsCount($user_id) {
        $result = $this->db->fetch(
            "SELECT COUNT(*) as count FROM notifications 
             WHERE user_id = ? AND is_read = 0 AND (expires_at IS NULL OR expires_at > NOW())",
            [$user_id],
            "s"
        );
        return $result['count'] ?? 0;
    }
    
    /**
     * Get announcements for students
     */
    public function getAnnouncements($limit = 5) {
        return $this->db->fetchAll(
            "SELECT a.*, u.first_name, u.last_name 
             FROM announcements a 
             JOIN users u ON a.posted_by = u.id 
             WHERE a.is_active = 1 AND (a.expires_at IS NULL OR a.expires_at > NOW()) 
             AND (a.target_audience = 'all' OR a.target_audience = 'students') 
             ORDER BY a.priority DESC, a.created_at DESC 
             LIMIT ?",
            [$limit],
            "s"
        );
    }
    
    /**
     * Check if student can download transcript
     */
    public function canDownloadTranscript($student_id) {
        $balance = $this->getFinancialStatus($student_id);
        
        if (!$balance) return false;
        
        // Check if balance is zero (fully paid)
        return $balance['balance'] <= 0 && !$balance['has_hold'];
    }
    
    /**
     * Get messages for student
     */
    public function getMessages($user_id, $limit = 20) {
        return $this->db->fetchAll(
            "SELECT m.*, 
                    sender.first_name as sender_first_name, 
                    sender.last_name as sender_last_name,
                    receiver.first_name as receiver_first_name, 
                    receiver.last_name as receiver_last_name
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
     * Send message
     */
    public function sendMessage($sender_id, $receiver_id, $subject, $message, $reply_to_id = null) {
        return $this->db->insert(
            "INSERT INTO messages (sender_id, receiver_id, subject, message, reply_to_id) 
             VALUES (?, ?, ?, ?, ?)",
            [$sender_id, $receiver_id, $subject, $message, $reply_to_id],
            "sssss"
        );
    }
    
    /**
     * Get unread messages count
     */
    public function getUnreadMessagesCount($user_id) {
        $result = $this->db->fetch(
            "SELECT COUNT(*) as count FROM messages 
             WHERE receiver_id = ? AND is_read = 0",
            [$user_id],
            "s"
        );
        return $result['count'] ?? 0;
    }
    
    /**
     * Mark message as read
     */
    public function markMessageRead($message_id, $user_id) {
        return $this->db->update(
            "UPDATE messages SET is_read = 1 WHERE id = ? AND receiver_id = ?",
            [$message_id, $user_id],
            "ss"
        );
    }
    
    /**
     * Get current academic year from system settings
     */
    private function getCurrentAcademicYear() {
        $setting = $this->db->fetch(
            "SELECT setting_value FROM system_settings WHERE setting_key = 'current_academic_year'",
            [],
            ""
        );
        return $setting['setting_value'] ?? '2024-2025';
    }
    
    /**
     * Get current semester from system settings
     */
    private function getCurrentSemester() {
        $setting = $this->db->fetch(
            "SELECT setting_value FROM system_settings WHERE setting_key = 'current_semester'",
            [],
            ""
        );
        return (int)($setting['setting_value'] ?? 1);
    }
    
    /**
     * Calculate GPA
     */
    public function calculateGPA($student_id) {
        $records = $this->getAcademicRecords($student_id);
        
        if (empty($records)) return 0;
        
        $total_points = 0;
        $total_credits = 0;
        
        foreach ($records as $record) {
            $total_points += $record['grade_point'] * $record['credits'];
            $total_credits += $record['credits'];
        }
        
        return $total_credits > 0 ? round($total_points / $total_credits, 2) : 0;
    }
    
    /**
     * Get semester statistics
     */
    public function getSemesterStats($student_id) {
        $current_year = $this->getCurrentAcademicYear();
        $current_semester = $this->getCurrentSemester();
        
        $stats = $this->db->fetch(
            "SELECT 
                    COUNT(*) as total_courses,
                    SUM(credits) as total_credits,
                    AVG(grade_point) as gpa,
                    SUM(CASE WHEN grade_point >= 2.0 THEN 1 ELSE 0 END) as passed_courses
             FROM academic_records 
             WHERE student_id = ? AND academic_year = ? AND semester = ?",
            [$student_id, $current_year, $current_semester],
            "sss"
        );
        
        return $stats;
    }
}
?>
