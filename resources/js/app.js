const shell = document.querySelector('.app-shell');
const sidebarToggle = document.querySelector('[data-toggle-sidebar]');
const sidebarStorageKey = 'cccc-rog.sidebar-collapsed';

if (shell && sidebarToggle) {
    const setSidebarCollapsed = (collapsed, persist = false) => {
        shell.classList.toggle('sidebar-collapsed', collapsed);
        sidebarToggle.setAttribute('aria-pressed', String(collapsed));
        sidebarToggle.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
        sidebarToggle.title = collapsed ? 'Expand sidebar' : 'Collapse sidebar';

        if (persist) window.localStorage.setItem(sidebarStorageKey, String(collapsed));
    };

    setSidebarCollapsed(window.localStorage.getItem(sidebarStorageKey) === 'true');
    sidebarToggle.addEventListener('click', () => {
        setSidebarCollapsed(!shell.classList.contains('sidebar-collapsed'), true);
    });
}

document.querySelector('[data-toggle-menu]')?.addEventListener('click', () => {
    shell?.classList.toggle('menu-open');
});

document.querySelector('[data-close-menu]')?.addEventListener('click', () => {
    shell?.classList.remove('menu-open');
});

document.querySelectorAll('[data-dismiss-flash]').forEach((button) => {
    button.addEventListener('click', () => button.closest('.flash-message')?.remove());
});

document.querySelectorAll('[data-toggle-password]').forEach((button) => {
    const inputId = button.getAttribute('aria-controls');
    const input = inputId ? document.getElementById(inputId) : null;
    if (!(input instanceof HTMLInputElement)) return;

    button.addEventListener('click', () => {
        const isVisible = input.type === 'text';
        input.type = isVisible ? 'password' : 'text';
        button.textContent = isVisible ? 'Show' : 'Hide';
        button.setAttribute('aria-label', isVisible ? 'Show password' : 'Hide password');
        button.setAttribute('aria-pressed', String(!isVisible));
    });
});

document.querySelectorAll('[data-open-modal]').forEach((button) => {
    button.addEventListener('click', () => {
        const dialog = document.getElementById(button.dataset.openModal);
        if (!(dialog instanceof HTMLDialogElement) || dialog.open) return;

        dialog.showModal();

        const pdfFrame = dialog.querySelector('[data-src]');
        if (pdfFrame instanceof HTMLIFrameElement && !pdfFrame.hasAttribute('src')) {
            pdfFrame.src = pdfFrame.dataset.src ?? '';
        }
    });
});

document.querySelectorAll('[data-close-modal]').forEach((button) => {
    button.addEventListener('click', () => button.closest('dialog')?.close());
});

document.querySelectorAll('dialog[data-auto-open]').forEach((dialog) => {
    if (dialog instanceof HTMLDialogElement && !dialog.open) dialog.showModal();
});

document.querySelectorAll('dialog.app-modal').forEach((dialog) => {
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close();
    });
});

const tableRenderers = [];

