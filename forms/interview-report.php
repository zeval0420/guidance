<?php
$formTitle = 'Interview Report Form';
$formInstitution = 'Guidance and Counselling Unit';
$adminOnly = true;
require __DIR__ . '/form-start.php';
?>
<div class="form-grid">
    <label class="form-field" for="student-name">
        <span>Student name</span>
        <input type="text" id="student-name" maxlength="150" required>
    </label>
    <label class="form-field" for="grade-section">
        <span>Grade &amp; section</span>
        <input type="text" id="grade-section" maxlength="80" required>
    </label>
    <label class="form-field" for="adviser">
        <span>Adviser</span>
        <input type="text" id="adviser" maxlength="150">
    </label>
    <label class="form-field" for="interview-date">
        <span>Date</span>
        <input type="date" id="interview-date" required>
    </label>
</div>

<div class="form-section">
    <label class="form-field" for="interview-notes">
        <span>Interview notes</span>
        <textarea id="interview-notes" rows="9"></textarea>
    </label>
    <label class="form-field" for="recommendations">
        <span>Recommendations/interventions needed</span>
        <textarea id="recommendations" rows="4"></textarea>
    </label>
</div>

<div class="form-grid">
    <label class="form-field" for="interviewer">
        <span>Interviewed by</span>
        <input type="text" id="interviewer" maxlength="150" required>
    </label>
    <label class="form-field" for="session-number">
        <span>Session no.</span>
        <input type="number" id="session-number" min="1" step="1">
    </label>
</div>
<?php require __DIR__ . '/form-end.php'; ?>
