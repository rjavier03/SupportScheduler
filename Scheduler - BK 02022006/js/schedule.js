/* =========================
   Shift Scheduling JS
========================= */

const membersContainer = document.getElementById('membersContainer');
let draggedElement = null;
let sourceShiftId = null;

// --- Make draggable ---
function makeDraggable(el) {
    el.addEventListener('dragstart', e => {
        draggedElement = el;
        const memberId = el.dataset.id || el.dataset.memberId;
        const memberName = el.textContent;
        sourceShiftId = el.closest('.shift-slot')?.dataset.shiftId || null;

        e.dataTransfer.setData('memberId', memberId);
        e.dataTransfer.setData('memberName', memberName);
        e.dataTransfer.effectAllowed = 'move';
    });
}

document.querySelectorAll('.member-box').forEach(makeDraggable);

// --- Remove element from parent ---
function removeFromParent(el) {
    if (el && el.parentNode) el.parentNode.removeChild(el);
}

// --- Drop into shift slots ---
document.querySelectorAll('.shift-slot .assigned-container').forEach(container => {
    container.addEventListener('dragover', e => e.preventDefault());

    container.addEventListener('drop', e => {
        e.preventDefault();
        if (!draggedElement) return;

        const memberId = e.dataTransfer.getData('memberId');
        const memberName = e.dataTransfer.getData('memberName');
        const targetShiftId = container.closest('.shift-slot').dataset.shiftId;

        // Prevent duplicates
        if ([...container.querySelectorAll('.assigned-member')].some(d => d.dataset.memberId == memberId)) return;

        removeFromParent(draggedElement);

        const div = document.createElement('div');
        div.className = 'member-box assigned-member';
        div.dataset.memberId = memberId;
        div.textContent = memberName;
        div.setAttribute('draggable', 'true');
        container.appendChild(div);
        makeDraggable(div);

        // Remove from top pool if exists
        const topMember = [...membersContainer.querySelectorAll('.member-box')].find(d => d.dataset.id == memberId);
        if (topMember) removeFromParent(topMember);

        // DB updates
        if (sourceShiftId) {
            fetch('remove_member.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `employee_id=${memberId}&shift_id=${sourceShiftId}&month=${month}&year=${year}`
            });
        }

        fetch('assign_member.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `employee_id=${memberId}&shift_id=${targetShiftId}&month=${month}&year=${year}`
        });

        draggedElement = null;
        sourceShiftId = null;
    });
});

// --- Drop back to member pool ---
membersContainer.addEventListener('dragover', e => e.preventDefault());
membersContainer.addEventListener('drop', e => {
    e.preventDefault();
    if (!draggedElement) return;

    const memberId = e.dataTransfer.getData('memberId');
    const memberName = e.dataTransfer.getData('memberName');

    if ([...membersContainer.querySelectorAll('.member-box')].some(d => d.dataset.id == memberId)) return;

    if (sourceShiftId) {
        fetch('remove_member.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: `employee_id=${memberId}&shift_id=${sourceShiftId}&month=${month}&year=${year}`
        });
    }

    removeFromParent(draggedElement);

    const div = document.createElement('div');
    div.className = 'member-box';
    div.dataset.id = memberId;
    div.textContent = memberName;
    div.setAttribute('draggable', 'true');
    membersContainer.appendChild(div);
    makeDraggable(div);

    draggedElement = null;
    sourceShiftId = null;
});

/* =========================
   Add Shift Modal
========================= */
const addModal = document.getElementById('addScheduleModal');
const openAddBtn = document.getElementById('openAddModal');
const closeAddBtn = document.getElementById('closeAddModal');

if (openAddBtn && addModal) openAddBtn.addEventListener('click', () => addModal.style.display = 'block');
if (closeAddBtn && addModal) closeAddBtn.addEventListener('click', () => addModal.style.display = 'none');

/* =========================
   Delete Shift Modal
========================= */
const deleteModal = document.getElementById('deleteScheduleModal');
const openDeleteBtn = document.getElementById('openDeleteModal');
const closeDeleteBtn = document.getElementById('closeDeleteModal');

if (openDeleteBtn && deleteModal) openDeleteBtn.addEventListener('click', () => deleteModal.style.display = 'block');
if (closeDeleteBtn && deleteModal) closeDeleteBtn.addEventListener('click', () => deleteModal.style.display = 'none');

/* =========================
   Close modals on outside click
========================= */
window.addEventListener('click', e => {
    if (e.target === addModal) addModal.style.display = 'none';
    if (e.target === deleteModal) deleteModal.style.display = 'none';
});

/* =========================
   Add Shift Form Submit
========================= */
const addShiftForm = document.getElementById('addShiftForm');
if (addShiftForm) {
    addShiftForm.addEventListener('submit', e => {
        e.preventDefault();

        const shiftName = document.getElementById('shift_name').value;
        const timeStart = document.getElementById('time_start').value;
        const timeEnd   = document.getElementById('time_end').value;
        const color     = document.getElementById('schedule_color').value;

        fetch('add_schedule.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body:
                `shift_name=${encodeURIComponent(shiftName)}` +
                `&time_start=${timeStart}` +
                `&time_end=${timeEnd}` +
                `&schedule_color=${encodeURIComponent(color)}`
        })
        .then(res => res.text())
        .then(() => location.reload());
    });
}


/* =========================
   Delete Shift Buttons
========================= */
document.querySelectorAll('.delete-shift').forEach(btn => {
    btn.addEventListener('click', () => {
        if (confirm('Are you sure you want to delete this shift?')) {
            const id = btn.dataset.id;
            fetch('delete_schedule.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: `shift_id=${id}`
            }).then(res => res.text()).then(() => location.reload());
        }
    });
});

/* =========================
   Zoom Control
========================= */
const zoomRange = document.getElementById('zoomRange');
const zoomValue = document.getElementById('zoomValue');
const table = document.querySelector('table');

if (zoomRange && zoomValue && table) {
    zoomRange.addEventListener('input', function() {
        const scale = zoomRange.value;
        zoomValue.innerText = scale + '%';
        table.style.fontSize = (scale / 100) + 'em';
        table.querySelectorAll('th, td').forEach(cell => {
            cell.style.padding = (scale / 100 * 5) + 'px';
        });
    });
}

document.addEventListener('change', function (e) {
    if (!e.target.classList.contains('shift-color-picker')) return;

    const shiftId = e.target.dataset.id;
    const color   = e.target.value;

    fetch('update_shift_color.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: `id=${shiftId}&color=${encodeURIComponent(color)}`
    })
    .then(res => res.text())
    .then(resp => {
        if (resp !== 'OK') {
            alert('Failed to update color');
        }
    })
    .catch(() => {
        alert('Error updating shift color');
    });
});

document.addEventListener('change', function (e) {
    if (!e.target.classList.contains('shift-color-picker')) return;

    const shiftId = e.target.dataset.id;
    const color   = e.target.value;

    /* 🔥 update shift box */
    document.querySelectorAll(`.shift-slot[data-shift-id="${shiftId}"]`)
        .forEach(slot => {
            slot.style.borderTopColor = color;

            const h4 = slot.querySelector('h4');
            if (h4) h4.style.color = color;
        });

    /* 🔥 update assigned members */
    document.querySelectorAll(`.assigned-member[data-shift-id="${shiftId}"]`)
        .forEach(member => {
            member.style.borderLeftColor = color;
        });

    /* 💾 save to DB */
    fetch('update_shift_color.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: `id=${shiftId}&color=${encodeURIComponent(color)}`
    });
});
