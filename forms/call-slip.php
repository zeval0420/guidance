<?php
$formTitle = 'Guidance Call Slip';
$formCode = 'PSHS-00-F-GCU-04-Ver02-Rev0-02/01/20';
require __DIR__ . '/form-start.php';
?>

<div class="form-grid form-grid-three">
    <div class="form-field">
        <label for="call-campus">Campus</label>
        <input type="text" id="call-campus" value="Ilocos Region Campus" maxlength="120" required>
    </div>
    <div class="form-field">
        <label for="call-date">Slip date</label>
        <input type="date" id="call-date" required>
    </div>
    <div class="form-field">
        <label for="call-time">Slip time</label>
        <input type="time" id="call-time" required>
    </div>
</div>

<fieldset class="form-section">
    <legend>Type of Counseling</legend>
    <div class="form-grid">
        <?php foreach (['Routine', 'Referral', 'Individual', 'Group'] as $type): ?>
            <label for="call-type-<?= strtolower($type) ?>">
                <input type="checkbox" id="call-type-<?= strtolower($type) ?>" data-call-type>
                <?= $type ?>
            </label>
        <?php endforeach; ?>
    </div>
</fieldset>

<fieldset class="form-section">
    <legend>Students</legend>
    <?php for ($student = 1; $student <= 5; $student++): ?>
        <div class="form-grid" data-call-student>
            <div class="form-field">
                <label for="call-student-<?= $student ?>">Student <?= $student ?> name</label>
                <input type="text" id="call-student-<?= $student ?>" maxlength="160"<?= $student === 1 ? ' required' : '' ?>>
            </div>
            <div class="form-field">
                <label for="call-grade-section-<?= $student ?>">Student <?= $student ?> grade &amp; section</label>
                <input type="text" id="call-grade-section-<?= $student ?>" maxlength="80"<?= $student === 1 ? ' required' : '' ?>>
            </div>
        </div>
    <?php endfor; ?>
</fieldset>

<fieldset class="form-section">
    <legend>Counseling Session Time</legend>
    <div class="form-grid">
        <div class="form-field">
            <label for="call-session-start">Session start</label>
            <input type="time" id="call-session-start" required>
        </div>
        <div class="form-field">
            <label for="call-session-end">Session end</label>
            <input type="time" id="call-session-end" required>
        </div>
    </div>
</fieldset>

<div class="form-grid">
    <div class="form-field">
        <label for="call-requested-by">Requested by (Guidance Counselor)</label>
        <input type="text" id="call-requested-by" maxlength="160">
        <div class="signature-line">Counselor signature</div>
    </div>
    <div class="form-field">
        <label for="call-noted-by">Noted by (Teacher In Charge)</label>
        <input type="text" id="call-noted-by" maxlength="160">
        <div class="signature-line">Teacher signature</div>
    </div>
</div>

<script>
(() => {
    const counselingTypes = Array.from(document.querySelectorAll('[data-call-type]'));
    const studentRows = document.querySelectorAll('[data-call-student]');
    const sessionStart = document.getElementById('call-session-start');
    const sessionEnd = document.getElementById('call-session-end');

    validateGuidanceForm(() => {
        const hasCounselingType = counselingTypes.some(option => option.checked);
        counselingTypes[0].setCustomValidity(hasCounselingType ? '' : 'Select at least one counseling type.');

        studentRows.forEach(row => {
            const [name, gradeSection] = row.querySelectorAll('input');
            const hasName = name.value.trim() !== '';
            const hasGradeSection = gradeSection.value.trim() !== '';
            name.setCustomValidity((name.required || hasGradeSection) && !hasName ? 'Enter the student name.' : '');
            gradeSection.setCustomValidity((gradeSection.required || hasName) && !hasGradeSection
                ? 'Enter the student grade and section.'
                : '');
        });

        sessionEnd.setCustomValidity(sessionStart.value && sessionEnd.value && sessionEnd.value < sessionStart.value
            ? 'Session end must be at or after session start.'
            : '');
    });
})();
</script>

<?php require __DIR__ . '/form-end.php'; ?>
