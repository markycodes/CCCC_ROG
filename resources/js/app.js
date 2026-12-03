const shell = document.querySelector('.app-shell');
const sidebarToggle = document.querySelector('[data-toggle-sidebar]');
const sidebarStorageKey = 'cccc-rog.sidebar-collapsed';

// Build skeleton shapes from visible page text and controls.
const createPageLoadingScreen = () => {
    const loadingScreen = document.createElement('div');
    loadingScreen.className = 'page-loading-screen';
    loadingScreen.setAttribute('aria-hidden', 'true');

    const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, {
        // Skip text that should not appear as a visible skeleton bar.
        acceptNode(node) {
            const parent = node.parentElement;
            if (!parent || !node.textContent?.trim()) return NodeFilter.FILTER_REJECT;
            if (parent.closest('script, style, noscript, template, [aria-hidden="true"], .page-loading-screen, input, select, textarea, button')) {
                return NodeFilter.FILTER_REJECT;
            }

            const style = window.getComputedStyle(parent);
            return style.display === 'none' || style.visibility === 'hidden'
                ? NodeFilter.FILTER_REJECT
                : NodeFilter.FILTER_ACCEPT;
        },
    });

    let node;
    let barCount = 0;
    let visitedNodeCount = 0;
    while ((node = walker.nextNode()) && barCount < 900 && visitedNodeCount < 1800) {
        visitedNodeCount += 1;
        const range = document.createRange();
        range.selectNodeContents(node);

        for (const rect of range.getClientRects()) {
            if (rect.width < 2 || rect.height < 2 || rect.bottom < 0 || rect.top > window.innerHeight) continue;

            const bar = document.createElement('span');
            bar.className = 'page-loading-bar';
            bar.style.left = `${rect.left}px`;
            bar.style.top = `${rect.top + rect.height * 0.22}px`;
            bar.style.width = `${rect.width}px`;
            bar.style.height = `${Math.max(4, rect.height * 0.56)}px`;
            loadingScreen.append(bar);
            barCount += 1;
        }
    }

    let controlCount = 0;
    for (const control of document.querySelectorAll('input:not([type="hidden"]), select, textarea, button, .cf-turnstile')) {
        if (controlCount >= 300) break;

        const rect = control.getBoundingClientRect();
        if (rect.width < 2 || rect.height < 2 || rect.bottom < 0 || rect.top > window.innerHeight) continue;

        const shape = document.createElement('span');
        shape.className = 'page-loading-control';
        shape.style.left = `${rect.left}px`;
        shape.style.top = `${rect.top}px`;
        shape.style.width = `${rect.width}px`;
        shape.style.height = `${rect.height}px`;
        shape.style.borderRadius = window.getComputedStyle(control).borderRadius;
        loadingScreen.append(shape);
        controlCount += 1;
    }

    return loadingScreen;
};

// Hide page content and place the measured loading overlay above it.
const showPageLoadingScreen = () => {
    if (document.body.classList.contains('page-loading-active')) return;

    document.body.classList.add('page-loading-active');
    document.body.setAttribute('aria-busy', 'true');
    document.body.append(createPageLoadingScreen());
};

// Remove the loading state and its overlay after navigation completes.
const hidePageLoadingScreen = () => {
    document.body.classList.remove('page-loading-active');
    document.body.removeAttribute('aria-busy');
    document.querySelector('.page-loading-screen')?.remove();
};

// Open dialogs requested by the current page after its loading overlay clears.
const openAutoOpenDialogs = () => {
    document.querySelectorAll('dialog[data-auto-open]').forEach((dialog) => { // Preserve validation-driven and requested dialogs.
        if (dialog instanceof HTMLDialogElement && !dialog.open) dialog.showModal();
    });
};

if (document.readyState !== 'complete') {
    showPageLoadingScreen();
    window.addEventListener('load', () => { // Clear the overlay before showing auto-open dialogs.
        hidePageLoadingScreen();
        openAutoOpenDialogs();
    }, { once: true });
} else {
    openAutoOpenDialogs();
}

window.addEventListener('pageshow', (event) => { // Clear stale loading state when restored from browser history.
    if (event.persisted) hidePageLoadingScreen();
});

