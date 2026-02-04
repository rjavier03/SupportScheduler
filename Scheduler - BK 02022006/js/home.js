document.addEventListener("DOMContentLoaded", function(){

    const timeline = document.getElementById('timeline');
    const panel = document.querySelector('section.upcoming-panel');
    const items = timeline.querySelectorAll('.timeline-item');
    const btn = document.querySelector('.view-more');

    if(!items.length) return;

    // Calculate how many events fit
    const panelHeight = panel.clientHeight;
    let visibleCount = 0;
    let totalHeight = 0;

    items.forEach(item => {
        const h = item.offsetHeight + 5; // margin
        if(totalHeight + h <= panelHeight){
            totalHeight += h;
            visibleCount++;
        }
    });

    // Hide items beyond visibleCount
    items.forEach((item, i)=>{
        if(i >= visibleCount){
            item.classList.add('hidden', 'extra-event');
        }
    });

    // Button click
    if(btn){
        btn.addEventListener('click', ()=>{
            const isExpanded = btn.dataset.expanded === 'true';
            if(!isExpanded){
                // Show double the visible items
                items.forEach((item, i)=>{
                    if(i < visibleCount * 2){
                        item.classList.remove('hidden');
                    }
                });
                timeline.style.overflowY = 'auto';
                btn.dataset.expanded = 'true';
                btn.textContent = 'View less';
            } else {
                // Collapse
                items.forEach((item, i)=>{
                    if(i >= visibleCount){
                        item.classList.add('hidden');
                    }
                });
                timeline.style.overflowY = 'hidden';
                btn.dataset.expanded = 'false';
                btn.textContent = 'View more';
            }
        });
    }

});
