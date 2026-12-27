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

const globalAlertDialog = document.querySelector('[data-global-alert-dialog]');

if (globalAlertDialog instanceof HTMLDialogElement) {
    const alertDialogDescription = globalAlertDialog.querySelector('#global-alert-dialog-description');
    const alertDialogConfirm = globalAlertDialog.querySelector('[data-alert-dialog-confirm]');
    const alertDialogCancel = globalAlertDialog.querySelector('[data-alert-dialog-cancel]');
    let pendingAlertControl = null;

    const closeGlobalAlertDialog = () => {
        pendingAlertControl = null;
        if (globalAlertDialog.open) globalAlertDialog.close();
    };

    document.addEventListener('click', (event) => {
        if (
            !event.isTrusted
            || event.defaultPrevented
            || event.button !== 0
            || event.metaKey
            || event.ctrlKey
            || event.shiftKey
            || event.altKey
            || !(event.target instanceof Element)
        ) {
            return;
        }

        const control = event.target.closest('[data-confirm-action]');
        if (
            !(control instanceof HTMLElement)
            || control.closest('[data-global-alert-dialog]')
            || control.matches(':disabled')
            || control.closest('[inert], [aria-disabled="true"]')
        ) {
            return;
        }

        if (globalAlertDialog.open) return;

        event.preventDefault();
        event.stopImmediatePropagation();
        pendingAlertControl = control;

        const label = control.getAttribute('aria-label')
            || control.innerText?.trim().replace(/\s+/g, ' ')
            || (control instanceof HTMLInputElement ? control.value : '')
            || control.getAttribute('title')
            || 'this action';

        if (alertDialogDescription instanceof HTMLElement) {
            alertDialogDescription.textContent = `Do you want to continue with "${label}"?`;
        }

        globalAlertDialog.showModal();
    }, true);

    alertDialogCancel?.addEventListener('click', closeGlobalAlertDialog);
    globalAlertDialog.addEventListener('cancel', () => {
        pendingAlertControl = null;
    });
    globalAlertDialog.addEventListener('close', () => {
        pendingAlertControl = null;
    });
    alertDialogConfirm?.addEventListener('click', () => {
        const control = pendingAlertControl;
        closeGlobalAlertDialog();

        if (control instanceof HTMLElement && control.isConnected && !control.matches(':disabled')) {
            control.click();
        }
    });
}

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
    if (form.matches('[data-manta-form]') || form.hasAttribute('data-manta-form')) return;
    if (event.defaultPrevented) return;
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

const quickSearch = document.querySelector('[data-quick-search]');

if (quickSearch instanceof HTMLDetailsElement) {
    const desktopLayout = window.matchMedia('(min-width: 851px)');
    const syncQuickSearchVisibility = () => {
        quickSearch.open = desktopLayout.matches;
    };

    syncQuickSearchVisibility();
    desktopLayout.addEventListener('change', syncQuickSearchVisibility);
}

if (shell && document.querySelector('.side-nav')) {
    const sidebarTooltip = document.createElement('div');
    sidebarTooltip.className = 'sidebar-tooltip';
    sidebarTooltip.id = 'sidebar-tooltip';
    sidebarTooltip.setAttribute('role', 'tooltip');
    sidebarTooltip.hidden = true;
    document.body.append(sidebarTooltip);

    let hoveredSidebarLink = null;
    let focusedSidebarLink = null;
    let describedSidebarLink = null;

    const findSidebarLink = (target) => (
        target instanceof Element ? target.closest('.nav-link[data-tooltip]') : null
    );

    const updateSidebarTooltip = () => {
        const link = focusedSidebarLink ?? hoveredSidebarLink;
        if (
            !link
            || !shell.classList.contains('sidebar-collapsed')
            || !window.matchMedia('(min-width: 851px)').matches
        ) {
            sidebarTooltip.hidden = true;
            describedSidebarLink?.removeAttribute('aria-describedby');
            describedSidebarLink = null;

            return;
        }

        sidebarTooltip.textContent = link.dataset.tooltip ?? '';
        sidebarTooltip.dataset.side = 'right';
        sidebarTooltip.hidden = false;
        if (describedSidebarLink !== link) {
            describedSidebarLink?.removeAttribute('aria-describedby');
            link.setAttribute('aria-describedby', sidebarTooltip.id);
            describedSidebarLink = link;
        }

        const bounds = link.getBoundingClientRect();
        const left = Math.min(bounds.right + 9, window.innerWidth - sidebarTooltip.offsetWidth - 8);
        sidebarTooltip.style.left = `${Math.max(8, left)}px`;
        sidebarTooltip.style.top = `${bounds.top + bounds.height / 2}px`;
    };

    document.addEventListener('pointerover', (event) => {
        const link = findSidebarLink(event.target);
        if (!link) return;

        hoveredSidebarLink = link;
        updateSidebarTooltip();
    });

    document.addEventListener('pointerout', (event) => {
        const link = findSidebarLink(event.target);
        if (!link || link !== hoveredSidebarLink) return;
        if (event.relatedTarget instanceof Node && link.contains(event.relatedTarget)) return;

        hoveredSidebarLink = null;
        updateSidebarTooltip();
    });

    document.addEventListener('focusin', (event) => {
        const link = findSidebarLink(event.target);
        if (!link) return;

        focusedSidebarLink = link;
        updateSidebarTooltip();
    });

    document.addEventListener('focusout', (event) => {
        const link = findSidebarLink(event.target);
        if (!link || link !== focusedSidebarLink) return;
        if (event.relatedTarget instanceof Node && link.contains(event.relatedTarget)) return;

        focusedSidebarLink = null;
        updateSidebarTooltip();
    });

    window.addEventListener('resize', updateSidebarTooltip);
    document.addEventListener('scroll', updateSidebarTooltip, true);
}

