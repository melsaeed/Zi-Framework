const form = document.querySelector('[data-post-selection]');
if (form) {
    const label = form.querySelector('[data-select-all]');
    const master = label.querySelector('input');
    const boxes = [...form.querySelectorAll('li input[type=checkbox]')];
    function refresh() {
        const count = boxes.filter(box => box.checked).length;
        master.checked = count === boxes.length;
        master.indeterminate = count > 0 && count < boxes.length;
        for (const button of form.querySelectorAll('button')) button.disabled = count === 0;
    }
    master.addEventListener('change', () => {
        for (const box of boxes) box.checked = master.checked;
        refresh();
    });
    for (const box of boxes) box.addEventListener('change', refresh);
    label.hidden = false;
    window.addEventListener('pageshow', refresh);
    refresh();
}
