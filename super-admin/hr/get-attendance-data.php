<?php
declare(strict_types=1);

// No output before JSON
require_once '../settings.php';

header('Content-Type: application/json; charset=utf-8');

function respond(array $payload, int $status = 200): void
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_UNICODE);
    exit;
}

function get_int(string $k, int $default = 0): int
{
    $v = $_GET[$k] ?? $default;
    if (is_array($v))
        return $default;
    return (int) $v;
}

function get_str(string $k, string $default = ''): string
{
    $v = $_GET[$k] ?? $default;
    if (!is_string($v))
        return $default;
    return trim($v);
}

function valid_date(?string $v): ?string
{
    if (!$v)
        return null;
    $v = trim($v);
    if ($v === '')
        return null;
    $dt = DateTime::createFromFormat('Y-m-d', $v);
    if (!$dt || $dt->format('Y-m-d') !== $v)
        return null;
    return $v;
}

try {
    // DataTables params
    $draw = get_int('draw', 1);
    $start = max(0, get_int('start', 0));
    $length = get_int('length', 10);
    if ($length <= 0)
        $length = 10;
    if ($length > 500)
        $length = 500;

    // DataTables sends the search box as search[value]
    $search = is_array($_GET['search'] ?? null) ? trim((string) ($_GET['search']['value'] ?? '')) : get_str('search', '');
    $start_date = valid_date($_GET['start_date'] ?? null);
    $end_date = valid_date($_GET['end_date'] ?? null);

    $department_id = get_int('department_id', 0);
    $status = strtolower(get_str('status', ''));

    $allowedStatus = ['present', 'absent', 'late', 'half-day'];
    if ($status !== '' && !in_array($status, $allowedStatus, true)) {
        $status = '';
    }

    // Base FROM/JOIN
    $from = "
    FROM staffs_attendance a
    JOIN staffs s ON a.staff_id = s.id
    LEFT JOIN departments dp ON dp.id = COALESCE(s.department_id, (SELECT dz.department_id FROM designations dz WHERE dz.id = s.designation_id))
  ";

    // Filters
    $where = "WHERE 1=1";
    $params = [];

    if ($search !== '') {
        $where .= " AND (s.first_name LIKE ? OR s.last_name LIKE ? OR CONCAT(s.first_name, ' ', s.last_name) LIKE ? OR dp.department LIKE ? OR a.status LIKE ?)";
        $like = '%' . addcslashes($search, '%_\\') . '%';
        array_push($params, $like, $like, $like, $like, $like);
    }

    if ($start_date && $end_date) {
        $where .= " AND a.date BETWEEN ? AND ?";
        $params[] = $start_date;
        $params[] = $end_date;
    } elseif ($start_date) {
        $where .= " AND a.date >= ?";
        $params[] = $start_date;
    } elseif ($end_date) {
        $where .= " AND a.date <= ?";
        $params[] = $end_date;
    }

    if ($department_id > 0) {
        $where .= " AND dp.id = ?";
        $params[] = $department_id;
    }

    if ($status !== '') {
        $where .= " AND a.status = ?";
        $params[] = $status;
    }

    // 1) Total records (NO filters)
    $stmtTotal = $pdo->query("SELECT COUNT(*) {$from}");
    $recordsTotal = (int) $stmtTotal->fetchColumn();

    // 2) Filtered records (WITH filters)
    $stmtFiltered = $pdo->prepare("SELECT COUNT(*) {$from} {$where}");
    $stmtFiltered->execute($params);
    $recordsFiltered = (int) $stmtFiltered->fetchColumn();

    // Column order clicked in the table (whitelisted)
    $sortable = [0 => 'a.date', 1 => 's.first_name', 2 => 'dp.department', 3 => 'a.status',
        4 => 'a.check_in', 5 => 'a.check_out', 6 => 'a.working_hours'];
    $orderCol = (int) ($_GET['order'][0]['column'] ?? 0);
    $orderDir = strtolower((string) ($_GET['order'][0]['dir'] ?? 'desc')) === 'asc' ? 'ASC' : 'DESC';
    $orderBy = ($sortable[$orderCol] ?? 'a.date') . " {$orderDir}, a.date DESC, s.first_name";

    // 3) Fetch page rows
    $sql = "
    SELECT a.*, s.first_name, s.last_name, dp.department
    {$from}
    {$where}
    ORDER BY {$orderBy}
    LIMIT ?, ?
  ";

    $stmt = $pdo->prepare($sql);

    // Filter values first, then the page offset and size (all positional:
    // PDO refuses a query that mixes ? and :named placeholders).
    $i = 1;
    foreach ($params as $p) {
        $stmt->bindValue($i++, $p);
    }
    $stmt->bindValue($i++, $start, PDO::PARAM_INT);
    $stmt->bindValue($i, $length, PDO::PARAM_INT);

    $stmt->execute();
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $formatted = [];
    foreach ($rows as $row) {
        $status_class = '';
        switch (strtolower((string) $row['status'])) {
            case 'present':
                $status_class = 'status-present';
                break;
            case 'absent':
                $status_class = 'status-absent';
                break;
            case 'late':
                $status_class = 'status-late';
                break;
            case 'half-day':
                $status_class = 'status-half-day';
                break;
        }

        $formatted[] = [
            'date' => $row['date'] ? date('M d, Y', strtotime((string) $row['date'])) : '-',
            'employee' => htmlspecialchars(trim(($row['first_name'] ?? '') . ' ' . ($row['last_name'] ?? ''))),
            'department' => htmlspecialchars((string) ($row['department'] ?? '')) ?: '-',
            'status' => '<span class="attendance-status ' . $status_class . '">' . ucfirst((string) $row['status']) . '</span>',
            'check_in' => !empty($row['check_in']) ? date('h:i A', strtotime((string) $row['check_in'])) : '-',
            'check_out' => !empty($row['check_out']) ? date('h:i A', strtotime((string) $row['check_out'])) : '-',
            'working_hours' => !empty($row['working_hours']) ? htmlspecialchars((string) $row['working_hours']) . ' hrs' : '-',
            'actions' => '
        <button class="btn btn-sm btn-outline-primary edit-attendance"
          data-id="' . (int) $row['id'] . '"
          data-staff="' . (int) $row['staff_id'] . '"
          data-date="' . htmlspecialchars((string) $row['date']) . '"
          data-status="' . htmlspecialchars((string) $row['status']) . '"
          data-checkin="' . htmlspecialchars((string) ($row['check_in'] ?? '')) . '"
          data-checkout="' . htmlspecialchars((string) ($row['check_out'] ?? '')) . '">
          <i class="fe fe-edit"></i>
        </button>'
        ];
    }

    respond([
        'draw' => $draw,
        'recordsTotal' => $recordsTotal,
        'recordsFiltered' => $recordsFiltered,
        'data' => $formatted
    ]);

} catch (Throwable $e) {
    error_log('get-attendance-data.php error: ' . $e->getMessage());
    respond([
        'error' => true,
        'message' => 'An error occurred while fetching attendance data'
    ], 500);
}