(() => {
    const dialog = document.getElementById('confirm-dialog');
    const title = document.getElementById('confirm-dialog-title');
    const message = document.getElementById('confirm-dialog-message');
    const cancelButton = document.getElementById('confirm-dialog-cancel');
    const acceptButton = document.getElementById('confirm-dialog-accept');

    if (!dialog || !title || !message || !cancelButton || !acceptButton) return;

    let pendingForm = null;
    let pendingSubmitter = null;
    let accepted = false;

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirmTitle) return;

        if (form.dataset.confirmApproved === 'true') {
            delete form.dataset.confirmApproved;
            return;
        }

        event.preventDefault();
        pendingForm = form;
        pendingSubmitter = event.submitter;
        accepted = false;

        title.textContent = form.dataset.confirmTitle;
        message.textContent = form.dataset.confirmMessage || '';
        acceptButton.textContent = form.dataset.confirmAction || 'Lanjutkan';
        acceptButton.classList.toggle('btn-danger', form.dataset.confirmTone === 'danger');
        dialog.showModal();
        cancelButton.focus();
    });

    cancelButton.addEventListener('click', () => dialog.close());

    acceptButton.addEventListener('click', () => {
        if (!pendingForm) return;

        const form = pendingForm;
        const submitter = pendingSubmitter;
        accepted = true;
        dialog.close();
        form.dataset.confirmApproved = 'true';

        if (submitter instanceof HTMLElement && submitter.form === form) {
            form.requestSubmit(submitter);
        } else {
            form.requestSubmit();
        }
    });

    dialog.addEventListener('close', () => {
        if (!accepted && pendingSubmitter instanceof HTMLElement) pendingSubmitter.focus();
        pendingForm = null;
        pendingSubmitter = null;
        accepted = false;
    });

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
})();
