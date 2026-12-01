<?php
$formTitle = 'Guidance Admission Slip';
$formCode = 'PSHS-00-F-GCU-05-Ver02-Rev0-02/01/20';
require __DIR__ . '/form-start.php';
?>
<div class="form-grid">
    <label class="form-field">
        <span>Campus</span>
        <input type="text" id="admission-campus" value="Ilocos Region Campus" maxlength="120" required>
    </label>
    <label class="form-field">
        <span>Name of Student</span>
        <input type="text" id="admission-student" maxlength="150" required>
    </label>
    <label class="form-field">
        <span>Grade &amp; Section</span>
        <input type="text" id="admission-grade-section" maxlength="80" required>
    </label>
    <label class="form-field">
        <span>Addressee</span>
        <input type="text" id="admission-addressee" maxlength="150" required>
    </label>
</div>

<fieldset class="form-section">
    <legend>Guidance Office Visit</legend>
    <div class="form-grid form-grid-three">
        <label class="form-field">
            <span>Visit Date</span>
            <input type="date" id="admission-visit-date" required>
        </label>
        <label class="form-field">
            <span>Start Time</span>
            <input type="time" id="admission-visit-start" required>
        </label>
        <label class="form-field">
            <span>End Time</span>
            <input type="time" id="admission-visit-end" required>
        </label>
    </div>
</fieldset>

<p>The student visited the Guidance Office on the date and during the times indicated above. Kindly excuse the student in your class/es during the said date and time. Thank you for your kind consideration.</p>

<fieldset class="form-section">
    <legend>Signatures</legend>
    <div class="form-grid form-signatures">
        <div>
            <label class="form-field">
                <span>Guidance Counselor / Life Coach / Wellness Facilitator</span>
                <input type="text" id="admission-issued-by" maxlength="150">
            </label>
            <div class="signature-line">Guidance Staff Signature</div>
        </div>
        <div>
            <label class="form-field">
                <span>Received by (Subject Teacher / Adviser)</span>
                <input type="text" id="admission-received-by" maxlength="150">
            </label>
            <div class="signature-line">Teacher / Adviser Signature</div>
        </div>
    </div>
</fieldset>

<script>
    const visitStart = document.getElementById('admission-visit-start');
    const visitEnd = document.getElementById('admission-visit-end');

    validateGuidanceForm(function () {
        const invalidTimeRange = visitStart.value && visitEnd.value && visitEnd.value < visitStart.value;
        visitEnd.setCustomValidity(invalidTimeRange ? 'End time must be at or after start time.' : '');
    });
</script>
<?php require __DIR__ . '/form-end.php'; ?>
