document.querySelector('[data-error-focus]')?.focus();
for (const button of document.querySelectorAll('[data-add-row]')) {
    button.hidden = false;
    button.addEventListener('click', () => {
        const type = button.dataset.addRow;
        const list = document.querySelector(`[data-repeat-list="${type}"]`);
        const rows = [...list.querySelectorAll('.repeat-row')];
        const indexes = rows.map(row => Number(row.querySelector('input').name.match(/\[(\d+)\]/)[1]));
        const index = indexes.length ? Math.max(...indexes) + 1 : 0;
        const fields = type === 'curriculum' ? ['title', 'description'] : type === 'required_documents' ? ['label', 'instructions'] : ['question', 'answer'];
        const labels = type === 'curriculum' ? ['Module title', 'What this module covers'] : type === 'required_documents' ? ['Document name', 'Instructions for the applicant'] : ['Question', 'Answer'];
        const row = document.createElement('div');
        row.className = 'repeat-row';
        fields.forEach((field, i) => {
            const wrapper = document.createElement('div');
            wrapper.className = 'admin-field';
            const id = `${type}-${index}-${field}`;
            const label = document.createElement('label');
            label.htmlFor = id;
            label.textContent = labels[i] + ' *';
            const input = document.createElement(i === 0 ? 'input' : 'textarea');
            input.id = id;
            input.name = list.dataset.fieldPrefix ? `${list.dataset.fieldPrefix}[${type}][${index}][${field}]` : `${type}[${index}][${field}]`;
            input.required = true;
            if (i === 1) input.rows = 3;
            wrapper.append(label, input);
            row.append(wrapper);
        });
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'admin-link';
        remove.dataset.removeRow = '';
        remove.textContent = type === 'curriculum' ? 'Remove module' : type === 'required_documents' ? 'Remove requirement' : 'Remove FAQ';
        row.append(remove);
        list.append(row);
        row.querySelector('input').focus();
    });
}
document.addEventListener('click', event => {
    const button = event.target.closest('[data-remove-row]');
    if (button) button.closest('.repeat-row').remove();
});

document.querySelector('[data-print-receipt]')?.addEventListener('click', () => window.print());

const policyToggle = document.querySelector('[data-policy-toggle]');
if (policyToggle) {
    const section = document.querySelector('[data-policy-section]');
    const updatePolicyFields = () => {
        section.querySelectorAll('input, textarea, select, button').forEach(field => { field.disabled = !policyToggle.checked; });
    };
    updatePolicyFields();
    policyToggle.addEventListener('change', () => {
        section.open = policyToggle.checked;
        updatePolicyFields();
    });
}
