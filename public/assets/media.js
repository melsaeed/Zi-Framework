for (const form of document.querySelectorAll('form[data-upload]')) {
    const input = form.querySelector('input[type=file]');
    const button = form.querySelector('button');
    const progress = form.querySelector('progress');
    const status = form.querySelector('output');
    input.addEventListener('change', () => {
        if (input.files.length) form.requestSubmit();
    });
    form.addEventListener('submit', event => {
        event.preventDefault();
        if (button.disabled) return;
        const data = new FormData(form);
        const xhr = new XMLHttpRequest();
        xhr.open('POST', form.action);
        xhr.setRequestHeader('Accept', 'application/json');
        xhr.responseType = 'text';
        progress.hidden = false;
        progress.removeAttribute('value');
        button.disabled = input.disabled = true;
        status.textContent = 'Uploading…';
        xhr.upload.onprogress = event => {
            if (event.lengthComputable) progress.value = 100 * event.loaded / event.total;
        };
        xhr.onload = () => {
            if (xhr.status === 201) {
                window.location.assign(form.action);
                return;
            }
            status.textContent = [403, 422].includes(xhr.status) ? xhr.responseText : 'Upload failed. Please retry.';
        };
        xhr.onerror = () => { status.textContent = 'Connection lost. Check the library before retrying.'; };
        xhr.onloadend = () => {
            progress.hidden = true;
            input.disabled = button.disabled = false;
        };
        xhr.send(data);
    });
}
