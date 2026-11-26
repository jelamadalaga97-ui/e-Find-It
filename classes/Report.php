<?php
/**
 * EFindIt - Report Model
 */

require_once __DIR__ . '/../includes/functions.php';

class Report {
    private $db;

    public function __construct() {
        $this->db = db();
    }

    /**
     * Find report by ID
     */
    public function findById($id) {
        return $this->db->fetchOne("SELECT * FROM reports WHERE id = ?", [$id]);
    }

    /**
     * Get all reports with optional search
     */
    public function getAll($search = '', $orderBy = 'id DESC', $limit = null, $offset = null, $submittedOnly = false) {
        if (!in_array($orderBy, ['id DESC', 'id ASC', 'teacher ASC', 'teacher DESC', 'created_at DESC'], true)) {
            throw new InvalidArgumentException('Invalid report ordering.');
        }

        $sql = "SELECT * FROM reports";
        $params = [];

        if ($submittedOnly) {
            $sql .= " WHERE date_submitted IS NOT NULL AND TRIM(CAST(date_submitted AS CHAR)) <> ''";
        }

        if ($search) {
            $searchTerm = "%$search%";
            $sql .= $submittedOnly ? " AND (" : " WHERE ";
            $sql .= "teacher LIKE ? OR report_type LIKE ? OR school_year LIKE ? OR status LIKE ? OR file_name LIKE ?";
            if ($submittedOnly) {
                $sql .= ")";
            }
            $params = array_merge($params, array_fill(0, 5, $searchTerm));
        }

        $sql .= " ORDER BY $orderBy";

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
     * Count reports with optional search
     */
    public function count($search = '', $submittedOnly = false) {
        $sql = "SELECT COUNT(*) as count FROM reports";
        $params = [];

        if ($submittedOnly) {
            $sql .= " WHERE date_submitted IS NOT NULL AND TRIM(CAST(date_submitted AS CHAR)) <> ''";
        }

        if ($search) {
            $searchTerm = "%$search%";
            $sql .= $submittedOnly ? " AND (" : " WHERE ";
            $sql .= "teacher LIKE ? OR report_type LIKE ? OR school_year LIKE ? OR status LIKE ? OR file_name LIKE ?";
            if ($submittedOnly) {
                $sql .= ")";
            }
            $params = array_merge($params, array_fill(0, 5, $searchTerm));
        }

        $result = $this->db->fetchOne($sql, $params);
        return (int)$result['count'];
    }

    public function getAllForTeacher(int $userId, string $search = '', $limit = null, $offset = null) {
        if ($userId < 1) {
            return [];
        }

        $sql = 'SELECT * FROM reports WHERE user_id = ?';
        $params = [$userId];

        if ($search !== '') {
            $sql .= ' AND (teacher LIKE ? OR report_type LIKE ? OR school_year LIKE ? OR status LIKE ? OR file_name LIKE ?)';
            $searchTerm = '%' . $search . '%';
            $params = array_merge($params, array_fill(0, 5, $searchTerm));
        }

        $sql .= ' ORDER BY id DESC';
        if ($limit !== null) {
            $sql .= ' LIMIT ?';
            $params[] = (int)$limit;
        }
        if ($offset !== null && $limit !== null) {
            $sql .= ' OFFSET ?';
            $params[] = (int)$offset;
        }

        return $this->db->fetchAll($sql, $params);
    }

    public function countForTeacher(int $userId, string $search = ''): int {
        if ($userId < 1) {
            return 0;
        }

        $sql = 'SELECT COUNT(*) AS count FROM reports WHERE user_id = ?';
        $params = [$userId];

        if ($search !== '') {
            $sql .= ' AND (teacher LIKE ? OR report_type LIKE ? OR school_year LIKE ? OR status LIKE ? OR file_name LIKE ?)';
            $searchTerm = '%' . $search . '%';
            $params = array_merge($params, array_fill(0, 5, $searchTerm));
        }

        return (int)$this->db->fetchOne($sql, $params)['count'];
    }

    public function findTeacherOwnerId(string $teacherName): ?int {
        $matches = $this->db->fetchAll(
            "SELECT id FROM users
             WHERE role = 'teacher' AND status = 'active'
               AND (LOWER(TRIM(fullname)) = LOWER(TRIM(?))
                    OR LOWER(TRIM(username)) = LOWER(TRIM(?)))
             LIMIT 2",
            [$teacherName, $teacherName]
        );

        return count($matches) === 1 ? (int)$matches[0]['id'] : null;
    }

    /**
     * Create new report
     */
    public function create($data) {
        return $this->db->insert('reports', $data);
    }

    /**
     * Update report
     */
    public function update($id, $data) {
        return $this->db->update('reports', $data, 'id = ?', [$id]);
    }

    /**
     * Delete report
     */
    public function delete($id) {
        return $this->db->delete('reports', 'id = ?', [$id]);
    }

    /**
     * Get statistics
     */
    public function getStats($where = '', $params = [], $submittedOnly = false) {
        $whereClause = $where ? $where : '1=1';

        if ($submittedOnly) {
            $whereClause = $whereClause === '1=1'
                ? "date_submitted IS NOT NULL AND TRIM(CAST(date_submitted AS CHAR)) <> ''"
                : $whereClause . " AND date_submitted IS NOT NULL AND TRIM(CAST(date_submitted AS CHAR)) <> ''";
        }

        return [
            'total' => $this->db->count('reports', $whereClause, $params),
            'complete' => $this->db->count('reports', $whereClause . " AND status = 'Complete'", $params),
            'pending' => $this->db->count('reports', $whereClause . " AND status = 'Pending'", $params),
            'revision' => $this->db->count('reports', $whereClause . " AND status = 'For Revision'", $params)
        ];
    }

    /**
     * Get top teachers by report count
     */
    public function getTopTeachers($limit = 5) {
        return $this->db->fetchAll(
            "SELECT teacher, COUNT(*) as count FROM reports GROUP BY teacher ORDER BY count DESC LIMIT ?",
            [$limit]
        );
    }

    /**
     * Get reports by status
     */
    public function getByStatus($status) {
        return $this->db->fetchAll("SELECT * FROM reports WHERE status = ? ORDER BY id DESC", [$status]);
    }

    /**
     * Get count in last N days
     */
    public function getCountLastDays($days, $submittedOnly = false) {
        $where = "date_submitted >= DATE_SUB(CURDATE(), INTERVAL ? DAY)";

        if ($submittedOnly) {
            $where .= " AND date_submitted IS NOT NULL AND TRIM(CAST(date_submitted AS CHAR)) <> ''";
        }

        return $this->db->count('reports', $where, [$days]);
    }

    /**
     * Get monthly report counts for chart
     */
    public function getMonthlyCounts($months = 6, $submittedOnly = false, $where = '', $whereParams = []) {
        $conditions = ["date_submitted >= DATE_SUB(CURDATE(), INTERVAL ? MONTH)"];
        $params = [(int)$months];

        if ($submittedOnly) {
            $conditions[] = "date_submitted IS NOT NULL AND TRIM(CAST(date_submitted AS CHAR)) <> ''";
        }
        if ($where !== '') {
            $conditions[] = '(' . $where . ')';
            $params = array_merge($params, $whereParams);
        }

        return $this->db->fetchAll(
            "SELECT DATE_FORMAT(date_submitted, '%b %Y') as month, COUNT(*) as count 
             FROM reports 
             WHERE " . implode(' AND ', $conditions) . "
             GROUP BY YEAR(date_submitted), MONTH(date_submitted)
             ORDER BY date_submitted ASC",
            $params
        );
    }

    /**
     * Get status distribution for chart
     */
    public function getStatusDistribution($submittedOnly = false, $where = '', $params = []) {
        $sql = "SELECT status, COUNT(*) as count FROM reports";
        $conditions = [];

        if ($submittedOnly) {
            $conditions[] = "date_submitted IS NOT NULL AND TRIM(CAST(date_submitted AS CHAR)) <> ''";
        }

        if ($where !== '') {
            $conditions[] = '(' . $where . ')';
        }
        if ($conditions !== []) {
            $sql .= ' WHERE ' . implode(' AND ', $conditions);
        }
        $sql .= " GROUP BY status";

        return $this->db->fetchAll($sql, $params);
    }

    /**
     * Get completion rate for a teacher
     */
    public function getCompletionRate($teacher) {
        $total = $this->db->count('reports', "teacher = ?", [$teacher]);
        if ($total === 0) return 0;
        $complete = $this->db->count('reports', "teacher = ? AND status = 'Complete'", [$teacher]);
        return round(($complete / $total) * 100);
    }
}