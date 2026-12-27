// Safer, faster entry for the score sheet and the attendance register.
const entryForm = document.querySelector('form.attendance-panel')
    ?? document.querySelector('.score-table')?.closest('form');
const saveButton = entryForm?.querySelector('[type="submit"]');

if (entryForm && saveButton) {
    const fields = [...entryForm.querySelectorAll('.score-input:not(:disabled), [data-attendance-status]')];
    const footer = saveButton.parentElement;
    // After a failed save the page shows the submitted values, which are not stored yet.
    const restoredAfterError = Boolean(document.querySelector('.flash-message.error'));
    let leaving = false;

    const isChanged = (field) => (field.type === 'checkbox'
        ? field.checked !== field.defaultChecked
        : field.value !== field.defaultValue || field.validity.badInput);
    const changedCount = () => fields.filter(isChanged).length;
    const isDirty = () => restoredAfterError || changedCount() > 0;

    const state = document.createElement('span');
    state.className = 'entry-state';
    state.setAttribute('role', 'status');
    footer.insertBefore(state, saveButton);

    const refresh = () => {
        const count = changedCount();
        state.textContent = count > 0
            ? `${count} unsaved ${count === 1 ? 'change' : 'changes'}`
            : (restoredAfterError ? 'Not saved yet' : '');
        entryForm.classList.toggle('has-unsaved', isDirty());

        fields.forEach((field) => {
            const row = field.closest('tr');
            row?.classList.toggle('is-changed', isChanged(field));
            if (field.type === 'checkbox') return;

            field.setAttribute('aria-invalid', String(!field.validity.valid));
            const pill = row?.querySelector('.entry-pill');
            if (!pill) return;
            pill.dataset.savedText ??= pill.textContent;
            pill.dataset.savedClass ??= pill.className;
            pill.textContent = !field.validity.valid ? 'Check score' : (isChanged(field) ? 'Unsaved' : pill.dataset.savedText);
            pill.className = isChanged(field) || !field.validity.valid ? 'entry-pill pending' : pill.dataset.savedClass;
        });
    };

    entryForm.addEventListener('input', refresh);
    entryForm.addEventListener('change', refresh);

    if (fields.some((field) => field.type === 'checkbox')) {
        const markAllPresent = document.createElement('button');
        markAllPresent.type = 'button';
        markAllPresent.className = 'button button-small button-light';
        markAllPresent.textContent = 'Mark all present';
        markAllPresent.addEventListener('click', () => {
            fields.filter((field) => field.checked).forEach((field) => {
                field.checked = false;
                field.dispatchEvent(new Event('change', { bubbles: true }));
            });
        });
        entryForm.querySelector('.attendance-summary')?.append(markAllPresent);
    } else {
        const hint = document.createElement('p');
        hint.className = 'entry-hint';
        hint.textContent = 'Enter or ↓ moves to the next student, ↑ to the previous. Ctrl+S or ⌘S saves.';
        entryForm.prepend(hint);

        entryForm.addEventListener('focusin', (event) => {
            if (event.target.matches('.score-input')) event.target.select();
        });
        // Stop the mouse wheel from silently changing a focused score.
        entryForm.addEventListener('wheel', (event) => {
            if (event.target.matches('.score-input') && event.target === document.activeElement) event.target.blur();
        }, { passive: true });
        entryForm.addEventListener('keydown', (event) => {
            if (!event.target.matches('.score-input') || !['Enter', 'ArrowDown', 'ArrowUp'].includes(event.key)) return;
            event.preventDefault();
            const visible = fields.filter((field) => !field.closest('tr').hidden);
            visible[visible.indexOf(event.target) + (event.key === 'ArrowUp' ? -1 : 1)]?.focus();
        });
    }

    document.addEventListener('keydown', (event) => {
        if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 's') {
            event.preventDefault();
            if (!document.querySelector('dialog[open]')) entryForm.requestSubmit(saveButton);
        }
    });

    // A search filter must not hide the invalid field that is blocking the save.
    entryForm.addEventListener('invalid', () => {
        const search = entryForm.querySelector('.table-search');
        if (!search?.value) return;
        search.value = '';
        search.dispatchEvent(new Event('input'));
    }, true);

    // Ask before leaving. These run in the capture phase, ahead of the loading overlay.
    const mayLeave = (event) => {
        if (!isDirty()) return true;
        if (window.confirm('You have unsaved changes. Leave without saving?')) {
            leaving = true;
            return true;
        }
        event.preventDefault();
        event.stopImmediatePropagation();
        return false;
    };

    document.addEventListener('click', (event) => {
        if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest?.('a[href]');
        if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
        if (link.getAttribute('href').startsWith('#')) return;
        mayLeave(event);
    }, true);

    document.addEventListener('submit', (event) => {
        if (event.target === entryForm) {
            leaving = true;
        } else if (event.target.method !== 'dialog') {
            mayLeave(event);
        }
    }, true);

    const picker = document.querySelector('[data-assessment-picker]');
    const savedChoice = picker?.value;
    document.addEventListener('change', (event) => {
        if (event.target === picker && !mayLeave(event)) picker.value = savedChoice;
    }, true);

    window.addEventListener('beforeunload', (event) => {
        if (leaving || !isDirty()) return;
        event.preventDefault();
        event.returnValue = '';
    });
    window.addEventListener('pageshow', () => { leaving = false; });

    refresh();
}
