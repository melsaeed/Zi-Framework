const upload = document.querySelector('input[type=file]');
upload.addEventListener('change', () => {
    if (upload.files.length) upload.form.requestSubmit();
});
