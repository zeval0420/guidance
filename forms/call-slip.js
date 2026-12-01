const callSlipForm = document.getElementById('guidance-form');

for (const row of callSlipForm.querySelectorAll('[data-call-student]')) {
    const name = row.querySelector('[data-student-name]');
    const grade = row.querySelector('[data-student-grade]');
    const section = row.querySelector('[data-student-section]');
    const sectionOptions = Array.from(section.querySelectorAll('optgroup'));
    const suggestions = name.list;
    let timer;
    let request;

    function syncSection() {
        const existing = section.value;
        section.replaceChildren(new Option(grade.value ? 'Select section' : 'Select grade first', ''));
        const options = sectionOptions.find(group => group.dataset.grade === grade.value);
        if (options) {
            section.append(...Array.from(options.children, option => option.cloneNode(true)));
            section.value = Array.from(section.options).some(option => option.value === existing) ? existing : '';
        }
        section.disabled = !options;
    }

    function validateRow() {
        const active = name.required || name.value.trim() || grade.value || section.value;
        name.setCustomValidity(active && !name.value.trim() ? 'Enter the student name.' : '');
        grade.required = Boolean(active);
        section.required = Boolean(active);
    }

    grade.addEventListener('change', syncSection);
    row.addEventListener('input', validateRow);
    row.addEventListener('change', validateRow);
    syncSection();
    validateRow();

    name.addEventListener('input', () => {
        clearTimeout(timer);
        request?.abort();
        suggestions.replaceChildren();
        const text = name.value.trim();
        if (text.length < 3) return;

        timer = setTimeout(async () => {
            const current = new AbortController();
            request = current;
            try {
                const response = await fetch('call-slip-students.php', {
                    method: 'POST',
                    body: new URLSearchParams({ q: text, csrf: callSlipForm.elements.csrf.value }),
                    signal: current.signal,
                });
                if (!response.ok) return;
                const names = await response.json();
                if (!current.signal.aborted && name.value.trim() === text) {
                    suggestions.replaceChildren(...names.map(student => new Option(student)));
                }
            } catch {
                // Manual entry remains available if suggestions are interrupted or unavailable.
            }
        }, 250);
    });
}

const sessionStart = callSlipForm.elements.session_start;
const sessionEnd = callSlipForm.elements.session_end;
function validateSessionTime() {
    sessionEnd.setCustomValidity(sessionStart.value && sessionEnd.value && sessionEnd.value < sessionStart.value
        ? 'Session end must be at or after session start.' : '');
}
sessionStart.addEventListener('input', validateSessionTime);
sessionEnd.addEventListener('input', validateSessionTime);
validateSessionTime();
