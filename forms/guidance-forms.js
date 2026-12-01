const guidanceForm = document.getElementById('guidance-form');

function validateGuidanceForm(validate) {
    guidanceForm.addEventListener('input', validate);
    guidanceForm.addEventListener('change', validate);
    guidanceForm.addEventListener('guidance-form-validate', validate);
    validate();
}

document.addEventListener('DOMContentLoaded', function () {
    const printButton = document.getElementById('print-guidance-form');
    const printFields = Array.from(guidanceForm.querySelectorAll(
        'input:not([type="checkbox"]):not([type="radio"]), textarea'
    ), function (control) {
        const value = document.createElement('span');
        value.classList.add('guidance-print-value');
        value.setAttribute('aria-hidden', 'true');
        control.after(value);
        control.classList.add('guidance-print-source');
        return { control, value };
    });

    function updatePrintFields() {
        for (const field of printFields) {
            field.value.textContent = field.control.value.trim();
            field.value.classList.toggle('guidance-print-notes', field.control.matches('textarea'));
        }
    }

    // The form has no network submission. The browser handles the completed copy.
    guidanceForm.addEventListener('submit', function (event) {
        event.preventDefault();
    });
    printButton.addEventListener('click', function () {
        guidanceForm.dispatchEvent(new Event('guidance-form-validate'));
        if (guidanceForm.reportValidity()) {
            updatePrintFields();
            window.print();
        }
    });
    window.addEventListener('beforeprint', updatePrintFields);
    printButton.disabled = false;
});
