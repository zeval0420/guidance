<?php
require_once __DIR__ . '/call-slip-data.php';
call_slip_admin_session();

require __DIR__ . '/../../credentials/db_connection.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
call_slip_admin_access($conn);
session_write_close();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$slip = null;
try {
    if ($id) {
        call_slip_ensure_table($conn);
        $slip = $conn->execute_query(
            'SELECT * FROM guidance_call_slips WHERE id = ? AND approved_at IS NOT NULL',
            [$id]
        )->fetch_assoc();
    }
} catch (mysqli_sql_exception $error) {
    error_log('Call Slip print: ' . $error->getMessage());
    http_response_code(503);
    exit('Call slip printing is temporarily unavailable.');
}
if (!$slip) {
    http_response_code(404);
    exit('Approved call slip not found.');
}

$students = json_decode($slip['students_json'], true) ?? [];
$formTitle = 'Guidance Call Slip';
$formInstructions = '';
$formMode = 'display';
$dashboardLink = true;
require __DIR__ . '/form-start.php';
?>
<div class="call-slip-print">
    <dl class="form-grid form-grid-three">
        <div><dt>Campus</dt><dd><?= call_slip_escape($slip['campus']) ?></dd></div>
        <div><dt>Slip date</dt><dd><?= call_slip_escape($slip['slip_date']) ?></dd></div>
        <div><dt>Slip time</dt><dd><?= call_slip_escape(substr($slip['slip_time'], 0, 5)) ?></dd></div>
    </dl>

    <section class="call-slip-print-section">
        <h2>Type of Counseling</h2>
        <div class="form-grid">
            <?php foreach (CALL_SLIP_TYPES as $type): ?>
                <label class="call-slip-choice">
                    <input type="checkbox" disabled<?= $slip['consult_type'] === $type ? ' checked' : '' ?>>
                    <?= $type ?>
                </label>
            <?php endforeach; ?>
        </div>
    </section>

    <section class="call-slip-print-section">
        <h2>Students</h2>
        <ol>
            <?php foreach ($students as $student): ?>
                <li><?= call_slip_escape($student['name']) ?> · Grade <?= call_slip_escape($student['grade']) ?> · <?= call_slip_escape($student['section']) ?></li>
            <?php endforeach; ?>
        </ol>
    </section>

    <section class="call-slip-print-section">
        <h2>Counseling Session Time</h2>
        <dl class="form-grid">
            <div><dt>Start</dt><dd><?= call_slip_escape(substr($slip['session_start'], 0, 5)) ?></dd></div>
            <div><dt>End</dt><dd><?= call_slip_escape(substr($slip['session_end'], 0, 5)) ?></dd></div>
        </dl>
    </section>

    <div class="form-grid form-signatures">
        <div>
            <dl>
                <dt>Requested by (Guidance Counselor)</dt>
                <dd><?= call_slip_escape($slip['requested_by']) ?></dd>
            </dl>
            <div class="signature-line">Counselor signature</div>
        </div>
        <div>
            <dl>
                <dt>Noted by (Teacher In Charge)</dt>
                <dd><?= call_slip_escape($slip['noted_by']) ?></dd>
            </dl>
            <div class="signature-line">Teacher signature</div>
        </div>
    </div>

    <dl class="form-grid">
        <div><dt>Approved by</dt><dd><?= call_slip_escape($slip['approved_by']) ?></dd></div>
        <div><dt>Approved at</dt><dd><?= call_slip_escape($slip['approved_at']) ?></dd></div>
    </dl>
</div>
<p class="guidance-form-code"><?= call_slip_escape(CALL_SLIP_CODE) ?></p>
<div class="guidance-form-actions call-slip-print-actions">
    <button class="btn-liquid" type="button" onclick="window.print()">Print form</button>
</div>
<?php require __DIR__ . '/form-end.php'; ?>