document.querySelector('[data-toggle-menu]')?.addEventListener('click', () => { // Open the responsive navigation menu.
    shell?.classList.toggle('menu-open');
});

document.querySelector('[data-close-menu]')?.addEventListener('click', () => { // Close the responsive menu from its scrim.
    shell?.classList.remove('menu-open');
});

const notificationBell = document.querySelector('[data-notification-bell]');
const notificationToggle = notificationBell?.querySelector('[data-notification-toggle]');
const notificationPanel = notificationBell?.querySelector('[data-notification-panel]');

if (notificationToggle instanceof HTMLButtonElement && notificationPanel instanceof HTMLElement) {
    const closeNotificationPanel = (restoreFocus = false) => {
        notificationToggle.setAttribute('aria-expanded', 'false');
        notificationPanel.hidden = true;

        if (restoreFocus) notificationToggle.focus();
    };

    notificationToggle.addEventListener('click', () => {
        const isExpanded = notificationToggle.getAttribute('aria-expanded') === 'true';
        notificationToggle.setAttribute('aria-expanded', String(!isExpanded));
        notificationPanel.hidden = isExpanded;
    });

    document.addEventListener('click', (event) => {
        if (event.target instanceof Node && !notificationBell.contains(event.target)) {
            closeNotificationPanel();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !notificationPanel.hidden) {
            closeNotificationPanel(true);
        }
    });
}

const profileMenu = document.querySelector('[data-profile-menu]');
const profileMenuToggle = profileMenu?.querySelector('[data-profile-menu-toggle]');
const profileMenuPanel = profileMenu?.querySelector('[data-profile-menu-panel]');

if (profileMenuToggle instanceof HTMLButtonElement && profileMenuPanel instanceof HTMLElement) {
    const closeProfileMenu = (restoreFocus = false) => {
        profileMenuToggle.setAttribute('aria-expanded', 'false');
        profileMenuPanel.hidden = true;

        if (restoreFocus) profileMenuToggle.focus();
    };

    profileMenuToggle.addEventListener('click', () => {
        const isExpanded = profileMenuToggle.getAttribute('aria-expanded') === 'true';
        profileMenuToggle.setAttribute('aria-expanded', String(!isExpanded));
        profileMenuPanel.hidden = isExpanded;
    });

    document.addEventListener('click', (event) => {
        if (event.target instanceof Node && !profileMenu.contains(event.target)) {
            closeProfileMenu();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !profileMenuPanel.hidden) {
            closeProfileMenu(true);
        }
    });
}

const workflowTour = document.querySelector('[data-workflow-tour]');
const workflowTourButton = document.querySelector('[data-tour-replay]');
const pageTourButton = document.querySelector('[data-page-tour-replay]');

