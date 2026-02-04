document.addEventListener('DOMContentLoaded', () => {

    const membersPool = document.getElementById('membersContainer');
    let draggedMember = null;

    // -------- Drag Start & End --------
    document.addEventListener('dragstart', e => {
        if (e.target.classList.contains('member-box')) {
            draggedMember = e.target;
            e.dataTransfer.effectAllowed = 'move';
            draggedMember.classList.add('dragging');
            setTimeout(() => draggedMember.style.display = 'none', 0);
        }
    });

    document.addEventListener('dragend', () => {
        if (draggedMember) {
            draggedMember.style.display = 'inline-block';
            draggedMember.classList.remove('dragging');
            draggedMember = null;
        }
    });

    // -------- Enable Drop for a target --------
    function enableDrop(target) {
        target.addEventListener('dragover', e => e.preventDefault());

        target.addEventListener('drop', e => {
            e.preventDefault();
            if (!draggedMember) return;

            const empId = draggedMember.dataset.id || draggedMember.dataset.memberId;
            const oldSlot = draggedMember.closest('.shift-slot');
            const shiftSlot = target.closest('.shift-slot');
            const dropPool = target.closest('.members-top');
            const skeletalSlot = target.closest('.skeletal'); // 🔹 Detect skeletal slot

            // ============================
            // Assign to a shift
            // ============================
            if (shiftSlot) {
                const container = shiftSlot.querySelector('.assigned-container');
                if (!container) return;

                const shiftName = shiftSlot.dataset.shift ?? '';
                const date = shiftSlot.dataset.date;

                // Prevent duplicate in the **same shift**
                if (!container.querySelector(`[data-member-id='${empId}']`)) {
                    const clone = draggedMember.cloneNode(true);
                    clone.style.display = 'inline-block';
                    clone.setAttribute('draggable', true);
                    clone.dataset.memberId = empId;
                    clone.classList.add('assigned-member');
                    container.appendChild(clone);

                    // 🔹 Determine which PHP to call
                    const url = skeletalSlot ? 'assign_skeletal.php' : 'assign_oncall.php';

                    fetch(url, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `employee_id=${empId}&date_oncall=${date}&shift_name=${encodeURIComponent(shiftName)}`
                    });
                }

                // Keep original in pool or remove if dragged from another shift
                if (draggedMember.dataset.id) {
                    draggedMember.style.display = 'inline-block';
                } else {
                    draggedMember.remove();
                }

            } 
            // ============================
            // Drop back to member pool
            // ============================
            else if (dropPool) {
                if (draggedMember.dataset.memberId && oldSlot) {
                    const shiftName = oldSlot.dataset.shift ?? '';
                    const date = oldSlot.dataset.date;

                    // Determine correct PHP for removal
                    const url = oldSlot.closest('.skeletal') ? 'remove_skeletal.php' : 'remove_oncall.php';

                    fetch(url, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                        body: `employee_id=${empId}&date_oncall=${date}&shift_name=${encodeURIComponent(shiftName)}`
                    });

                    draggedMember.remove();
                }

                // Ensure member exists in pool
                if (!membersPool.querySelector(`[data-id='${empId}']`)) {
                    const div = document.createElement('div');
                    div.className = 'member-box';
                    div.dataset.id = empId;
                    div.textContent = draggedMember.textContent;
                    div.setAttribute('draggable', true);
                    membersPool.appendChild(div);
                }
            }
        });
    }

    // Enable drop for pool and all shift slots
    enableDrop(membersPool);
    document.querySelectorAll('.shift-slot').forEach(slot => enableDrop(slot));
    document.querySelectorAll('.skeletal .shift-slot').forEach(slot => enableDrop(slot)); // 🔹 skeletal slots
});