document.querySelectorAll('.data-table:not([data-server-table])').forEach((table) => {
    const tbody = table.tBodies[0];
    const tableWrap = table.closest('.table-wrap, .attendance-table-wrap');
    const rows = tbody ? [...tbody.rows].filter((row) => !row.querySelector('.empty-state')) : [];
    if (!tbody || !tableWrap?.parentElement || rows.length === 0) return;

    const controls = document.createElement('div');
    controls.className = 'table-controls';

    const search = document.createElement('input');
    search.type = 'search';
    search.className = 'text-input table-search';
    search.placeholder = 'Search this table';
    search.setAttribute('aria-label', 'Search table rows');
    search.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') event.preventDefault();
    });

    const pagination = document.createElement('div');
    pagination.className = 'table-pagination';

    const info = document.createElement('span');
    info.className = 'table-page-info';
    info.setAttribute('aria-live', 'polite');

    const previous = document.createElement('button');
    previous.type = 'button';
    previous.className = 'button button-small button-light table-page-button';
    previous.textContent = 'Previous';
    previous.setAttribute('aria-label', 'Previous table page');

    const next = document.createElement('button');
    next.type = 'button';
    next.className = 'button button-small button-light table-page-button';
    next.textContent = 'Next';
    next.setAttribute('aria-label', 'Next table page');

    pagination.append(previous, info, next);
    controls.append(search, pagination);
    tableWrap.parentElement.insertBefore(controls, tableWrap);

    const emptyRow = tbody.insertRow();
    emptyRow.className = 'empty-state';
    emptyRow.hidden = true;
    const emptyCell = emptyRow.insertCell();
    emptyCell.colSpan = table.tHead?.rows[0]?.cells.length || 1;
    emptyCell.textContent = 'No matching records.';

    const pageSize = 10;
    let currentPage = 1;
    let visibleRows = rows;
    const render = (showAll = false) => {
        if (showAll) {
            rows.forEach((row) => {
                row.hidden = false;
            });
            emptyRow.hidden = rows.length > 0;

            return;
        }

        const query = search.value.trim().toLowerCase();
        visibleRows = rows.filter((row) => row.textContent.toLowerCase().includes(query));
        const pageCount = Math.max(1, Math.ceil(visibleRows.length / pageSize));
        currentPage = Math.min(currentPage, pageCount);
        const start = (currentPage - 1) * pageSize;
        const pageRows = new Set(visibleRows.slice(start, start + pageSize));

        rows.forEach((row) => {
            row.hidden = !pageRows.has(row);
        });
        emptyRow.hidden = visibleRows.length > 0;
        info.textContent = visibleRows.length > 0
            ? `Showing ${start + 1}-${Math.min(start + pageSize, visibleRows.length)} of ${visibleRows.length}`
            : 'No matching records';
        previous.disabled = currentPage <= 1;
        next.disabled = currentPage >= pageCount;
    };

    search.addEventListener('input', () => {
        currentPage = 1;
        render();
    });
    previous.addEventListener('click', () => {
        currentPage -= 1;
        render();
    });
    next.addEventListener('click', () => {
        currentPage += 1;
        render();
    });

    render();
    tableRenderers.push(render);
});

window.addEventListener('beforeprint', () => {
    tableRenderers.forEach((render) => render(true));
});
window.addEventListener('afterprint', () => {
    tableRenderers.forEach((render) => render());
});

document.querySelector('[data-assessment-picker]')?.addEventListener('change', (event) => {
    window.location.assign(event.currentTarget.value);
});

const existingCoursePicker = document.querySelector('#existing-course');
const courseFields = document.querySelector('[data-course-fields]');
const accountRolePicker = document.querySelector('[data-account-role]');
const teacherAccountFields = document.querySelector('[data-teacher-account-fields]');

const syncCourseFields = () => {
    if (!courseFields) return;

    const usesExistingCourse = Boolean(existingCoursePicker && existingCoursePicker.value !== '');
    const isTeacherRole = accountRolePicker?.value === 'teacher';
    courseFields.hidden = usesExistingCourse;
    courseFields.querySelectorAll('input').forEach((input) => {
        input.required = !usesExistingCourse && ['semester', 'academic_year', 'course_code', 'course_title', 'section', 'credits'].includes(input.name);
        input.disabled = !isTeacherRole || usesExistingCourse;
    });
};

const syncTeacherAccountFields = () => {
    if (!accountRolePicker || !teacherAccountFields) return;

    const isTeacherRole = accountRolePicker.value === 'teacher';
    teacherAccountFields.hidden = !isTeacherRole;
    teacherAccountFields.querySelectorAll('input, select, textarea, button').forEach((control) => {
        control.disabled = !isTeacherRole;
    });
    syncCourseFields();
};

accountRolePicker?.addEventListener('change', syncTeacherAccountFields);
existingCoursePicker?.addEventListener('change', syncCourseFields);
syncTeacherAccountFields();

const attendanceForm = document.querySelector('.attendance-panel');
if (attendanceForm) {
    const checkboxes = [...attendanceForm.querySelectorAll('[data-attendance-checkbox]')];
    const absentCount = document.querySelector('[data-absent-count]');
    const presentCount = document.querySelector('[data-present-count]');

    checkboxes.forEach((checkbox) => {
        checkbox.addEventListener('change', () => {
            const absent = checkboxes.filter((item) => item.checked).length;
            if (absentCount) absentCount.textContent = String(absent);
            if (presentCount) presentCount.textContent = String(checkboxes.length - absent);
        });
    });
}