if (workflowTour instanceof HTMLElement && workflowTourButton instanceof HTMLButtonElement) {
    const tourCard = workflowTour.querySelector('[data-tour-card], .workflow-tour-card');
    const spotlight = workflowTour.querySelector('[data-tour-spotlight]');
    const title = workflowTour.querySelector('[data-tour-title]');
    const description = workflowTour.querySelector('[data-tour-description]');
    const kicker = workflowTour.querySelector('[data-tour-kicker]');
    const stepCount = workflowTour.querySelector('[data-tour-step-count]');
    const tourEyebrow = workflowTour.querySelector('[data-tour-eyebrow]');
    const progressTrack = workflowTour.querySelector('[data-tour-progress-track]');
    const progressBar = workflowTour.querySelector('[data-tour-progress-bar]');
    const previousButton = workflowTour.querySelector('[data-tour-previous]');
    const nextButton = workflowTour.querySelector('[data-tour-next]');
    const skipButtons = workflowTour.querySelectorAll('[data-tour-skip]');
    const workflowStepDefinitions = [...workflowTour.querySelectorAll('[data-tour-step]')];
    const pageStepDefinitions = [...workflowTour.querySelectorAll('[data-page-tour-step]')];
    const tourStorageKey = `cccc-rog.workflow-tour.v1.${workflowTour.dataset.tourUser}`;
    const pageTourStorageKey = `cccc-rog.page-tour.v1.${workflowTour.dataset.tourUser}.${workflowTour.dataset.tourPage}`;
    let activeSteps = [];
    let activeStepIndex = 0;
    let activeTourMode = 'workflow';
    let activeTarget = null;
    let previousFocus = null;
    let sidebarWasCollapsed = false;
    let menuWasOpen = false;
    let tourIsOpen = false;

    const isVisibleTarget = (element) => {
        if (!(element instanceof HTMLElement) || element.getClientRects().length === 0) return false;

        const style = window.getComputedStyle(element);
        return style.visibility !== 'hidden' && style.display !== 'none';
    };

    const getStepTarget = (step) => {
        const target = document.querySelector(step.dataset.target ?? '');
        if (isVisibleTarget(target)) return target;

        const fallback = step.dataset.fallback
            ? document.querySelector(step.dataset.fallback)
            : null;

        return isVisibleTarget(fallback) ? fallback : null;
    };

    const updateSpotlightPosition = () => {
        if (!tourIsOpen || !isVisibleTarget(activeTarget) || !(spotlight instanceof HTMLElement) || !(tourCard instanceof HTMLElement)) return;

        const targetRect = activeTarget.getBoundingClientRect();
        const padding = 6;
        const spotlightLeft = Math.max(4, targetRect.left - padding);
        const spotlightTop = Math.max(4, targetRect.top - padding);
        const spotlightWidth = Math.min(window.innerWidth - spotlightLeft - 4, targetRect.width + padding * 2);
        const spotlightHeight = Math.min(window.innerHeight - spotlightTop - 4, targetRect.height + padding * 2);
        spotlight.style.left = `${spotlightLeft}px`;
        spotlight.style.top = `${spotlightTop}px`;
        spotlight.style.width = `${Math.max(28, spotlightWidth)}px`;
        spotlight.style.height = `${Math.max(28, spotlightHeight)}px`;
        spotlight.hidden = false;

        const cardRect = tourCard.getBoundingClientRect();
        const margin = 16;
        const cardLeft = Math.min(
            Math.max(margin, targetRect.left),
            Math.max(margin, window.innerWidth - cardRect.width - margin),
        );
        const spaceBelow = window.innerHeight - targetRect.bottom - margin;
        const cardTop = spaceBelow >= cardRect.height + 16
            ? targetRect.bottom + 16
            : Math.max(margin, targetRect.top - cardRect.height - 16);

        tourCard.style.left = `${cardLeft}px`;
        tourCard.style.top = `${Math.min(cardTop, window.innerHeight - cardRect.height - margin)}px`;
    };

    const showTourStep = (index) => {
        activeStepIndex = index;
        const step = activeSteps[activeStepIndex];
        if (!step || !isVisibleTarget(step.target)) return;

        activeTarget = step.target;

        if (title instanceof HTMLElement) title.textContent = step.element.dataset.title ?? '';
        if (description instanceof HTMLElement) description.textContent = step.element.dataset.description ?? '';
        if (kicker instanceof HTMLElement) kicker.textContent = step.element.dataset.kicker ?? '';
        if (tourEyebrow instanceof HTMLElement) {
            tourEyebrow.textContent = activeTourMode === 'page' ? 'THIS PAGE · QUICK GUIDE' : 'YOUR QUICK-START QUEST';
        }
        if (stepCount instanceof HTMLElement) stepCount.textContent = `STAGE ${activeStepIndex + 1} OF ${activeSteps.length}`;
        if (progressBar instanceof HTMLElement) progressBar.style.width = `${((activeStepIndex + 1) / activeSteps.length) * 100}%`;
        if (progressTrack instanceof HTMLElement) progressTrack.setAttribute('aria-valuenow', String(Math.round(((activeStepIndex + 1) / activeSteps.length) * 100)));
        if (previousButton instanceof HTMLButtonElement) previousButton.disabled = activeStepIndex === 0;
        if (nextButton instanceof HTMLButtonElement) {
            nextButton.textContent = activeStepIndex === activeSteps.length - 1
                ? (activeTourMode === 'page' ? 'Finish guide' : 'Finish quest')
                : 'Next step';
        }

        activeTarget.scrollIntoView({
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth',
            block: 'center',
            inline: 'nearest',
        });
        window.requestAnimationFrame(updateSpotlightPosition);
        window.setTimeout(updateSpotlightPosition, 250);
    };

    const restoreNavigation = () => {
        shell?.classList.toggle('sidebar-collapsed', sidebarWasCollapsed);
        shell?.classList.toggle('menu-open', menuWasOpen);

        if (sidebarToggle instanceof HTMLButtonElement) {
            sidebarToggle.setAttribute('aria-pressed', String(sidebarWasCollapsed));
            sidebarToggle.setAttribute('aria-label', sidebarWasCollapsed ? 'Expand sidebar' : 'Collapse sidebar');
            sidebarToggle.title = sidebarWasCollapsed ? 'Expand sidebar' : 'Collapse sidebar';
        }
    };

    const closeTour = (markComplete, continueToPage = false) => {
        if (!tourIsOpen) return;

        if (markComplete) {
            window.localStorage.setItem(activeTourMode === 'page' ? pageTourStorageKey : tourStorageKey, 'completed');
        }
        tourIsOpen = false;
        workflowTour.hidden = true;
        document.body.classList.remove('workflow-tour-active');
        workflowTourButton.setAttribute('aria-expanded', 'false');
        pageTourButton instanceof HTMLButtonElement && pageTourButton.setAttribute('aria-expanded', 'false');
        document.removeEventListener('keydown', handleTourKeydown);
        restoreNavigation();
        activeTarget = null;
        previousFocus instanceof HTMLElement && previousFocus.isConnected && previousFocus.focus();
        previousFocus = null;

        if (continueToPage && activeTourMode === 'workflow' && window.localStorage.getItem(pageTourStorageKey) !== 'completed') {
            window.setTimeout(() => startTour('page'), 300);
        }
    };

    const handleTourKeydown = (event) => {
        if (event.key === 'Escape') {
            event.preventDefault();
            closeTour(true, activeTourMode === 'workflow');
            return;
        }

        if (event.key === 'ArrowRight' && nextButton instanceof HTMLButtonElement) {
            event.preventDefault();
            nextButton.click();
            return;
        }

        if (event.key === 'ArrowLeft' && previousButton instanceof HTMLButtonElement && !previousButton.disabled) {
            event.preventDefault();
            previousButton.click();
            return;
        }

        if (event.key === 'Tab' && tourCard instanceof HTMLElement) {
            const focusableElements = [...tourCard.querySelectorAll('button:not(:disabled)')];
            const first = focusableElements[0];
            const last = focusableElements[focusableElements.length - 1];

            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last?.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first?.focus();
            }
        }
    };

    const startTour = (mode = 'workflow') => {
        if (tourIsOpen) return;

        activeTourMode = mode;
        previousFocus = document.activeElement;
        sidebarWasCollapsed = shell?.classList.contains('sidebar-collapsed') ?? false;
        menuWasOpen = shell?.classList.contains('menu-open') ?? false;
        shell?.classList.remove('sidebar-collapsed');

        if (sidebarToggle instanceof HTMLButtonElement) {
            sidebarToggle.setAttribute('aria-pressed', 'false');
            sidebarToggle.setAttribute('aria-label', 'Collapse sidebar');
            sidebarToggle.title = 'Collapse sidebar';
        }

        if (window.innerWidth <= 850) shell?.classList.add('menu-open');

        activeSteps = (activeTourMode === 'page' ? pageStepDefinitions : workflowStepDefinitions)
            .map((element) => ({ element, target: getStepTarget(element) }))
            .filter((step) => step.target instanceof HTMLElement);

        if (activeSteps.length === 0 || !(tourCard instanceof HTMLElement)) {
            restoreNavigation();
            return;
        }

        tourIsOpen = true;
        workflowTour.hidden = false;
        document.body.classList.add('workflow-tour-active');
        workflowTourButton.setAttribute('aria-expanded', 'true');
        pageTourButton instanceof HTMLButtonElement && pageTourButton.setAttribute('aria-expanded', 'true');
        document.addEventListener('keydown', handleTourKeydown);
        showTourStep(0);
        nextButton instanceof HTMLButtonElement && nextButton.focus();
    };

    previousButton instanceof HTMLButtonElement && previousButton.addEventListener('click', () => {
        if (activeStepIndex > 0) showTourStep(activeStepIndex - 1);
    });

    nextButton instanceof HTMLButtonElement && nextButton.addEventListener('click', () => {
        if (activeStepIndex === activeSteps.length - 1) {
            closeTour(true, activeTourMode === 'workflow');
            return;
        }

        showTourStep(activeStepIndex + 1);
    });

    skipButtons.forEach((button) => {
        button.addEventListener('click', () => closeTour(true, activeTourMode === 'workflow'));
    });

    workflowTourButton.addEventListener('click', () => startTour('workflow'));
    pageTourButton instanceof HTMLButtonElement && pageTourButton.addEventListener('click', () => startTour('page'));
    window.addEventListener('resize', updateSpotlightPosition);
    window.addEventListener('scroll', updateSpotlightPosition, true);

    const startFirstVisitTour = () => {
        const openDialog = document.querySelector('dialog[open]');

        if (openDialog instanceof HTMLDialogElement) {
            openDialog.addEventListener('close', startFirstVisitTour, { once: true });
            return;
        }

        if (window.localStorage.getItem(tourStorageKey) !== 'completed') {
            startTour('workflow');
        } else if (window.localStorage.getItem(pageTourStorageKey) !== 'completed') {
            startTour('page');
        }
    };

    if (document.readyState === 'complete') {
        startFirstVisitTour();
    } else {
        window.addEventListener('load', startFirstVisitTour, { once: true });
    }
}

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
        dialog.querySelector('[data-manta-form] input')?.focus();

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