document.addEventListener('click', (event) => { // Show loading feedback for same-origin link navigation.
    if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;

    const anchor = event.target instanceof Element ? event.target.closest('a[href]') : null;
    if (!anchor || anchor.hasAttribute('download') || (anchor.target && anchor.target !== '_self')) return;

    const destination = new URL(anchor.href, window.location.href);
    if (destination.origin !== window.location.origin) return;
    if (destination.pathname === window.location.pathname && destination.search === window.location.search) return;

    showPageLoadingScreen();
});

document.addEventListener('submit', (event) => { // Show loading feedback for same-origin form submissions.
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() === 'dialog') return;
    if (form.target && form.target !== '_self') return;
    if (new URL(form.action, window.location.href).origin !== window.location.origin) return;

    showPageLoadingScreen();
});

if (shell && sidebarToggle) {
    // Apply the sidebar state and optionally save it for the next page visit.
    const setSidebarCollapsed = (collapsed, persist = false) => {
        shell.classList.toggle('sidebar-collapsed', collapsed);
        sidebarToggle.setAttribute('aria-pressed', String(collapsed));
        sidebarToggle.setAttribute('aria-label', collapsed ? 'Expand sidebar' : 'Collapse sidebar');
        sidebarToggle.title = collapsed ? 'Expand sidebar' : 'Collapse sidebar';

        if (persist) window.localStorage.setItem(sidebarStorageKey, String(collapsed));
    };

    setSidebarCollapsed(window.localStorage.getItem(sidebarStorageKey) === 'true');
    sidebarToggle.addEventListener('click', () => { // Toggle and persist the user's sidebar preference.
        setSidebarCollapsed(!shell.classList.contains('sidebar-collapsed'), true);
    });
}

document.querySelector('[data-toggle-menu]')?.addEventListener('click', () => { // Open the responsive navigation menu.
    shell?.classList.toggle('menu-open');
});

document.querySelector('[data-close-menu]')?.addEventListener('click', () => { // Close the responsive menu from its scrim.
    shell?.classList.remove('menu-open');
});

document.querySelectorAll('[data-dismiss-flash]').forEach((button) => { // Attach dismissal to each flash message control.
    button.addEventListener('click', () => button.closest('.flash-message')?.remove()); // Remove the associated message.
});

document.querySelectorAll('[data-toggle-password]').forEach((button) => { // Connect each visibility toggle to its password input.
    const inputId = button.getAttribute('aria-controls');
    const input = inputId ? document.getElementById(inputId) : null;
    if (!(input instanceof HTMLInputElement)) return;

    button.addEventListener('click', () => { // Switch visibility and keep button accessibility state in sync.
        const isVisible = input.type === 'text';
        input.type = isVisible ? 'password' : 'text';
        button.textContent = isVisible ? 'Show' : 'Hide';
        button.setAttribute('aria-label', isVisible ? 'Show password' : 'Hide password');
        button.setAttribute('aria-pressed', String(!isVisible));
    });
});

document.querySelectorAll('[data-open-modal]').forEach((button) => { // Connect modal trigger buttons to their dialogs.
    button.addEventListener('click', () => { // Open the dialog named by the trigger.
        const dialog = document.getElementById(button.dataset.openModal);
        if (!(dialog instanceof HTMLDialogElement) || dialog.open) return;

        dialog.showModal();

        const pdfFrame = dialog.querySelector('[data-src]');
        if (pdfFrame instanceof HTMLIFrameElement && !pdfFrame.hasAttribute('src')) {
            pdfFrame.src = pdfFrame.dataset.src ?? '';
        }
    });
});

document.querySelectorAll('[data-close-modal]').forEach((button) => { // Attach close behavior to each dialog close button.
    button.addEventListener('click', () => button.closest('dialog')?.close()); // Close the containing dialog.
});

document.querySelectorAll('dialog.app-modal').forEach((dialog) => { // Allow clicking a modal backdrop to close its dialog.
    dialog.addEventListener('click', (event) => { // Close only when the backdrop itself receives the click.
        if (event.target === dialog) dialog.close();
    });
});

const tableRenderers = [];

