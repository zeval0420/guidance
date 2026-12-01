<?php
require_once __DIR__ . '/call-slip-data.php';
header('Cache-Control: no-store');

session_start();
$_SESSION['call_slip_csrf'] ??= bin2hex(random_bytes(32));
$csrf = $_SESSION['call_slip_csrf'];
session_write_close();

require __DIR__ . '/../../credentials/db_connection.php';
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$formTitle = 'Guidance Call Slip';
$formCode = CALL_SLIP_CODE;
$formMode = 'submit';
$formInstructions = 'Complete the slip and submit it to Guidance for approval.';
$submitted = ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
$slip = call_slip_read($submitted ? $_POST : ['campus' => 'Ilocos Region Campus']);
$requestKey = $submitted ? call_slip_input($_POST, 'request_key') : bin2hex(random_bytes(16));
$sections = [];
$errors = [];

try {
    $sections = call_slip_sections($conn);
    if ($submitted) {
        if (!hash_equals($csrf, call_slip_input($_POST, 'csrf')) || !preg_match('/^[a-f0-9]{32}$/D', $requestKey)) {
            http_response_code(403);
            $errors[] = 'This form session expired. Review your entries and submit again.';
            $requestKey = bin2hex(random_bytes(16));
        } else {
            $errors = call_slip_errors($slip, $sections);
            if (!$errors) {
                call_slip_insert($conn, $slip, $requestKey);
                header('Location: call-slip.php?submitted=1', true, 303);
                exit;
            }
            http_response_code(422);
        }
    }
} catch (mysqli_sql_exception | JsonException $error) {
    error_log('Guidance Call Slip: ' . $error->getMessage());
    http_response_code(503);
    $errors[] = 'The call slip could not be saved or loaded. Please try again.';
}

require __DIR__ . '/form-start.php';
?>
<?php if ($errors): ?>
    <div class="form-feedback form-feedback-error" role="alert">
        <ul>
            <?php foreach ($errors as $error): ?>
                <li><?= call_slip_escape($error) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php elseif (($_GET['submitted'] ?? '') === '1'): ?>
    <p class="form-feedback" role="status">Call slip submitted to Guidance for approval.</p>
<?php endif; ?>

<input type="hidden" name="csrf" value="<?= call_slip_escape($csrf) ?>">
<input type="hidden" name="request_key" value="<?= call_slip_escape($requestKey) ?>">

<div class="form-grid form-grid-three">
    <label class="form-field">
        <span>Campus</span>
        <input type="text" name="campus" value="<?= call_slip_escape($slip['campus']) ?>" maxlength="120" required>
    </label>
    <label class="form-field">
        <span>Slip date</span>
        <input type="date" name="slip_date" value="<?= call_slip_escape($slip['slip_date']) ?>" required>
    </label>
    <label class="form-field">
        <span>Slip time</span>
        <input type="time" name="slip_time" value="<?= call_slip_escape($slip['slip_time']) ?>" required>
    </label>
</div>

<fieldset class="form-section">
    <legend>Type of Counseling</legend>
    <div class="form-grid">
        <?php foreach (CALL_SLIP_TYPES as $type): ?>
            <label class="call-slip-choice">
                <input type="radio" name="consult_type" value="<?= $type ?>" required<?= $slip['consult_type'] === $type ? ' checked' : '' ?>>
                <?= $type ?>
            </label>
        <?php endforeach; ?>
    </div>
</fieldset>

<fieldset class="form-section">
    <legend>Students</legend>
    <p class="call-slip-field-help">Type at least three letters for name suggestions, or enter the name manually.</p>
    <?php foreach ($slip['students'] as $index => $row): ?>
        <?php $number = $index + 1; $required = $index === 0 ? ' required' : ''; ?>
        <div class="form-grid form-grid-three" data-call-student>
            <div class="form-field">
                <label for="call-student-<?= $number ?>">Student <?= $number ?> name</label>
                <input type="text" id="call-student-<?= $number ?>" name="students[<?= $index ?>][name]" data-student-name
                    list="call-students-<?= $number ?>" value="<?= call_slip_escape($row['name']) ?>" maxlength="160"<?= $required ?>>
                <datalist id="call-students-<?= $number ?>"></datalist>
            </div>
            <div class="form-field">
                <label for="call-grade-<?= $number ?>">Student <?= $number ?> grade level</label>
                <select id="call-grade-<?= $number ?>" name="students[<?= $index ?>][grade]" data-student-grade<?= $required ?>>
                    <option value="">Select grade</option>
                    <?php foreach ($sections as $grade => $unused): ?>
                        <option value="<?= call_slip_escape($grade) ?>"<?= (string) $grade === $row['grade'] ? ' selected' : '' ?>>
                            Grade <?= call_slip_escape($grade) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-field">
                <label for="call-section-<?= $number ?>">Student <?= $number ?> section</label>
                <select id="call-section-<?= $number ?>" name="students[<?= $index ?>][section]" data-student-section<?= $required ?>>
                    <option value="">Select section</option>
                    <?php foreach ($sections as $grade => $names): ?>
                        <optgroup label="Grade <?= call_slip_escape($grade) ?>" data-grade="<?= call_slip_escape($grade) ?>">
                            <?php foreach ($names as $section): ?>
                                <option value="<?= call_slip_escape($section) ?>"<?= (string) $grade === $row['grade'] && $section === $row['section'] ? ' selected' : '' ?>>
                                    <?= call_slip_escape($section) ?>
                                </option>
                            <?php endforeach; ?>
                        </optgroup>
                    <?php endforeach; ?>
                </select>
            </div>
        </div>
    <?php endforeach; ?>
</fieldset>

<fieldset class="form-section">
    <legend>Counseling Session Time</legend>
    <div class="form-grid">
        <label class="form-field">
            <span>Session start</span>
            <input type="time" name="session_start" value="<?= call_slip_escape($slip['session_start']) ?>" required>
        </label>
        <label class="form-field">
            <span>Session end</span>
            <input type="time" name="session_end" value="<?= call_slip_escape($slip['session_end']) ?>" required>
        </label>
    </div>
</fieldset>

<div class="form-grid">
    <label class="form-field">
        <span>Requested by (Guidance Counselor)</span>
        <input type="text" name="requested_by" value="<?= call_slip_escape($slip['requested_by']) ?>" maxlength="160">
    </label>
    <label class="form-field">
        <span>Noted by (Teacher In Charge)</span>
        <input type="text" name="noted_by" value="<?= call_slip_escape($slip['noted_by']) ?>" maxlength="160">
    </label>
</div>

<div class="guidance-form-actions">
    <button class="btn-liquid" type="submit"<?= !$sections ? ' disabled' : '' ?>>Submit to Guidance</button>
</div>
<script src="call-slip.js" defer></script>

<?php require __DIR__ . '/form-end.php'; ?>