const prospectusPreviewDialog = document.querySelector('#prospectus-preview-dialog');

if (prospectusPreviewDialog instanceof HTMLDialogElement) {
    const prospectusTitle = prospectusPreviewDialog.querySelector('#prospectus-preview-title');
    const prospectusFrame = prospectusPreviewDialog.querySelector('[data-prospectus-frame]');
    const prospectusLoading = prospectusPreviewDialog.querySelector('[data-prospectus-loading]');
    const prospectusError = prospectusPreviewDialog.querySelector('[data-prospectus-error]');
    const prospectusRetry = prospectusPreviewDialog.querySelector('[data-prospectus-retry]');
    let activeRequest = 0;
    let requestController = null;
    let pdfObjectUrl = null;
    let lastProspectusUrl = '';
    let lastStudentName = '';

    const showProspectusError = () => {
        prospectusLoading.hidden = true;
        prospectusFrame.hidden = true;
        prospectusError.hidden = false;
    };

    const loadProspectus = async (url, studentName) => {
        const requestId = ++activeRequest;
        requestController?.abort();
        requestController = new AbortController();
        lastProspectusUrl = url;
        lastStudentName = studentName;
        prospectusTitle.textContent = `Prospectus · ${studentName}`;
        prospectusLoading.hidden = false;
        prospectusError.hidden = true;
        prospectusFrame.hidden = true;

        if (!prospectusPreviewDialog.open) prospectusPreviewDialog.showModal();

        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/pdf' },
                signal: requestController.signal,
            });
            const contentType = response.headers.get('content-type')?.split(';', 1)[0].trim().toLowerCase();

            if (!response.ok || contentType !== 'application/pdf') throw new Error('The PDF response was unavailable.');

            const pdf = await response.blob();
            if (await pdf.slice(0, 4).text() !== '%PDF') throw new Error('The PDF response was invalid.');
            if (requestId !== activeRequest) return;

            if (pdfObjectUrl) URL.revokeObjectURL(pdfObjectUrl);
            pdfObjectUrl = URL.createObjectURL(pdf);
            prospectusFrame.src = pdfObjectUrl;
            prospectusFrame.hidden = false;
        } catch (error) {
            if (requestId !== activeRequest || error.name === 'AbortError') return;

            showProspectusError();
        }
    };

    prospectusFrame.addEventListener('load', () => {
        if (pdfObjectUrl && prospectusFrame.src === pdfObjectUrl) prospectusLoading.hidden = true;
    });
    prospectusFrame.addEventListener('error', showProspectusError);
    prospectusRetry.addEventListener('click', () => loadProspectus(lastProspectusUrl, lastStudentName));
    prospectusPreviewDialog.querySelector('[data-close-prospectus]').addEventListener('click', () => {
        prospectusPreviewDialog.close();
    });
    prospectusPreviewDialog.addEventListener('click', (event) => {
        if (event.target === prospectusPreviewDialog) prospectusPreviewDialog.close();
    });
    prospectusPreviewDialog.addEventListener('close', () => {
        activeRequest += 1;
        requestController?.abort();
        requestController = null;

        if (pdfObjectUrl) URL.revokeObjectURL(pdfObjectUrl);
        pdfObjectUrl = null;
        prospectusFrame.removeAttribute('src');
        prospectusFrame.hidden = true;
        prospectusLoading.hidden = true;
        prospectusError.hidden = true;
    });
    document.addEventListener('click', (event) => {
        const trigger = event.target instanceof Element
            ? event.target.closest('[data-prospectus-preview]')
            : null;

        if (!(trigger instanceof HTMLButtonElement) || !trigger.dataset.prospectusUrl) return;

        event.preventDefault();
        loadProspectus(trigger.dataset.prospectusUrl, trigger.dataset.studentName ?? 'Student');
    });
}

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
const accountRolePickers = [...document.querySelectorAll('[data-account-role]')];
const teacherAccountFields = document.querySelector('[data-teacher-account-fields]');