document.querySelectorAll('.data-table:not([data-server-table])').forEach((table) => { // Add client-side tools to eligible tables.
    const tbody = table.tBodies[0];
    const tableWrap = table.closest('.table-wrap, .attendance-table-wrap');
    const rows = tbody ? [...tbody.rows].filter((row) => !row.querySelector('.empty-state')) : []; // Exclude the table's empty-state row.
    if (!tbody || !tableWrap?.parentElement || rows.length === 0) return;

    const controls = document.createElement('div');
    controls.className = 'table-controls';

    const search = document.createElement('input');
    search.type = 'search';
    search.className = 'text-input table-search';
    search.placeholder = 'Search this table';
    search.setAttribute('aria-label', 'Search table rows');
    search.addEventListener('keydown', (event) => { // Keep Enter from submitting an enclosing form.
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
    // Filter rows, update pagination, and show only the current page.
    const render = (showAll = false) => {
        if (showAll) {
            rows.forEach((row) => { // Restore every row for print output.
                row.hidden = false;
            });
            emptyRow.hidden = rows.length > 0;

            return;
        }

        const query = search.value.trim().toLowerCase();
        visibleRows = rows.filter((row) => row.textContent.toLowerCase().includes(query)); // Match the search term against row text.
        const pageCount = Math.max(1, Math.ceil(visibleRows.length / pageSize));
        currentPage = Math.min(currentPage, pageCount);
        const start = (currentPage - 1) * pageSize;
        const pageRows = new Set(visibleRows.slice(start, start + pageSize));

        rows.forEach((row) => { // Hide rows outside the filtered current page.
            row.hidden = !pageRows.has(row);
        });
        emptyRow.hidden = visibleRows.length > 0;
        info.textContent = visibleRows.length > 0
            ? `Showing ${start + 1}-${Math.min(start + pageSize, visibleRows.length)} of ${visibleRows.length}`
            : 'No matching records';
        previous.disabled = currentPage <= 1;
        next.disabled = currentPage >= pageCount;
    };

    search.addEventListener('input', () => { // Reset to the first page whenever the search changes.
        currentPage = 1;
        render();
    });
    previous.addEventListener('click', () => { // Move to the preceding table page.
        currentPage -= 1;
        render();
    });
    next.addEventListener('click', () => { // Move to the following table page.
        currentPage += 1;
        render();
    });

    render();
    tableRenderers.push(render);
});

window.addEventListener('beforeprint', () => { // Temporarily reveal all rows before printing.
    tableRenderers.forEach((render) => render(true)); // Restore each table's complete row set.
});
window.addEventListener('afterprint', () => { // Reapply table pagination after printing.
    tableRenderers.forEach((render) => render()); // Restore each table's current search and page.
});

document.querySelector('[data-assessment-picker]')?.addEventListener('change', (event) => { // Navigate to the selected assessment.
    showPageLoadingScreen();
    window.location.assign(event.currentTarget.value);
});

const existingCoursePicker = document.querySelector('#existing-course');
const courseFields = document.querySelector('[data-course-fields]');
const accountRolePicker = document.querySelector('[data-account-role]');
const teacherAccountFields = document.querySelector('[data-teacher-account-fields]');

// Toggle course fields and validation based on course reuse and account role.
const syncCourseFields = () => {
    if (!courseFields) return;

    const usesExistingCourse = Boolean(existingCoursePicker && existingCoursePicker.value !== '');
    const isTeacherRole = accountRolePicker?.value === 'teacher';
    courseFields.hidden = usesExistingCourse;
    courseFields.querySelectorAll('input').forEach((input) => { // Require only the fields needed to create a new teacher course.
        input.required = !usesExistingCourse && ['semester', 'academic_year', 'course_code', 'course_title', 'section', 'credits'].includes(input.name);
        input.disabled = !isTeacherRole || usesExistingCourse;
    });
};

// Show and enable teacher-only account fields for teacher roles.
const syncTeacherAccountFields = () => {
    if (!accountRolePicker || !teacherAccountFields) return;

    const isTeacherRole = accountRolePicker.value === 'teacher';
    teacherAccountFields.hidden = !isTeacherRole;
    teacherAccountFields.querySelectorAll('input, select, textarea, button').forEach((control) => { // Disable hidden teacher fields from submission.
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

    checkboxes.forEach((checkbox) => { // Keep attendance totals synchronized with checkbox changes.
        checkbox.addEventListener('change', () => { // Recalculate the present and absent counts.
            const absent = checkboxes.filter((item) => item.checked).length; // Count students marked absent.
            if (absentCount) absentCount.textContent = String(absent);
            if (presentCount) presentCount.textContent = String(checkboxes.length - absent);
        });
    });
}
