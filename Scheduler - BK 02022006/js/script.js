document.addEventListener('DOMContentLoaded', () => {
    // --- Live Search ---
    const searchInput = document.getElementById('searchInput');
    const table = document.querySelector('.data-table tbody');
    const rows = Array.from(table.querySelectorAll('tr'));

    searchInput.addEventListener('input', () => {
        const query = searchInput.value.toLowerCase();
        rows.forEach(row => {
            const match = Array.from(row.querySelectorAll('td'))
                .some(td => td.textContent.toLowerCase().includes(query));
            row.style.display = match ? '' : 'none';
        });
    });

    // --- Modals ---
    const editModal = document.getElementById('editModal');
    const deleteModal = document.getElementById('deleteModal');
    const closeBtns = document.querySelectorAll('.modal .close');
    const cancelDelete = document.getElementById('cancelDelete');

    const employeeInput = document.getElementById('employee_id');

    // --- Open Edit Modal ---
    document.querySelectorAll('.editBtn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const row = e.target.closest('tr');

            document.getElementById('modalTitle').textContent = 'Edit Member';

            // --- Employee ID --- 
            employeeInput.value = '';             // blank for edit
            employeeInput.disabled = true;        // disable input

            // Add hidden field to submit actual employee_id
            let hiddenInput = document.getElementById('hidden_employee_id');
            if (!hiddenInput) {
                hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.id = 'hidden_employee_id';
                hiddenInput.name = 'hidden_employee_id';
                document.getElementById('editForm').appendChild(hiddenInput);
            }
            hiddenInput.value = row.dataset.id;

            // --- Fill other fields ---
            document.getElementById('first_name').value    = row.dataset.first;
            document.getElementById('last_name').value     = row.dataset.last;
            document.getElementById('manager').value       = row.dataset.manager;
            document.getElementById('role').value          = row.dataset.role;
            document.getElementById('mobile_number').value = row.dataset.mobile;

            // --- On Call checkbox ---
            const oncallValue = (row.dataset.oncall || '').trim().toUpperCase();
            const isOncall = oncallValue === 'YES';
            const oncallCheckbox = document.getElementById('oncall');
            oncallCheckbox.checked = isOncall;

            // --- Oncall Note ---
            document.getElementById('oncall_note').value = row.dataset.oncallNote || '';

            toggleOncallNote();

            editModal.style.display = 'block';
        });
    });

    // --- Open Add Modal ---
    document.getElementById('addBtn').addEventListener('click', () => {
        document.getElementById('modalTitle').textContent = 'Add Member';
        document.getElementById('editForm').reset();

        // Employee ID editable
        employeeInput.value = '';
        employeeInput.disabled = false;

        // Remove hidden input if exists
        const hiddenInput = document.getElementById('hidden_employee_id');
        if (hiddenInput) hiddenInput.remove();

        // Ensure Oncall Note hidden
        document.getElementById('oncall').checked = false;
        toggleOncallNote();

        editModal.style.display = 'block';
    });

    // --- Open Delete Modal ---
    document.querySelectorAll('.deleteBtn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const row = e.target.closest('tr');
            document.getElementById('delete_employee_id').value = row.dataset.id;
            deleteModal.style.display = 'block';
        });
    });

    // --- Close Modals ---
    closeBtns.forEach(btn => btn.addEventListener('click', () => {
        editModal.style.display = 'none';
        deleteModal.style.display = 'none';
    }));

    cancelDelete.addEventListener('click', () => {
        deleteModal.style.display = 'none';
    });

    // --- Click outside modal closes ---
    window.onclick = function(event) {
        if (event.target == editModal) editModal.style.display = 'none';
        if (event.target == deleteModal) deleteModal.style.display = 'none';
    }
});

// --- Toggle Oncall Note container ---
function toggleOncallNote() {
    const checkbox = document.getElementById('oncall');
    const noteContainer = document.getElementById('oncall_note_container');
    const noteInput = document.getElementById('oncall_note');

    if (checkbox.checked) {
        noteContainer.style.display = 'block';
        noteInput.required = true;
    } else {
        noteContainer.style.display = 'none';
        noteInput.value = '';
        noteInput.required = false;
    }
}