// Toggle course fields and validation based on course reuse and account role.
const syncCourseFields = () => {
    if (!courseFields) return;

    const usesExistingCourse = Boolean(existingCoursePicker && existingCoursePicker.value !== '');
    const isTeacherRole = accountRolePickers.some((picker) => picker.checked && picker.value === 'teacher');
    courseFields.hidden = usesExistingCourse;
    courseFields.querySelectorAll('input').forEach((input) => { // Require only the fields needed to create a new teacher course.
        input.required = !usesExistingCourse && ['semester', 'academic_year', 'course_code', 'course_title', 'section', 'credits'].includes(input.name);
        input.disabled = !isTeacherRole || usesExistingCourse;
    });
};

// Show and enable teacher-only account fields for teacher roles.
const syncTeacherAccountFields = () => {
    if (accountRolePickers.length === 0 || !teacherAccountFields) return;

    const isTeacherRole = accountRolePickers.some((picker) => picker.checked && picker.value === 'teacher');
    teacherAccountFields.hidden = !isTeacherRole;
    teacherAccountFields.querySelectorAll('input, select, textarea, button').forEach((control) => { // Disable hidden teacher fields from submission.
        control.disabled = !isTeacherRole;
    });
    syncCourseFields();
};

accountRolePickers.forEach((picker) => picker.addEventListener('change', (event) => {
    if (event.currentTarget.checked) {
        accountRolePickers.forEach((otherPicker) => {
            const isDualRolePair = ['teacher', 'program_head'].includes(event.currentTarget.value)
                && ['teacher', 'program_head'].includes(otherPicker.value);

            if (otherPicker !== event.currentTarget && !isDualRolePair) {
                otherPicker.checked = false;
            }
        });
    }

    syncTeacherAccountFields();
}));
existingCoursePicker?.addEventListener('change', syncCourseFields);
syncTeacherAccountFields();

const attendanceForm = document.querySelector('.attendance-panel');
if (attendanceForm) {
    const absenceToggles = [...attendanceForm.querySelectorAll('[data-attendance-status]')];
    const statusCounts = new Map(
        [...document.querySelectorAll('[data-status-count]')]
            .map((count) => [count.dataset.statusCount, count])
    );
    const updateAttendanceCounts = () => {
        const absentCount = absenceToggles.filter((toggle) => toggle.checked).length;

        statusCounts.get('absent').textContent = String(absentCount);
        statusCounts.get('present').textContent = String(absenceToggles.length - absentCount);

        for (const toggle of absenceToggles) {
            toggle.parentElement.querySelector('[data-attendance-label]').textContent = toggle.checked
                ? 'Absent'
                : 'Present';
        }
    };

    absenceToggles.forEach((toggle) => toggle.addEventListener('change', updateAttendanceCounts));
    updateAttendanceCounts();
}

document.querySelectorAll('[data-available-course]').forEach((select) => {
    select.addEventListener('change', () => {
        const form = select.closest('form');
        if (!(form instanceof HTMLFormElement) || !(select instanceof HTMLSelectElement)) return;

        const selectedOption = select.options[select.selectedIndex];
        const codeInput = form.querySelector('[name="course_code"]');
        const titleInput = form.querySelector('[name="course_title"]');
        const creditsInput = form.querySelector('[name="credits"]');

        if (codeInput instanceof HTMLInputElement) codeInput.value = select.value;
        if (titleInput instanceof HTMLInputElement) titleInput.value = selectedOption.dataset.courseTitle ?? '';
        if (creditsInput instanceof HTMLInputElement) creditsInput.value = selectedOption.dataset.courseCredits ?? '3';
    });
});

const mantaAssistantForm = document.querySelector('[data-manta-form]');
const mantaMessages = document.querySelector('[data-manta-messages]');
const mantaInput = mantaAssistantForm?.querySelector('input[name="question"]');
const mantaSendButton = mantaAssistantForm?.querySelector('[data-manta-send]');
const mantaSuggestions = document.querySelector('[data-manta-suggestions]');
const mantaCsrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

