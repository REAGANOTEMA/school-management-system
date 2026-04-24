<?php
/**
 * Transcript Class
 * Handles academic transcript generation and management
 */

class Transcript {
    private $db;
    
    public function __construct($database) {
        $this->db = $database;
    }
    
    /**
     * Get student academic records
     */
    public function getStudentRecords($student_id) {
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
     * Get student information for transcript
     */
    public function getStudentInfo($student_id) {
        return $this->db->fetch(
            "SELECT s.*, u.email 
             FROM students s 
             JOIN users u ON s.user_id = u.id 
             WHERE s.id = ?",
            [$student_id],
            "s"
        );
    }
    
    /**
     * Calculate GPA for a student
     */
    public function calculateGPA($student_id) {
        $records = $this->getStudentRecords($student_id);
        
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
    public function getSemesterStats($student_id, $academic_year = null, $semester = null) {
        $sql = "SELECT 
                    COUNT(*) as total_courses,
                    SUM(credits) as total_credits,
                    AVG(grade_point) as gpa,
                    SUM(CASE WHEN grade_point >= 2.0 THEN 1 ELSE 0 END) as passed_courses,
                    SUM(CASE WHEN grade_point < 2.0 THEN 1 ELSE 0 END) as failed_courses
                FROM academic_records 
                WHERE student_id = ?";
        
        $params = [$student_id];
        $types = "s";
        
        if ($academic_year) {
            $sql .= " AND academic_year = ?";
            $params[] = $academic_year;
            $types .= "s";
        }
        
        if ($semester) {
            $sql .= " AND semester = ?";
            $params[] = $semester;
            $types .= "i";
        }
        
        return $this->db->fetch($sql, $params, $types);
    }
    
    /**
     * Get academic summary by year
     */
    public function getAcademicSummary($student_id) {
        return $this->db->fetchAll(
            "SELECT 
                    academic_year,
                    COUNT(*) as total_courses,
                    SUM(credits) as total_credits,
                    AVG(grade_point) as gpa,
                    SUM(CASE WHEN grade_point >= 2.0 THEN 1 ELSE 0 END) as passed_courses,
                    SUM(CASE WHEN grade_point < 2.0 THEN 1 ELSE 0 END) as failed_courses
                FROM academic_records 
                WHERE student_id = ? 
                GROUP BY academic_year 
                ORDER BY academic_year DESC",
            [$student_id],
            "s"
        );
    }
    
    /**
     * Generate transcript data
     */
    public function generateTranscriptData($student_id) {
        $student_info = $this->getStudentInfo($student_id);
        $academic_records = $this->getStudentRecords($student_id);
        $overall_gpa = $this->calculateGPA($student_id);
        $academic_summary = $this->getAcademicSummary($student_id);
        
        // Group records by academic year and semester
        $grouped_records = [];
        foreach ($academic_records as $record) {
            $grouped_records[$record['academic_year']][$record['semester']][] = $record;
        }
        
        return [
            'student_info' => $student_info,
            'academic_records' => $grouped_records,
            'overall_gpa' => $overall_gpa,
            'academic_summary' => $academic_summary,
            'generated_at' => date('Y-m-d H:i:s')
        ];
    }
    
    /**
     * Generate PDF transcript
     */
    public function generatePDFTranscript($student_id) {
        $transcript_data = $this->generateTranscriptData($student_id);
        
        // Create HTML content for PDF
        $html = $this->generateTranscriptHTML($transcript_data);
        
        // For this implementation, we'll save as HTML file
        // In production, you'd use a proper PDF library like TCPDF or DomPDF
        $filename = 'transcript_' . $transcript_data['student_info']['student_number'] . '_' . date('Y-m-d') . '.html';
        $filepath = __DIR__ . '/../transcripts/' . $filename;
        
        // Create transcripts directory if not exists
        if (!is_dir(dirname($filepath))) {
            mkdir(dirname($filepath), 0755, true);
        }
        
        file_put_contents($filepath, $html);
        
        return [
            'success' => true,
            'filename' => $filename,
            'filepath' => $filepath,
            'transcript_data' => $transcript_data
        ];
    }
    
    /**
     * Generate HTML for transcript
     */
    private function generateTranscriptHTML($data) {
        $student = $data['student_info'];
        $records = $data['academic_records'];
        $gpa = $data['overall_gpa'];
        $summary = $data['academic_summary'];
        
        $html = '<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Academic Transcript - ' . htmlspecialchars($student['student_number']) . '</title>
    <style>
        body {
            font-family: \'Segoe UI\', Tahoma, Geneva, Verdana, sans-serif;
            margin: 0;
            padding: 20px;
            background: white;
            color: #333;
        }
        .transcript-container {
            max-width: 1000px;
            margin: 0 auto;
            border: 2px solid #0a1628;
            border-radius: 10px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
        }
        .header {
            background: linear-gradient(135deg, #0a1628 0%, #1e3a5f 100%);
            color: white;
            text-align: center;
            padding: 40px 20px;
            position: relative;
        }
        .school-logo {
            width: 120px;
            height: 120px;
            margin-bottom: 20px;
            border-radius: 50%;
            border: 4px solid #FFD700;
            box-shadow: 0 4px 15px rgba(255, 215, 0, 0.3);
        }
        .school-name {
            font-size: 32px;
            font-weight: 700;
            color: #FFD700;
            margin-bottom: 5px;
            text-shadow: 0 2px 4px rgba(0, 0, 0, 0.3);
        }
        .school-address {
            font-size: 14px;
            opacity: 0.9;
            margin-bottom: 10px;
        }
        .document-title {
            font-size: 24px;
            font-weight: bold;
            color: white;
            margin: 20px 0;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        .watermark {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%) rotate(-45deg);
            font-size: 120px;
            color: rgba(255, 215, 0, 0.1);
            font-weight: 700;
            z-index: 0;
        }
        .student-info {
            background: linear-gradient(135deg, rgba(10, 22, 40, 0.05) 0%, rgba(30, 58, 95, 0.05) 100%);
            padding: 30px;
            margin-bottom: 30px;
            border-bottom: 1px solid #e9ecef;
        }
        .info-row {
            display: flex;
            margin-bottom: 15px;
            padding: 10px 0;
            border-bottom: 1px solid rgba(0, 0, 0, 0.05);
        }
        .info-row:last-child {
            border-bottom: none;
        }
        .info-label {
            font-weight: 600;
            width: 180px;
            color: #0a1628;
            font-size: 14px;
        }
        .info-value {
            flex: 1;
            font-weight: 500;
            color: #333;
        }
        .academic-summary {
            margin-bottom: 30px;
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            padding: 30px;
            border-radius: 10px;
            border: 1px solid #dee2e6;
        }
        .summary-title {
            font-weight: 700;
            font-size: 18px;
            margin-bottom: 20px;
            color: #0a1628;
            text-align: center;
            border-bottom: 2px solid #FFD700;
            padding-bottom: 10px;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 20px;
        }
        .summary-item {
            text-align: center;
            padding: 20px;
            background: white;
            border-radius: 10px;
            border: 1px solid #dee2e6;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            transition: transform 0.3s ease;
        }
        .summary-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
        }
        .summary-value {
            font-size: 24px;
            font-weight: 700;
            color: #0a1628;
            margin-bottom: 5px;
        }
        .summary-label {
            font-size: 12px;
            color: #6c757d;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .records-section {
            margin-bottom: 30px;
        }
        .year-section {
            margin-bottom: 25px;
        }
        .year-title {
            font-weight: 700;
            font-size: 18px;
            margin-bottom: 15px;
            color: #0a1628;
            border-bottom: 2px solid #FFD700;
            padding-bottom: 8px;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .semester-title {
            font-weight: 600;
            margin-bottom: 15px;
            color: #1e3a5f;
            font-size: 16px;
            display: flex;
            align-items: center;
        }
        .semester-title::before {
            content: "📚";
            margin-right: 8px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 25px;
            border-radius: 8px;
            overflow: hidden;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }
        th, td {
            border: 1px solid #dee2e6;
            padding: 12px;
            text-align: left;
        }
        th {
            background: linear-gradient(135deg, #0a1628 0%, #1e3a5f 100%);
            color: white;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
            font-size: 12px;
        }
        tr:hover {
            background: rgba(10, 22, 40, 0.02);
        }
        .grade-a { 
            color: #28a745; 
            font-weight: 700; 
            background: rgba(40, 167, 69, 0.1);
            border-radius: 4px;
            padding: 4px 8px;
        }
        .grade-b { 
            color: #17a2b8; 
            font-weight: 700;
            background: rgba(23, 162, 184, 0.1);
            border-radius: 4px;
            padding: 4px 8px;
        }
        .grade-c { 
            color: #ffc107; 
            font-weight: 700;
            background: rgba(255, 193, 7, 0.1);
            border-radius: 4px;
            padding: 4px 8px;
        }
        .grade-d { 
            color: #fd7e14; 
            font-weight: 700;
            background: rgba(253, 126, 20, 0.1);
            border-radius: 4px;
            padding: 4px 8px;
        }
        .grade-f { 
            color: #dc3545; 
            font-weight: 700;
            background: rgba(220, 53, 69, 0.1);
            border-radius: 4px;
            padding: 4px 8px;
        }
        .footer {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            margin-top: 50px;
            text-align: center;
            font-size: 12px;
            color: #6c757d;
            border-top: 2px solid #dee2e6;
            padding: 30px;
        }
        .signature-section {
            margin-top: 40px;
            display: flex;
            justify-content: space-between;
            padding: 0 20px;
        }
        .signature-box {
            width: 200px;
            text-align: center;
        }
        .signature-line {
            border-bottom: 2px solid #0a1628;
            margin-bottom: 8px;
            height: 40px;
        }
        .signature-title {
            font-size: 12px;
            color: #0a1628;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        .transcript-body {
            padding: 30px;
        }
        .official-stamp {
            position: absolute;
            bottom: 30px;
            right: 30px;
            width: 100px;
            height: 100px;
            border: 3px solid #FFD700;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 12px;
            font-weight: 700;
            color: #0a1628;
            transform: rotate(-15deg);
            background: rgba(255, 215, 0, 0.1);
        }
        @media print {
            body { margin: 0; padding: 10px; }
            .transcript-container { box-shadow: none; }
            .no-print { display: none; }
        }
    </style>
</head>
<body>
    <div class="transcript-container">
        <div class="header">
            <div class="watermark">OFFICIAL</div>
            <img src="../images/school-logo.jpeg" alt="School Logo" class="school-logo">
            <div class="school-name">Iganga School of Nursing & Midwifery</div>
            <div class="school-address">P.O. Box 1234, Iganga, Uganda | Tel: +256 123 456 789</div>
            <div class="document-title">Academic Transcript</div>
        </div>
        
        <div class="transcript-body">
            <div class="student-info">
                <div class="info-row">
                    <div class="info-label">Student Name:</div>
                    <div class="info-value">' . htmlspecialchars($student['first_name'] . ' ' . $student['last_name']) . '</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Student Number:</div>
                    <div class="info-value">' . htmlspecialchars($student['student_number']) . '</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Program:</div>
                    <div class="info-value">' . htmlspecialchars($student['program']) . '</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Year of Study:</div>
                    <div class="info-value">' . htmlspecialchars($student['year_of_study']) . '</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Date of Birth:</div>
                    <div class="info-value">' . date('F d, Y', strtotime($student['date_of_birth'])) . '</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Admission Date:</div>
                    <div class="info-value">' . date('F d, Y', strtotime($student['admission_date'])) . '</div>
                </div>
                <div class="info-row">
                    <div class="info-label">Generated:</div>
                    <div class="info-value">' . date('F d, Y H:i:s') . '</div>
                </div>
            </div>
    
    <div class="academic-summary">
        <div class="summary-title">Academic Summary</div>
        <div class="summary-grid">
            <div class="summary-item">
                <div class="summary-value">' . $gpa . '</div>
                <div class="summary-label">Overall GPA</div>
            </div>';
        
        // Calculate totals
        $total_courses = 0;
        $total_credits = 0;
        $total_passed = 0;
        $total_failed = 0;
        
        foreach ($summary as $year_summary) {
            $total_courses += $year_summary['total_courses'];
            $total_credits += $year_summary['total_credits'];
            $total_passed += $year_summary['passed_courses'];
            $total_failed += $year_summary['failed_courses'];
        }
        
        $html .= '
            <div class="summary-item">
                <div class="summary-value">' . $total_courses . '</div>
                <div class="summary-label">Total Courses</div>
            </div>
            <div class="summary-item">
                <div class="summary-value">' . $total_credits . '</div>
                <div class="summary-label">Total Credits</div>
            </div>
            <div class="summary-item">
                <div class="summary-value">' . $total_passed . '</div>
                <div class="summary-label">Passed Courses</div>
            </div>
            <div class="summary-item">
                <div class="summary-value">' . $total_failed . '</div>
                <div class="summary-label">Failed Courses</div>
            </div>
        </div>
    </div>
    
    <div class="records-section">
        <div class="summary-title">Academic Records</div>';
        
        foreach ($records as $academic_year => $semesters) {
            $html .= '
        <div class="year-section">
            <div class="year-title">Academic Year: ' . htmlspecialchars($academic_year) . '</div>';
            
            foreach ($semesters as $semester => $semester_records) {
                $html .= '
            <div class="semester-title">Semester ' . $semester . '</div>
            <table>
                <thead>
                    <tr>
                        <th>Course Code</th>
                        <th>Course Title</th>
                        <th>Credits</th>
                        <th>Grade</th>
                        <th>Grade Points</th>
                        <th>Lecturer</th>
                    </tr>
                </thead>
                <tbody>';
                
                foreach ($semester_records as $record) {
                    $grade_class = 'grade-' . strtolower(substr($record['grade'], 0, 1));
                    $lecturer_name = $record['first_name'] ? htmlspecialchars($record['first_name'] . ' ' . $record['last_name']) : 'N/A';
                    
                    $html .= '
                    <tr>
                        <td>' . htmlspecialchars($record['course_code']) . '</td>
                        <td>' . htmlspecialchars($record['course_title']) . '</td>
                        <td>' . $record['credits'] . '</td>
                        <td class="' . $grade_class . '">' . htmlspecialchars($record['grade']) . '</td>
                        <td>' . $record['grade_point'] . '</td>
                        <td>' . $lecturer_name . '</td>
                    </tr>';
                }
                
                $html .= '
                </tbody>
            </table>';
            }
            
            $html .= '
        </div>';
        }
        
        $html .= '
    </div>
    
    <div class="footer">
            <div class="official-stamp">
                <div>OFFICIAL</div>
                <div>TRANSCRIPT</div>
            </div>
            <p><strong>This is an official transcript from Iganga School of Nursing & Midwifery</strong></p>
            <p>For verification, please contact the Academic Registrar\'s Office</p>
            <p>Email: registrar@isnm.edu.ug | Phone: +256 123 456 789</p>
            <p>Generated on: ' . date('F d, Y H:i:s') . '</p>
            <p><small>This transcript is valid only when bearing the official school seal and authorized signatures.</small></p>
            
            <div class="signature-section">
                <div class="signature-box">
                    <div class="signature-line"></div>
                    <div class="signature-title">Student Signature</div>
                    <small>Date: _______________</small>
                </div>
                <div class="signature-box">
                    <div class="signature-line"></div>
                    <div class="signature-title">Academic Registrar</div>
                    <small>Date: _______________</small>
                </div>
                <div class="signature-box">
                    <div class="signature-line"></div>
                    <div class="signature-title">Principal</div>
                    <small>Date: _______________</small>
                </div>
            </div>
        </div>
        </div>
    </div>
</body>
</html>';
        
        return $html;
    }
    
    /**
     * Check if student can access transcript
     */
    public function canAccessTranscript($student_id) {
        // Check if student has financial holds
        $balance = $this->db->fetch(
            "SELECT has_hold FROM student_balances 
             WHERE student_id = ? AND academic_year = ? AND semester = ?",
            [$student_id, $this->getCurrentAcademicYear(), $this->getCurrentSemester()],
            "sis"
        );
        
        // If no balance record or has hold, cannot access
        if (!$balance || $balance['has_hold']) {
            return false;
        }
        
        return true;
    }
    
    /**
     * Get current academic year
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
     * Get current semester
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
     * Add academic record
     */
    public function addAcademicRecord($student_id, $course_code, $course_title, $credits, $grade, $grade_point, $lecturer_id = null) {
        $current_year = $this->getCurrentAcademicYear();
        $current_semester = $this->getCurrentSemester();
        
        return $this->db->insert(
            "INSERT INTO academic_records (student_id, course_code, course_title, credits, grade, grade_point, academic_year, semester, lecturer_id) 
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
             ON DUPLICATE KEY UPDATE 
             course_title = VALUES(course_title), 
             credits = VALUES(credits), 
             grade = VALUES(grade), 
             grade_point = VALUES(grade_point), 
             lecturer_id = VALUES(lecturer_id)",
            [$student_id, $course_code, $course_title, $credits, $grade, $grade_point, $current_year, $current_semester, $lecturer_id],
            "sssdssds"
        );
    }
    
    /**
     * Get grade point from grade
     */
    public function getGradePoint($grade) {
        $grade_points = [
            'A' => 4.0,
            'B+' => 3.5,
            'B' => 3.0,
            'C+' => 2.5,
            'C' => 2.0,
            'D' => 1.0,
            'F' => 0.0
        ];
        
        return $grade_points[strtoupper($grade)] ?? 0.0;
    }
}
?>
