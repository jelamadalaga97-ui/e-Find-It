<?php
/**
 * EFindIt - RetrievalLog Model
 */

require_once __DIR__ . '/../includes/functions.php';

class RetrievalLog {
    private $db;

    public function __construct() {
        $this->db = db();
    }

    /**
     * Find log by ID
     */
    public function findById($id) {
        $sql = "SELECT rl.*, r.teacher, r.report_type 
                FROM retrieval_logs rl 
                LEFT JOIN reports r ON r.id = rl.report_id 
                WHERE rl.id = ?";
        return $this->db->fetchOne($sql, [$id]);
    }

    /**
     * Get all logs with report info
     */
    public function getAll($limit = null, $offset = null) {
        $sql = "SELECT rl.*, r.teacher, r.report_type 
                FROM retrieval_logs rl 
                LEFT JOIN reports r ON r.id = rl.report_id 
                ORDER BY rl.id DESC";
        $params = [];

        if ($limit) {
            $sql .= " LIMIT ?";
            $params[] = $limit;
        }

        if ($offset) {
            $sql .= " OFFSET ?";
            $params[] = $offset;
        }

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Get logs for a specific user (teacher's own history)
     */
    public function getAllByUserId($userId, $limit = null, $offset = null) {
        $sql = "SELECT rl.*, r.teacher, r.report_type 
                FROM retrieval_logs rl 
                LEFT JOIN reports r ON r.id = rl.report_id 
                WHERE rl.user_id = ?
                ORDER BY rl.id DESC";
        $params = [$userId];

        if ($limit) {
            $sql .= " LIMIT ?";
            $params[] = $limit;
        }

        if ($offset) {
            $sql .= " OFFSET ?";
            $params[] = $offset;
        }

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Count logs for a specific user
     */
    public function countByUserId($userId) {
        return $this->db->count('retrieval_logs', 'user_id = ?', [$userId]);
    }

    /**
     * Count logs
     */
    public function count() {
        return $this->db->count('retrieval_logs');
    }

    /**
     * Get count today
     */
    public function getCountToday() {
        return $this->db->count('retrieval_logs', "DATE(start_time) = CURDATE()");
    }

    /**
     * Create new log
     */
    public function create($reportId, $requestedReport, $userId = null) {
        return $this->db->insert('retrieval_logs', [
            'report_id' => $reportId,
            'user_id' => $userId,
            'requested_report' => $requestedReport,
            'start_time' => date('Y-m-d H:i:s'),
            'found' => 'In Progress'
        ]);
    }

    /**
     * Finish retrieval log
     */
    public function finish($id, $found, $notes = '') {
        $log = $this->findById($id);
        if (!$log) return false;

        $startTime = new DateTime($log['start_time']);
        $endTime = new DateTime();
        $seconds = max(0, $endTime->getTimestamp() - $startTime->getTimestamp());

        return $this->db->update('retrieval_logs', [
            'end_time' => $endTime->format('Y-m-d H:i:s'),
            'retrieval_seconds' => $seconds,
            'found' => $found,
            'notes' => $notes
        ], 'id = ?', [$id]);
    }

    /**
     * Get average retrieval time
     */
    public function getAverageTime() {
        $result = $this->db->fetchOne(
            "SELECT AVG(retrieval_seconds) as avg FROM retrieval_logs WHERE retrieval_seconds IS NOT NULL"
        );
        return $result['avg'] ? round($result['avg']) : null;
    }

    public function getAverageTimeByUserId($userId) {
        $result = $this->db->fetchOne(
            "SELECT AVG(retrieval_seconds) AS avg FROM retrieval_logs WHERE user_id = ? AND retrieval_seconds IS NOT NULL",
            [$userId]
        );
        return $result['avg'] ? round($result['avg']) : null;
    }

    /**
     * Get average retrieval time for a specific report
     */
    public function getAvgForReport($reportId) {
        $result = $this->db->fetchOne(
            "SELECT AVG(retrieval_seconds) as avg FROM retrieval_logs WHERE report_id = ? AND retrieval_seconds IS NOT NULL",
            [$reportId]
        );
        return $result['avg'] ? round($result['avg']) : null;
    }
}