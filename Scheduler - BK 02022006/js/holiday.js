document.addEventListener('DOMContentLoaded', function () {

    /* -----------------------------
       Auto-submit filters
       - Year: onchange
       - Search: on typing (debounced)
    ----------------------------- */
    const filterForm = document.getElementById('holidayFilterForm');

    if (filterForm) {
        let searchTimer = null;

        // Year dropdown (instant)
        filterForm.querySelectorAll('select').forEach(el => {
            el.addEventListener('change', () => filterForm.submit());
        });

        // Search input (type-to-search)
        const searchInput = filterForm.querySelector('input[type="text"]');
        if (searchInput) {
            searchInput.addEventListener('input', () => {
                clearTimeout(searchTimer);
                searchTimer = setTimeout(() => {
                    filterForm.submit();
                }, 400);
            });

            // Enter still works
            searchInput.addEventListener('keydown', e => {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    filterForm.submit();
                }
            });
        }
    }

    /* -----------------------------
       Add / Edit Holiday Modal
    ----------------------------- */
    const addModal = document.getElementById('addHolidayModal');
    const openAddBtn = document.getElementById('openAddHoliday');
    const closeAddBtn = document.getElementById('closeAddHoliday');
    const modalTitle = document.getElementById('modalTitle');
    const form = document.getElementById('manualHolidayForm');

    if (openAddBtn) openAddBtn.onclick = () => {
        modalTitle.innerText = 'Add Holiday';
        form.reset();
        form.holiday_id.value = '';
        form.is_skeletal.checked = false;
        addModal.style.display = 'block';
    };

    if (closeAddBtn) closeAddBtn.onclick = () => addModal.style.display = 'none';

    // Populate modal for editing
    document.addEventListener('click', function (e) {
        if (e.target.classList.contains('edit-holiday')) {
            const btn = e.target;

            modalTitle.innerText = 'Edit Holiday';
            form.holiday_id.value   = btn.dataset.id;
            form.holiday_name.value = btn.dataset.name;
            form.holiday_date.value = btn.dataset.date;
            form.year.value         = btn.dataset.year;
            form.type.value         = btn.dataset.type;

            // Fix skeletal checkbox
            form.is_skeletal.checked = btn.dataset.skeletal === 'yes';

            addModal.style.display = 'block';
        }
    });

    /* -----------------------------
       Tabs (Manual / CSV)
    ----------------------------- */
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.addEventListener('click', function () {
            document.querySelectorAll('.tab-btn').forEach(b => b.classList.remove('active'));
            document.querySelectorAll('.modal-tab-content').forEach(tab => tab.classList.remove('active'));

            this.classList.add('active');
            document
                .getElementById(this.dataset.tab === 'manual'
                    ? 'manualHolidayForm'
                    : 'importHolidayForm')
                .classList.add('active');
        });
    });

    /* -----------------------------
       Delete Modal + AJAX Delete
    ----------------------------- */
    let deleteId = null;
    let deleteRow = null;

    const deleteModal = document.getElementById('deleteConfirm');
    const confirmYes = deleteModal.querySelector('.confirm-yes');
    const confirmNo = deleteModal.querySelector('.confirm-no');

    document.addEventListener('click', function (e) {
        if (e.target.classList.contains('delete-holiday')) {
            deleteRow = e.target.closest('tr');
            deleteId = deleteRow?.dataset.id;
            if (!deleteId) {
                alert('Holiday ID not found');
                return;
            }
            deleteModal.style.display = 'block';
        }
    });

    confirmNo.onclick = () => {
        deleteModal.style.display = 'none';
        deleteId = null;
        deleteRow = null;
    };

    confirmYes.onclick = () => {
        if (!deleteId) return;

        fetch('delete_holiday.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'id=' + encodeURIComponent(deleteId)
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                deleteRow.remove();
            } else {
                alert(data.message);
            }
            deleteModal.style.display = 'none';
            deleteId = null;
            deleteRow = null;
        })
        .catch(() => {
            alert('Failed to delete holiday');
            deleteModal.style.display = 'none';
        });
    };

    /* -----------------------------
       Close modals clicking outside
    ----------------------------- */
    window.onclick = e => {
        if (e.target === addModal) addModal.style.display = 'none';
        if (e.target === deleteModal) deleteModal.style.display = 'none';
    };

});