if (
    mantaAssistantForm instanceof HTMLFormElement
    && mantaMessages instanceof HTMLElement
    && mantaInput instanceof HTMLInputElement
    && mantaSendButton instanceof HTMLButtonElement
) {
    const appendMantaMessage = (role, text) => {
        const message = document.createElement('div');
        message.className = `manta-message is-${role}`;

        if (role === 'assistant') {
            const avatar = document.createElement('span');
            avatar.className = 'manta-message-avatar';
            avatar.setAttribute('aria-hidden', 'true');
            const image = document.createElement('img');
            image.src = '/assets/img/manta_body.png';
            avatar.append(image);
            message.append(avatar);
        }

        const copy = document.createElement('div');
        const label = document.createElement('strong');
        label.textContent = role === 'assistant' ? 'Manta' : 'You';
        const paragraph = document.createElement('p');
        paragraph.textContent = text;
        copy.append(label, paragraph);
        message.append(copy);
        mantaMessages.append(message);
        mantaMessages.scrollTop = mantaMessages.scrollHeight;
    };

    const appendMantaResults = (results) => {
        if (!Array.isArray(results)) return;

        results.forEach((result) => {
            if (!(result instanceof Object)) return;

            const card = document.createElement('section');
            card.className = 'manta-result-card';
            const heading = document.createElement('h3');
            heading.textContent = typeof result.title === 'string' ? result.title : 'Verified gradebook data';
            card.append(heading);

            if (typeof result.summary === 'string') {
                const summary = document.createElement('p');
                summary.className = 'manta-result-summary';
                summary.textContent = result.summary;
                card.append(summary);
            }

            if (result.type === 'metrics' && Array.isArray(result.metrics)) {
                const metrics = document.createElement('dl');
                metrics.className = 'manta-result-metrics';
                result.metrics.forEach((metric) => {
                    if (!Array.isArray(metric) || metric.length < 2) return;
                    const item = document.createElement('div');
                    const label = document.createElement('dt');
                    const value = document.createElement('dd');
                    label.textContent = String(metric[0]);
                    value.textContent = String(metric[1]);
                    item.append(label, value);
                    metrics.append(item);
                });
                card.append(metrics);
            } else if (Array.isArray(result.columns) && Array.isArray(result.rows)) {
                const table = document.createElement('table');
                table.className = 'manta-result-table';
                const head = document.createElement('thead');
                const headerRow = document.createElement('tr');
                result.columns.forEach((column) => {
                    const cell = document.createElement('th');
                    cell.scope = 'col';
                    cell.textContent = String(column);
                    headerRow.append(cell);
                });
                head.append(headerRow);
                const body = document.createElement('tbody');
                result.rows.forEach((row) => {
                    if (!Array.isArray(row)) return;
                    const tableRow = document.createElement('tr');
                    row.forEach((value) => {
                        const cell = document.createElement('td');
                        cell.textContent = value === null ? '' : String(value);
                        tableRow.append(cell);
                    });
                    body.append(tableRow);
                });
                table.append(head, body);
                card.append(table);

                if (result.download === true) {
                    const downloadButton = document.createElement('button');
                    downloadButton.type = 'button';
                    downloadButton.className = 'button button-small button-light manta-export-button';
                    downloadButton.textContent = 'Download CSV';
                    downloadButton.addEventListener('click', () => {
                        const escapeCell = (value) => {
                            let text = value === null ? '' : String(value);
                            if (/^[\s]*[=+\-@]/.test(text)) text = `'${text}`;
                            return `"${text.replaceAll('"', '""')}"`;
                        };
                        const csv = [
                            result.columns.map(escapeCell).join(','),
                            ...result.rows.map((row) => row.map(escapeCell).join(',')),
                        ].join('\r\n');
                        const blob = new Blob([`\uFEFF${csv}`], { type: 'text/csv;charset=utf-8' });
                        const url = URL.createObjectURL(blob);
                        const link = document.createElement('a');
                        link.href = url;
                        link.download = `${String(result.title ?? 'grade-report').replace(/[^a-z0-9]+/gi, '-').toLowerCase()}.csv`;
                        link.click();
                        URL.revokeObjectURL(url);
                    });
                    card.append(downloadButton);
                }
            }

            if (result.truncated === true) {
                const note = document.createElement('p');
                note.className = 'manta-result-note';
                note.textContent = 'The displayed results are limited for readability.';
                card.append(note);
            }

            mantaMessages.append(card);
        });

        mantaMessages.scrollTop = mantaMessages.scrollHeight;
    };

    const appendMantaConfirmation = (confirmation) => {
        if (!(confirmation instanceof Object) || typeof confirmation.confirmation_id !== 'string') return;

        const card = document.createElement('section');
        card.className = 'manta-confirmation-card';
        card.dataset.confirmationId = confirmation.confirmation_id;
        const heading = document.createElement('h3');
        heading.textContent = 'Confirm grade change';
        const details = document.createElement('p');
        const oldScore = confirmation.old_score === null
            ? 'not entered'
            : `${Number(confirmation.old_score).toFixed(2)} / ${Number(confirmation.maximum_score).toFixed(2)}`;
        details.textContent = `${confirmation.student}: ${confirmation.assessment}, ${oldScore} → ${Number(confirmation.new_score).toFixed(2)} / ${Number(confirmation.maximum_score).toFixed(2)}.`;
        const actions = document.createElement('div');
        actions.className = 'manta-confirmation-actions';
        const confirmButton = document.createElement('button');
        confirmButton.type = 'button';
        confirmButton.className = 'button button-small button-primary';
        confirmButton.dataset.mantaConfirm = '';
        confirmButton.textContent = 'Confirm update';
        const cancelButton = document.createElement('button');
        cancelButton.type = 'button';
        cancelButton.className = 'button button-small button-light';
        cancelButton.dataset.mantaCancel = '';
        cancelButton.textContent = 'Cancel';
        actions.append(confirmButton, cancelButton);
        card.append(heading, details, actions);
        mantaMessages.append(card);
        mantaMessages.scrollTop = mantaMessages.scrollHeight;
    };

    const postMantaAction = async (url, confirmationId) => {
        const card = mantaMessages.querySelector(`[data-confirmation-id="${CSS.escape(confirmationId)}"]`);
        const buttons = card?.querySelectorAll('button') ?? [];
        buttons.forEach((button) => { button.disabled = true; });

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': mantaCsrfToken,
                },
                body: JSON.stringify({ confirmation_id: confirmationId }),
            });
            const data = await response.json();
            if (!response.ok) {
                if (response.status < 500) card?.remove();
                throw new Error(data.message ?? Object.values(data.errors ?? {}).flat()[0] ?? 'Manta could not complete that action.');
            }
            card?.remove();
            appendMantaMessage('assistant', data.answer);
        } catch (error) {
            appendMantaMessage('assistant', error instanceof Error ? error.message : 'Manta could not complete that action.');
            buttons.forEach((button) => { button.disabled = false; });
        }
    };

    const askManta = async (question) => {
        const cleanedQuestion = question.trim();
        if (!cleanedQuestion) return;

        appendMantaMessage('user', cleanedQuestion);
        mantaInput.value = '';
        mantaInput.disabled = true;
        mantaSendButton.disabled = true;
        appendMantaMessage('assistant', 'Thinking this through...');

        try {
            const response = await fetch(mantaAssistantForm.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '',
                },
                body: JSON.stringify({ question: cleanedQuestion }),
            });

            const data = await response.json();
            if (!response.ok) throw new Error(data.message ?? 'Manta could not answer that request.');
            const pendingMessage = [...mantaMessages.querySelectorAll('.manta-message.is-assistant')].at(-1);
            pendingMessage?.remove();
            appendMantaMessage('assistant', typeof data.answer === 'string' ? data.answer : 'I could not find an answer in the active class records.');
            if (typeof data.notice === 'string') appendMantaMessage('assistant', data.notice);
            appendMantaResults(data.results);
            appendMantaConfirmation(data.confirmation);

            if (Array.isArray(data.suggestions)) {
                mantaSuggestions?.replaceChildren();
                data.suggestions.forEach((suggestion) => {
                    if (typeof suggestion !== 'string') return;
                    const button = document.createElement('button');
                    button.type = 'button';
                    button.dataset.mantaQuestion = suggestion;
                    button.textContent = suggestion;
                    mantaSuggestions?.append(button);
                });
            }
        } catch (error) {
            const pendingMessage = [...mantaMessages.querySelectorAll('.manta-message.is-assistant')].at(-1);
            pendingMessage?.remove();
            appendMantaMessage('assistant', error instanceof Error ? error.message : 'I could not answer that right now. Please try again.');
        } finally {
            mantaInput.disabled = false;
            mantaSendButton.disabled = false;
            mantaInput.focus();
        }
    };

    mantaAssistantForm.addEventListener('submit', (event) => {
        event.preventDefault();
        askManta(mantaInput.value);
    });

    mantaSendButton.addEventListener('click', () => askManta(mantaInput.value));

    mantaMessages.addEventListener('click', (event) => {
        const actionButton = event.target instanceof Element
            ? event.target.closest('[data-manta-confirm], [data-manta-cancel]')
            : null;
        const card = actionButton?.closest('[data-confirmation-id]');
        if (!(actionButton instanceof HTMLButtonElement) || !(card instanceof HTMLElement)) return;
        const url = actionButton.hasAttribute('data-manta-confirm')
            ? mantaAssistantForm.dataset.mantaConfirmUrl
            : mantaAssistantForm.dataset.mantaCancelUrl;
        if (url && card.dataset.confirmationId) postMantaAction(url, card.dataset.confirmationId);
    });

    mantaSuggestions?.addEventListener('click', (event) => {
        const suggestion = event.target instanceof Element
            ? event.target.closest('[data-manta-question]')
            : null;
        if (suggestion instanceof HTMLElement) askManta(suggestion.dataset.mantaQuestion ?? '');
    });
}

