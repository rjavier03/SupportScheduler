document.addEventListener("DOMContentLoaded", () => {

    const addModal = document.getElementById("addLeaveModal");
    const addBtn = document.getElementById("openAddLeave");
    const closeBtn = document.getElementById("closeAddLeave");
    const addForm = document.getElementById("addLeaveForm");
    const employeeInput = addForm.querySelector("input[name='employee_name']");
    const datesInput = addForm.querySelector("#leave_dates");
    const conflictDiv = document.getElementById('leaveConflicts');
    let deleteId = null;

    const employees = JSON.parse(employeeInput.dataset.employees);

    // --- Map of existing leaves for conflict checking ---
    // This should be printed from PHP: leavesByDate = { "2026-02-01": ["John Doe"], ... }
    // Make sure you include this script in leave.php before this JS file:
    // <script>const leavesByDate = {...};</script>

    // --- Flatpickr for multi-date selection with conflict checking ---
flatpickr("#leave_dates", {
    mode: "multiple",
    dateFormat: "Y-m-d",
    onChange: function(selectedDates) {
        const conflictDiv = document.getElementById('leaveConflicts');
        conflictDiv.innerHTML = '';

        if (!selectedDates.length) return;

        const conflicts = [];
        selectedDates.forEach(d => {
            const key = flatpickr.formatDate(d, "Y-m-d");

            if (leavesByDate[key]) {
                conflicts.push(`<strong>${key}:</strong> ${leavesByDate[key].join(', ')}`);
            }
        });

        if (conflicts.length) {
            conflictDiv.innerHTML = '⚠️ Already on leave:<br>' + conflicts.join('<br>');
            conflictDiv.style.color = 'red';
        } else {
            conflictDiv.innerHTML = '✅ No conflicts for selected dates';
            conflictDiv.style.color = 'green';
        }
    }
});


    // --- Autocomplete ---
    function autocomplete(inp, arr) {
        let currentFocus;
        inp.addEventListener("input", function() {
            const val = this.value;
            closeAllLists();
            if (!val) return false;
            currentFocus = -1;

            const listContainer = document.createElement("DIV");
            listContainer.setAttribute("class", "autocomplete-items");
            this.parentNode.appendChild(listContainer);

            arr.forEach(item => {
                if (item.toLowerCase().includes(val.toLowerCase())) {
                    const index = item.toLowerCase().indexOf(val.toLowerCase());
                    const itemDiv = document.createElement("DIV");
                    itemDiv.innerHTML = item.substr(0,index) + "<strong>" + item.substr(index,val.length) + "</strong>" + item.substr(index+val.length);
                    itemDiv.innerHTML += "<input type='hidden' value='"+item+"'>";
                    itemDiv.addEventListener("click", function() {
                        inp.value = this.getElementsByTagName("input")[0].value;
                        closeAllLists();
                    });
                    listContainer.appendChild(itemDiv);
                }
            });
        });

        inp.addEventListener("keydown", function(e) {
            let x = document.querySelector(".autocomplete-items");
            if (x) x = x.getElementsByTagName("div");
            if (!x) return;

            if (e.key === "ArrowDown") { currentFocus++; addActive(x); }
            else if (e.key === "ArrowUp") { currentFocus--; addActive(x); }
            else if (e.key === "Enter" || e.key === "Tab") {
                e.preventDefault();
                if (currentFocus > -1) x[currentFocus].click();
                else if (e.key==="Tab" && x.length>0) x[0].click();
            }
        });

        function addActive(x){ if(!x) return false; removeActive(x); if(currentFocus>=x.length)currentFocus=0;if(currentFocus<0)currentFocus=x.length-1;x[currentFocus].classList.add("autocomplete-active"); }
        function removeActive(x){ for(let i=0;i<x.length;i++){ x[i].classList.remove("autocomplete-active"); } }
        function closeAllLists(elmnt){ const items=document.querySelectorAll(".autocomplete-items"); items.forEach(item=>{ if(elmnt!==item && elmnt!==inp) item.parentNode.removeChild(item); }); }
        document.addEventListener("click", function(e){ closeAllLists(e.target); });
    }

    autocomplete(employeeInput, employees);

    // --- Open Add Modal ---
    addBtn.addEventListener("click", () => {
        addForm.reset();
        conflictDiv.innerHTML = '';
        document.getElementById("modalTitle").innerText = "Add Leave";
        addModal.style.display = "block";
    });

    // --- Close Modal ---
    closeBtn.addEventListener("click", () => addModal.style.display = "none");

    // --- Edit Leave ---
    document.querySelectorAll(".edit-leave").forEach(btn => {
        btn.addEventListener("click", e => {
            const tr = e.target.closest("tr");
            addForm.leave_id.value = tr.dataset.id;
            employeeInput.value = tr.querySelector(".emp-name").innerText;

            const startDate = tr.querySelector(".start").innerText;
            const endDate = tr.querySelector(".end").innerText;
            datesInput._flatpickr.setDate([startDate, endDate]);

            addForm.eHR_id.value = tr.querySelector(".eHR_id").innerText;
            addForm.type_of_leave.value = tr.dataset.type;
            addForm.note.value = tr.querySelector(".note-cell").innerText;

            conflictDiv.innerHTML = '';
            document.getElementById("modalTitle").innerText = "Edit Leave";
            addModal.style.display = "block";
        });
    });

    // --- Delete Leave ---
    const deleteModal = document.getElementById("deleteConfirm");
    document.querySelectorAll(".delete-leave").forEach(btn=>{
        btn.addEventListener("click", e=>{
            const tr = e.target.closest("tr");
            deleteId = tr.dataset.id;
            deleteModal.style.display = "block";
        });
    });
    deleteModal.querySelector(".confirm-no").addEventListener("click", ()=> deleteModal.style.display="none");
    deleteModal.querySelector(".confirm-yes").addEventListener("click", ()=>{
        if(!deleteId) return;
        fetch("delete_leave.php",{
            method:"POST",
            headers:{"Content-Type":"application/x-www-form-urlencoded"},
            body:"leave_id="+deleteId
        }).then(()=> location.reload());
    });

    // --- Save Leave ---
    addForm.addEventListener("submit", e=>{
        e.preventDefault();
        const data = new FormData(addForm);
        fetch("save_leave.php",{method:"POST", body:data})
            .then(res=>res.text())
            .then(()=> location.reload());
    });

    // --- Filters ---
    ["filterEmployee","filterMonth","filterType"].forEach(id=>{
        const elem = document.getElementById(id);
        if(!elem) return;
        elem.addEventListener("change", ()=>{
            const emp = document.getElementById("filterEmployee").value;
            const month = document.getElementById("filterMonth").value;
            const type = document.getElementById("filterType").value;
            const params = new URLSearchParams({employee:emp,month:month,type:type});
            window.location = "leaves.php?"+params.toString();
        });
    });

    // --- Leave Count Modal ---
    const leaveCountModal = document.getElementById('leaveCountModal');
    document.getElementById('openLeaveCount').addEventListener('click', () => leaveCountModal.style.display = 'block');
    document.getElementById('closeLeaveCount').addEventListener('click', () => leaveCountModal.style.display = 'none');

    // --- Leave Count Filter ---
    document.getElementById('leaveFilter').addEventListener('keyup', function () {
        const value = this.value.toLowerCase();
        document.querySelectorAll('.leave-row').forEach(row => {
            row.style.display = row.textContent.toLowerCase().includes(value) ? '' : 'none';
        });
    });

});
