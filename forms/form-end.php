<?php
if (!isset($formTitle)) {
    http_response_code(404);
    exit;
}
?>
                <?php if (isset($formCode)): ?>
                    <p class="guidance-form-code"><?= htmlspecialchars($formCode) ?></p>
                <?php endif; ?>
                <?php if (($formMode ?? 'print') === 'print'): ?>
                <div class="guidance-form-actions">
                    <button class="btn-liquid" type="button" id="print-guidance-form" disabled>Print form</button>
                    <noscript>Enable JavaScript to validate and print the form.</noscript>
                </div>
                <?php endif; ?>
            <?php if (($formMode ?? 'print') !== 'display'): ?>
                </form>
            <?php endif; ?>
        </article>
    </main>
</body>
</html>