document.querySelectorAll('[data-searchable-student]').forEach((container) => {
    const input = container.querySelector('.student-combobox-input');
    const hiddenInput = container.querySelector('input[type="hidden"][name="student_id"]');
    const optionsContainer = container.querySelector('.student-combobox-options');
    if (!(input instanceof HTMLInputElement) || !(hiddenInput instanceof HTMLInputElement) || !optionsContainer) return;

    const form = container.closest('form');
    const courseSelect = form?.querySelector('[data-assignment-course-select]');
    const assignmentHint = form?.querySelector('[data-assignment-hint]');
    const defaultCourseLabels = courseSelect instanceof HTMLSelectElement
        ? new Map([...courseSelect.options].map((option) => [option.value, option.dataset.defaultLabel ?? option.textContent ?? '']))
        : new Map();
    let searchRequest = 0;

    const normalizeCourseCode = (courseCode) => String(courseCode ?? '').replace(/\s+/g, '').toUpperCase();

    const updateAssignedCourses = (assignedCourses) => {
        if (!(courseSelect instanceof HTMLSelectElement)) return;

        const assignedCoursesByCode = new Map();
        assignedCourses.forEach((course) => {
            const normalizedCode = normalizeCourseCode(course.course_code);
            if (normalizedCode !== '') assignedCoursesByCode.set(normalizedCode, course);
        });

        [...courseSelect.options].forEach((option) => {
            if (!option.value) return;

            const assignedCourse = assignedCoursesByCode.get(normalizeCourseCode(option.dataset.courseCode));
            option.disabled = assignedCourse !== undefined;
            option.textContent = defaultCourseLabels.get(option.value) ?? option.textContent;

            if (assignedCourse !== undefined) {
                option.textContent += ` · Already assigned in ${assignedCourse.section}`;
            }
        });
        courseSelect.value = '';

        if (assignmentHint instanceof HTMLElement) {
            assignmentHint.textContent = assignedCourses.length === 0
                ? 'No subjects are assigned to this student yet.'
                : `Already assigned: ${assignedCourses.map((course) => (
                    `${course.course_code} · ${course.section} (${course.teacher_name ?? 'No teacher'})`
                )).join('; ')}. These subjects are disabled.`;
        }
    };

    const closeOptions = () => {
        optionsContainer.hidden = true;
        input.setAttribute('aria-expanded', 'false');
    };

    const getOptions = () => [...optionsContainer.querySelectorAll('[data-student-id]')];

    const searchStudents = async () => {
        const requestId = ++searchRequest;
        const query = input.value.trim();
        const searchUrl = new URL(container.dataset.studentSearchUrl ?? '', window.location.origin);
        searchUrl.searchParams.set('q', query);

        try {
            const response = await fetch(searchUrl, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            });
            if (!response.ok) throw new Error('Student search failed.');

            const data = await response.json();
            if (requestId !== searchRequest) return;

            optionsContainer.replaceChildren();

            const students = Array.isArray(data.students) ? data.students : [];
            if (students.length === 0) {
                const empty = document.createElement('p');
                empty.className = 'student-combobox-empty';
                empty.textContent = 'No students found.';
                optionsContainer.append(empty);
            } else {
                students.forEach((student) => {
                    const option = document.createElement('button');
                    option.type = 'button';
                    option.className = 'student-combobox-option';
                    option.setAttribute('role', 'option');
                    option.dataset.studentId = String(student.id);
                    option.dataset.studentLabel = student.label;
                    const assignedCourses = Array.isArray(student.assigned_courses) ? student.assigned_courses : [];
                    option.textContent = assignedCourses.length > 0
                        ? `${student.label} · ${assignedCourses.length} subject(s) assigned`
                        : student.label;
                    option.addEventListener('click', () => {
                        input.value = student.label;
                        hiddenInput.value = String(student.id);
                        input.setCustomValidity('');
                        updateAssignedCourses(assignedCourses);
                        closeOptions();
                    });
                    optionsContainer.append(option);
                });
            }

            optionsContainer.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        } catch {
            optionsContainer.replaceChildren();
            const empty = document.createElement('p');
            empty.className = 'student-combobox-empty';
            empty.textContent = 'Student search is unavailable.';
            optionsContainer.append(empty);
            optionsContainer.hidden = false;
            input.setAttribute('aria-expanded', 'true');
        }
    };

    let searchTimer = null;
    input.addEventListener('focus', searchStudents);
    input.addEventListener('input', () => {
        hiddenInput.value = '';
        input.setCustomValidity('');
        updateAssignedCourses([]);
        window.clearTimeout(searchTimer);
        searchTimer = window.setTimeout(searchStudents, 180);
    });

    input.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') closeOptions();
        if (event.key === 'Enter') {
            const firstVisibleOption = getOptions()[0];
            if (firstVisibleOption) {
                event.preventDefault();
                firstVisibleOption.click();
            }
        }
    });

    container.closest('form')?.addEventListener('submit', (event) => {
        if (hiddenInput.value === '') {
            event.preventDefault();
            input.setCustomValidity('Select a student from the list.');
            input.reportValidity();
        } else {
            input.setCustomValidity('');
        }
    });

    document.addEventListener('click', (event) => {
        if (event.target instanceof Element && !container.contains(event.target)) closeOptions();
    });
});

