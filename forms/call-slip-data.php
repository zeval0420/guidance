<?php

const CALL_SLIP_TYPES = ['Routine', 'Referral', 'Individual', 'Group'];
const CALL_SLIP_CODE = 'PSHS-00-F-GCU-04-Ver02-Rev0-02/01/20';
const CALL_SLIP_STUDENT_LIMIT = 5;

function call_slip_escape($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function call_slip_input(array $input, string $key, string $default = ''): string
{
    return is_string($input[$key] ?? null) ? trim($input[$key]) : $default;
}

function call_slip_sections(mysqli $conn): array
{
    $sections = [];
    $rows = $conn->query('SELECT DISTINCT grade, section FROM section ORDER BY CAST(grade AS UNSIGNED), section');
    foreach ($rows as $row) {
        $sections[$row['grade']][] = $row['section'];
    }
    return $sections;
}

function call_slip_read(array $input): array
{
    $fields = [];
    foreach (['campus', 'slip_date', 'slip_time', 'consult_type', 'session_start', 'session_end', 'requested_by', 'noted_by'] as $key) {
        $fields[$key] = call_slip_input($input, $key);
    }
    $fields['students'] = [];
    for ($i = 0; $i < CALL_SLIP_STUDENT_LIMIT; $i++) {
        $row = $input['students'][$i] ?? [];
        $row = is_array($row) ? $row : [];
        $fields['students'][] = [
            'name' => call_slip_input($row, 'name'),
            'grade' => call_slip_input($row, 'grade'),
            'section' => call_slip_input($row, 'section'),
        ];
    }
    return $fields;
}

function call_slip_errors(array $slip, array $sections): array
{
    $errors = [];
    if ($slip['campus'] === '' || mb_strlen($slip['campus']) > 120) {
        $errors[] = 'Enter a campus name of up to 120 characters.';
    }
    $date = $slip['slip_date'];
    $parsedDate = preg_match('/^[1-9]\d{3}-\d{2}-\d{2}$/D', $date)
        ? DateTimeImmutable::createFromFormat('!Y-m-d', $date) : false;
    if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date) {
        $errors[] = 'Enter a valid slip date.';
    }
    if (!in_array($slip['consult_type'], CALL_SLIP_TYPES, true)) {
        $errors[] = 'Select one type of counseling.';
    }
    $validTime = static fn($time) => preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $time);
    if (!$validTime($slip['slip_time'])) {
        $errors[] = 'Enter a valid slip time.';
    }
    if (!$validTime($slip['session_start']) || !$validTime($slip['session_end'])) {
        $errors[] = 'Enter both counseling session times.';
    } elseif ($slip['session_end'] < $slip['session_start']) {
        $errors[] = 'Session end must be at or after session start.';
    }
    if (mb_strlen($slip['requested_by']) > 160 || mb_strlen($slip['noted_by']) > 160) {
        $errors[] = 'Use up to 160 characters for each staff name.';
    }
    foreach ($slip['students'] as $index => $row) {
        if ($index !== 0 && $row['name'] === '' && $row['grade'] === '' && $row['section'] === '') {
            continue;
        }
        $number = $index + 1;
        if ($row['name'] === '' || mb_strlen($row['name']) > 160) {
            $errors[] = "Enter a name of up to 160 characters for student $number.";
        }
        if (!in_array($row['section'], $sections[$row['grade']] ?? [], true)) {
            $errors[] = "Select a valid grade and section for student $number.";
        }
    }
    return $errors;
}

function call_slip_ensure_table(mysqli $conn): void
{
    try {
        $conn->query('SELECT 1 FROM guidance_call_slips LIMIT 0');
    } catch (mysqli_sql_exception $error) {
        if ($error->getCode() !== 1146) {
            throw $error;
        }
        $conn->query(file_get_contents(__DIR__ . '/../guidance_call_slips.sql'));
    }
}

function call_slip_insert(mysqli $conn, array $slip, string $requestKey): void
{
    call_slip_ensure_table($conn);
    $students = array_values(array_filter($slip['students'], static fn($row) => $row['name'] !== ''));
    $studentsJson = json_encode($students, JSON_THROW_ON_ERROR);
    $conn->execute_query(
        'INSERT INTO guidance_call_slips
            (request_key, campus, slip_date, slip_time, consult_type, students_json, session_start, session_end, requested_by, noted_by)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
         ON DUPLICATE KEY UPDATE id = id',
        [$requestKey, $slip['campus'], $slip['slip_date'], $slip['slip_time'], $slip['consult_type'],
            $studentsJson, $slip['session_start'], $slip['session_end'], $slip['requested_by'], $slip['noted_by']]
    );
}

function call_slip_admin_session(): void
{
    $asset_base = '../';
    header('Cache-Control: no-store');
    require __DIR__ . '/../helperFiles/session_handler.php';
    if (($_SESSION['role'] ?? '') !== 'admin') {
        header('Location: ../index.php?redirect=call-slip-dashboard.php');
        exit;
    }
}

function call_slip_admin_access(mysqli $conn): void
{
    require_once __DIR__ . '/../helperFiles/admin_roles.php';
    if (!guidance_is_admin($conn, $_SESSION['employeeID'] ?? '')) {
        http_response_code(403);
        exit('Guidance administrator access is required.');
    }
}
