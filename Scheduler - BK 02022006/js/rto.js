document.addEventListener('DOMContentLoaded', () => {

    const modal = document.getElementById('rtoModal');
    const openBtn = document.getElementById('openRtoModal');
    const closeBtn = document.getElementById('closeRtoModal');
    const form = document.getElementById('rtoForm');

    const deleteModal = document.getElementById('deleteModal');
    const confirmDeleteBtn = document.getElementById('confirmDelete');
    const cancelDeleteBtn = document.getElementById('cancelDelete');

    let selectedDates = [];
    let deleteId = null;

    /* =======================
       ADD MODAL
    ======================= */
    openBtn.addEventListener('click', () => modal.style.display = 'block');
    closeBtn.addEventListener('click', () => modal.style.display = 'none');

    window.addEventListener('click', e => {
        if (e.target === modal) modal.style.display = 'none';
        if (e.target === deleteModal) deleteModal.style.display = 'none';
    });

    /* =======================
       FLATPICKR
    ======================= */
    flatpickr('#rtoDatePicker', {
        mode: 'multiple',
        dateFormat: 'Y-m-d',
        onChange: (_, dateStr) => {
            selectedDates = dateStr ? dateStr.split(', ') : [];
        }
    });

    /* =======================
       SAVE RTO
    ======================= */
    form.addEventListener('submit', e => {
        e.preventDefault();

        if (!selectedDates.length) {
            alert('Select at least one date');
            return;
        }

        fetch('rto_save.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ dates: selectedDates })
            })
            .then(r => r.json())
            .then(r => r.success ? location.reload() : alert(r.message));
    });

    /* =======================
       DELETE (EVENT DELEGATION)
    ======================= */
    document.querySelector('.data-table tbody')
        .addEventListener('click', e => {

            if (!e.target.classList.contains('delete-rto')) return;

            const row = e.target.closest('tr');
            deleteId = row.dataset.id;

            if (!deleteId) {
                console.error('No ID found on row');
                return;
            }

            deleteModal.style.display = 'block';
        });

    confirmDeleteBtn.addEventListener('click', () => {
        if (!deleteId) return;

        fetch('rto_delete.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ id: deleteId })
            })
            .then(r => r.json())
            .then(r => {
                if (r.success) {
                    location.reload();
                } else {
                    alert(r.message || 'Delete failed');
                }
            });
    });

    cancelDeleteBtn.addEventListener('click', () => {
        deleteModal.style.display = 'none';
        deleteId = null;
    });

});