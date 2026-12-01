<?php
require_once __DIR__ . '/call-slip-data.php';
call_slip_admin_session();

require __DIR__ . '/../../credentials/db_connection.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
call_slip_admin_access($conn);

$_SESSION['call_slip_review_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['call_slip_review_csrf'];
$reviewer = $_SESSION['username'] ?? $_SESSION['employeeID'];
session_write_close();

$formTitle = 'Call Slip Dashboard';
$formInstructions = '';
$formMode = 'display';
$widePage = true;
$pageSize = 25;
$page = filter_input(INPUT_GET, 'page', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 1000000]]) ?: 1;
$offset = ($page - 1) * $pageSize;
$rows = [];
$error = '';

try {
    call_slip_ensure_table($conn);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if (!hash_equals($csrf, call_slip_input($_POST, 'csrf'))) {
            http_response_code(403);
            $error = 'Your session expired. Refresh the dashboard and try again.';
        } elseif (!$id || ($_POST['action'] ?? '') !== 'approve') {
            http_response_code(400);
            $error = 'Select a call slip to approve.';
        } else {
            $conn->execute_query(
                'UPDATE guidance_call_slips SET approved_at = CURRENT_TIMESTAMP, approved_by = ?
                  WHERE id = ? AND approved_at IS NULL',
                [$reviewer, $id]
            );
            $status = $conn->affected_rows === 1 ? 'approved' : 'unchanged';
            header('Location: call-slip-dashboard.php?page=' . $page . '&result=' . $status, true, 303);
            exit;
        }
    }

    $rows = $conn->execute_query(
        'SELECT id, campus, students_json, slip_date, slip_time, consult_type, session_start, session_end,
                requested_by, noted_by, approved_at, approved_by
           FROM guidance_call_slips ORDER BY id DESC LIMIT ? OFFSET ?',
        [$pageSize + 1, $offset]
    )->fetch_all(MYSQLI_ASSOC);
} catch (mysqli_sql_exception $exception) {
    error_log('Call Slip Dashboard: ' . $exception->getMessage());
    http_response_code(503);
    $error = 'The call slip dashboard is temporarily unavailable. Try again shortly.';
}

$hasNext = count($rows) > $pageSize;
$rows = array_slice($rows, 0, $pageSize);
require __DIR__ . '/form-start.php';
?>
<?php if ($error !== ''): ?>
    <p class="form-feedback form-feedback-error" role="alert"><?= call_slip_escape($error) ?></p>
<?php elseif (($_GET['result'] ?? '') === 'approved'): ?>
    <p class="form-feedback" role="status">Call slip approved. It is ready to print.</p>
<?php elseif (($_GET['result'] ?? '') === 'unchanged'): ?>
    <p class="form-feedback" role="status">This slip was already approved or is no longer available.</p>
<?php endif; ?>

<?php if ($rows): ?>
    <div class="call-slip-table-scroll" role="region" aria-label="Submitted call slips" tabindex="0">
        <table class="call-slip-table">
            <thead>
                <tr>
                    <th scope="col">Slip</th>
                    <th scope="col">Students</th>
                    <th scope="col">Counseling</th>
                    <th scope="col">Session time</th>
                    <th scope="col">Staff</th>
                    <th scope="col">Status</th>
                    <th scope="col">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rows as $row): ?>
                    <?php
                    $students = json_decode($row['students_json'], true) ?? [];
                    $approved = $row['approved_at'] !== null;
                    $id = (int) $row['id'];
                    ?>
                    <tr>
                        <td>
                            <strong>#<?= $id ?></strong><br>
                            <?= call_slip_escape($row['slip_date']) ?><br>
                            <?= call_slip_escape(substr($row['slip_time'], 0, 5)) ?><br>
                            <small><?= call_slip_escape($row['campus']) ?></small>
                        </td>
                        <td>
                            <ul class="call-slip-student-list">
                                <?php foreach ($students as $student): ?>
                                    <li><?= call_slip_escape($student['name']) ?>
                                        <small>Grade <?= call_slip_escape($student['grade']) ?> · <?= call_slip_escape($student['section']) ?></small>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </td>
                        <td><?= call_slip_escape($row['consult_type']) ?></td>
                        <td><?= call_slip_escape(substr($row['session_start'], 0, 5) . '–' . substr($row['session_end'], 0, 5)) ?></td>
                        <td>
                            <?php if ($row['requested_by'] !== ''): ?>
                                <div><small>Requested by</small><br><?= call_slip_escape($row['requested_by']) ?></div>
                            <?php endif; ?>
                            <?php if ($row['noted_by'] !== ''): ?>
                                <div><small>Noted by</small><br><?= call_slip_escape($row['noted_by']) ?></div>
                            <?php endif; ?>
                            <?php if ($row['requested_by'] === '' && $row['noted_by'] === ''): ?>—<?php endif; ?>
                        </td>
                        <td>
                            <span class="call-slip-status<?= $approved ? ' call-slip-approved' : '' ?>"><?= $approved ? 'Approved' : 'Pending' ?></span>
                            <?php if ($approved && $row['approved_by']): ?>
                                <small class="call-slip-approval-by"><?= call_slip_escape($row['approved_by']) ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($approved): ?>
                                <a class="btn-liquid" href="call-slip-print.php?id=<?= $id ?>" aria-label="Print slip <?= $id ?>">Print</a>
                            <?php else: ?>
                                <form method="post">
                                    <input type="hidden" name="csrf" value="<?= call_slip_escape($csrf) ?>">
                                    <input type="hidden" name="id" value="<?= $id ?>">
                                    <button class="btn-liquid" type="submit" name="action" value="approve" aria-label="Approve slip <?= $id ?>">Approve</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php elseif ($error === ''): ?>
    <p><?= $page === 1 ? 'No call slips have been submitted yet.' : 'No call slips on this page.' ?></p>
<?php endif; ?>

<?php if ($page > 1 || $hasNext): ?>
    <nav class="call-slip-pagination" aria-label="Call slip pages">
        <?php if ($page > 1): ?>
            <a class="btn-liquid" href="?page=<?= $page - 1 ?>">Previous</a>
        <?php endif; ?>
        <span>Page <?= $page ?></span>
        <?php if ($hasNext): ?>
            <a class="btn-liquid" href="?page=<?= $page + 1 ?>">Next</a>
        <?php endif; ?>
    </nav>
<?php endif; ?>
<?php require __DIR__ . '/form-end.php'; ?>
