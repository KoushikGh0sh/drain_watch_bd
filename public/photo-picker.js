const picker = document.querySelector('[data-photo-picker]');
if (picker) {
    const fields = picker.querySelector('[data-photo-fields]');
    const addButton = picker.querySelector('[data-add-photos]');
    const count = picker.querySelector('[data-photo-count]');
    const firstInput = fields.querySelector('input');
    const limit = 5;

    function updatePicker() {
        const inputs = [...fields.querySelectorAll('input[type="file"]')];
        const kept = picker.querySelectorAll('[data-remove-photo]:not(:checked)').length;
        const total = inputs.reduce((sum, input) => sum + input.files.length, kept);
        count.textContent = total > limit
            ? `${total} selected. Remove photos to stay within the ${limit}-photo limit.`
            : `${total} of ${limit} photos selected`;
        firstInput.setCustomValidity(total > limit ? `Select up to ${limit} photos per report.` : '');
        addButton.disabled = total >= limit || inputs.length >= limit;
    }

    addButton.hidden = false;
    addButton.addEventListener('click', () => {
        const row = document.createElement('div');
        row.className = 'photo-field';
        const label = document.createElement('label');
        label.textContent = 'Choose more photos';
        const input = firstInput.cloneNode();
        input.value = '';
        label.append(input);

        const removeButton = document.createElement('button');
        removeButton.type = 'button';
        removeButton.textContent = 'Remove';
        removeButton.setAttribute('aria-label', 'Remove this batch of photos');
        removeButton.addEventListener('click', () => {
            row.remove();
            updatePicker();
            (addButton.disabled ? firstInput : addButton).focus();
        });

        row.append(label, removeButton);
        fields.append(row);
        updatePicker();
        input.focus();
    });
    picker.addEventListener('change', updatePicker);
    updatePicker();
}
