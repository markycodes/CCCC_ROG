document.addEventListener('DOMContentLoaded', () => {
    const toggle = document.querySelector('[data-checklist-menu-toggle]');
    const menu = document.getElementById('checklist-mobile-menu');

    if (!(toggle instanceof HTMLButtonElement) || !(menu instanceof HTMLElement)) {
        return;
    }

    const closeMenu = () => {
        toggle.setAttribute('aria-expanded', 'false');
        menu.classList.remove('is-open');
    };

    toggle.addEventListener('click', () => {
        const isExpanded = toggle.getAttribute('aria-expanded') === 'true';
        toggle.setAttribute('aria-expanded', String(!isExpanded));
        menu.classList.toggle('is-open', !isExpanded);
    });

    document.addEventListener('click', (event) => {
        if (event.target instanceof Node && !toggle.contains(event.target) && !menu.contains(event.target)) {
            closeMenu();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') {
            closeMenu();
        }
    });
});
