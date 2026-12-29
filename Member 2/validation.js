document.addEventListener('DOMContentLoaded', () => {
    const itemForm = document.getElementById('itemForm');
    if (itemForm) {
        itemForm.addEventListener('submit', (event) => {
            const nameInput = document.getElementById('item_name');
            const quantityInput = document.getElementById('quantity');
            const unitInput = document.getElementById('unit');
            const errors = [];

            if (!nameInput || !nameInput.value.trim()) {
                errors.push('Item name is required.');
            }

            const quantity = Number(quantityInput ? quantityInput.value : '');
            if (!quantityInput || quantityInput.value === '' || !Number.isInteger(quantity) || quantity < 0) {
                errors.push('Quantity must be an integer of 0 or greater.');
            }

            if (!unitInput || !unitInput.value.trim()) {
                errors.push('Unit is required.');
            }

            if (errors.length > 0) {
                event.preventDefault();
                alert(errors.join('\n'));
                if (nameInput) {
                    nameInput.focus();
                }
            }
        });
    }

    document.querySelectorAll('form[data-confirm-delete="true"]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            const confirmed = window.confirm('Are you sure you want to delete this donation item?');
            if (!confirmed) {
                event.preventDefault();
            }
        });
    });
});