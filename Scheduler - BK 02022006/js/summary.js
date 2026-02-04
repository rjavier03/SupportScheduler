document.addEventListener('DOMContentLoaded', () => {

    const table = document.getElementById('scheduleTable');
    const zoomRange = document.getElementById('zoomRange');
    const zoomValue = document.getElementById('zoomValue');

    // =======================
    // ZOOM CONTROL
    // =======================
    // Add <colgroup> dynamically if not already present
    if (!table.querySelector('colgroup')) {
        const colgroup = document.createElement('colgroup');
        colgroup.appendChild(document.createElement('col')); // first member column
        const dayCount = table.querySelectorAll('thead th').length - 1;
        for (let i = 0; i < dayCount; i++) {
            colgroup.appendChild(document.createElement('col'));
        }
        table.prepend(colgroup);
    }

    const cols = table.querySelectorAll('col');
    const memberCol = cols[0];
    const dayCols = Array.from(cols).slice(1);

    const baseMemberWidth = 150; // px
    const baseDayWidth = 80;     // px

    // Initialize zoom
    const initScale = zoomRange.value;
    zoomValue.innerText = initScale + '%';
    memberCol.style.width = (baseMemberWidth * initScale / 100) + 'px';
    dayCols.forEach(col => col.style.width = (baseDayWidth * initScale / 100) + 'px');

    zoomRange.addEventListener('input', () => {
        const scale = zoomRange.value;
        zoomValue.innerText = scale + '%';
        memberCol.style.width = (baseMemberWidth * scale / 100) + 'px';
        dayCols.forEach(col => col.style.width = (baseDayWidth * scale / 100) + 'px');
    });


    // =======================
    // COLOR PICKERS
    // =======================
    const colorPickers = {
        holiday: document.getElementById('holidayColor'),
        leave: document.getElementById('leaveColor'),
        oncall: document.getElementById('oncallColor'),
        rto: document.getElementById('rtoColor'),
        shift: document.getElementById('shiftColor'),
        weekend: document.getElementById('weekendColor'),
        weekday: document.getElementById('weekdayColor')
    };

    Object.keys(colorPickers).forEach(key => {
        const picker = colorPickers[key];

        // Load saved color
        const savedBg = localStorage.getItem(`${key}BgColor`);
        const savedFont = localStorage.getItem(`${key}FontColor`);

        if (savedBg) {
            picker.value = savedBg;
            applyColor(key, savedBg, savedFont || getContrastColor(savedBg));
        } else {
            // If no saved color, detect first cell with that class
            let firstCell;
            if (key === 'weekday') {
                firstCell = table.querySelector('th:not(.holiday):not(.weekend)');
            } else if (key === 'shift') {
                firstCell = table.querySelector('td.shift-cell');
            } else {
                firstCell = table.querySelector(`td.${key}, th.${key}`);
            }
            if (firstCell) picker.value = rgbToHex(window.getComputedStyle(firstCell).backgroundColor);
        }

        picker.addEventListener('input', e => {
            const bg = e.target.value;
            const font = getContrastColor(bg);
            applyColor(key, bg, font);
            localStorage.setItem(`${key}BgColor`, bg);
            localStorage.setItem(`${key}FontColor`, font);
        });
    });

    function applyColor(className, bgColor, fontColor) {
        if (className === 'weekday') {
            table.querySelectorAll('th:not(.holiday):not(.weekend)').forEach(cell => {
                cell.style.backgroundColor = bgColor;
                cell.style.color = fontColor;
            });
        } else if (className === 'shift') {
            table.querySelectorAll('td.shift-cell').forEach(cell => {
                cell.style.backgroundColor = bgColor;
                cell.style.color = fontColor;
            });
        } else if (className === 'weekend') {
            table.querySelectorAll('th.weekend').forEach(cell => {
                cell.style.backgroundColor = bgColor;
                cell.style.color = fontColor;
            });
        } else {
            table.querySelectorAll(`td.${className}, th.${className}`).forEach(cell => {
                cell.style.backgroundColor = bgColor;
                cell.style.color = fontColor;
            });
        }
    }

    function getContrastColor(bg) {
        let r, g, b;
        if (bg.startsWith('#')) {
            const hex = bg.slice(1);
            r = parseInt(hex.substr(0,2),16);
            g = parseInt(hex.substr(2,2),16);
            b = parseInt(hex.substr(4,2),16);
        } else {
            [r,g,b] = (bg.match(/\d+/g) || []).map(Number);
        }
        const yiq = (r*299 + g*587 + b*114)/1000;
        return yiq >= 128 ? '#000' : '#fff';
    }

    function rgbToHex(rgb) {
        const [r,g,b] = (rgb.match(/\d+/g) || []).map(Number);
        return r !== undefined ? `#${((1<<24)+(r<<16)+(g<<8)+b).toString(16).slice(1)}` : '#ffffff';
    }

});
