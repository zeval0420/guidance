<?php
if (!isset($formTitle)) {
    http_response_code(404);
    exit;
}
?>
                <?php if (isset($formCode)): ?>
                    <p class="guidance-form-code"><?= htmlspecialchars($formCode) ?></p>
                <?php endif; ?>
                <div class="guidance-form-actions">
                    <button class="btn-liquid" type="button" id="print-guidance-form" disabled>Print form</button>
                    <noscript>Enable JavaScript to validate and print the form.</noscript>
                </div>
            </form>
        </article>
    </main>
</body>
</html>