const teacherStudentDirectory = document.querySelector('.student-directory-grid');
const teacherStudentViewButtons = [...document.querySelectorAll('[data-teacher-student-view]')];

if (teacherStudentDirectory && teacherStudentViewButtons.length > 0) {
    const teacherStudentViewStorageKey = 'cccc-rog.teacher-student-view';

    const setTeacherStudentView = (view, persist = false) => {
        const cardView = view === 'card';
        teacherStudentDirectory.classList.toggle('is-card-view', cardView);
        teacherStudentDirectory.classList.toggle('is-list-view', !cardView);

        teacherStudentViewButtons.forEach((button) => {
            const isActive = button.dataset.teacherStudentView === (cardView ? 'card' : 'list');
            button.classList.toggle('is-active', isActive);
            button.setAttribute('aria-pressed', String(isActive));
        });

        if (persist) window.localStorage.setItem(teacherStudentViewStorageKey, cardView ? 'card' : 'list');
    };

    const savedView = window.localStorage.getItem(teacherStudentViewStorageKey);
    setTeacherStudentView(savedView === 'list' ? 'list' : 'card');

    teacherStudentViewButtons.forEach((button) => {
        button.addEventListener('click', () => setTeacherStudentView(button.dataset.teacherStudentView ?? 'card', true));
    });
}

const studentDirectory = document.querySelector('#student-card-list');
const studentViewButtons = [...document.querySelectorAll('[data-student-view]')];

if (studentDirectory && studentViewButtons.length > 0) {
    const studentViewStorageKey = 'cccc-rog.registrar-student-view';

    const setStudentDirectoryView = (view, persist = false) => {
        const cardView = view === 'card';
        studentDirectory.classList.toggle('is-card-view', cardView);
        studentDirectory.classList.toggle('is-list-view', !cardView);

        studentViewButtons.forEach((button) => {
            const isActive = button.dataset.studentView === (cardView ? 'card' : 'list');
            button.classList.toggle('is-active', isActive);
            button.setAttribute('aria-pressed', String(isActive));
        });

        if (persist) window.localStorage.setItem(studentViewStorageKey, cardView ? 'card' : 'list');
    };

    const savedView = window.localStorage.getItem(studentViewStorageKey);
    setStudentDirectoryView(savedView === 'list' ? 'list' : 'card');

    studentViewButtons.forEach((button) => {
        button.addEventListener('click', () => setStudentDirectoryView(button.dataset.studentView ?? 'card', true));
    });
}
