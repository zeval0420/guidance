<?php
require_once __DIR__ . '/call-slip-data.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    echo '[]';
    exit;
}

session_start(['read_and_close' => true]);
$csrf = $_SESSION['call_slip_csrf'] ?? '';
if ($csrf === '' || !hash_equals($csrf, call_slip_input($_POST, 'csrf'))) {
    http_response_code(403);
    echo '[]';
    exit;
}

$term = call_slip_input($_POST, 'q');
if (mb_strlen($term) < 3 || mb_strlen($term) > 80 || !preg_match("/^[\\p{L}\\p{M} .,'’\\-]+$/uD", $term)) {
    echo '[]';
    exit;
}

require __DIR__ . '/../../credentials/db_connection.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $prefix = preg_replace('/[,\s]+/u', ' ', $term) . '%';
    $rows = $conn->execute_query(
        "SELECT DISTINCT CONCAT_WS(', ', NULLIF(s.lastname, ''), NULLIF(s.firstname, '')) AS name
           FROM student s
           JOIN student_directory d ON d.LRN = s.LRN AND d.sy = (SELECT MAX(sy) FROM student_directory)
          WHERE CONCAT_WS(' ', CONVERT(s.lastname USING utf8mb4), CONVERT(s.firstname USING utf8mb4)) COLLATE utf8mb4_general_ci LIKE ?
             OR CONCAT_WS(' ', CONVERT(s.firstname USING utf8mb4), CONVERT(s.lastname USING utf8mb4)) COLLATE utf8mb4_general_ci LIKE ?
          ORDER BY name LIMIT 6",
        [$prefix, $prefix]
    );
    echo json_encode(array_column($rows->fetch_all(MYSQLI_ASSOC), 'name'), JSON_INVALID_UTF8_SUBSTITUTE);
} catch (mysqli_sql_exception $error) {
    error_log('Guidance Call Slip student suggestions: ' . $error->getMessage());
    http_response_code(503);
    echo '[]';
}
