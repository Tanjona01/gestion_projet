import './bootstrap.js';
import './auth.js';

const companySelect = document.querySelector('[data-company-select]');
const newCompanyField = document.querySelector('[data-new-company]');
if (companySelect && newCompanyField) {
    const toggleCompany = () => {
        const isNew = companySelect.value === '__new__';
        newCompanyField.hidden = !isNew;
        const input = newCompanyField.querySelector('input');
        input.required = isNew;
        if (!isNew) input.value = '';
    };
    companySelect.addEventListener('change', toggleCompany);
    toggleCompany();
}

const projectSearch = document.querySelector('[data-project-search]');
const projectStatus = document.querySelector('[data-project-status]');

if (projectSearch && projectStatus) {
    const cards = [...document.querySelectorAll('[data-project-card]')];
    const emptyState = document.querySelector('[data-project-empty]');

    const filterProjects = () => {
        const query = projectSearch.value.trim().toLocaleLowerCase('fr');
        let visibleCount = 0;

        cards.forEach((card) => {
            const matchesSearch = card.dataset.search.includes(query);
            const matchesStatus = projectStatus.value === 'all' || card.dataset.status === projectStatus.value;
            const visible = matchesSearch && matchesStatus;
            card.hidden = !visible;
            visibleCount += Number(visible);
        });

        emptyState.hidden = visibleCount > 0;
    };

    projectSearch.addEventListener('input', filterProjects);
    projectStatus.addEventListener('change', filterProjects);
}

const clientSearch = document.querySelector('[data-client-search]');

if (clientSearch) {
    const rows = [...document.querySelectorAll('[data-client-row]')];
    const emptyState = document.querySelector('[data-client-empty]');

    clientSearch.addEventListener('input', () => {
        const query = clientSearch.value.trim().toLocaleLowerCase('fr');
        let visibleCount = 0;

        rows.forEach((row) => {
            const visible = row.dataset.search.includes(query);
            row.hidden = !visible;
            visibleCount += Number(visible);
        });

        emptyState.hidden = visibleCount > 0;
    });
}

const clientHomeLink = document.querySelector('[data-client-home-link]');
const clientProjectsLink = document.querySelector('[data-client-projects-link]');
const clientProjectsSection = document.getElementById('mes-projets');

if (clientProjectsLink && clientProjectsSection) {
    const projectsUrl = new URL(clientProjectsLink.href);
    const updateClientNavigation = () => {
        const projectsAreActive = window.location.hash === projectsUrl.hash;
        clientProjectsLink.classList.toggle('on', projectsAreActive);
        clientHomeLink?.classList.toggle('on', !projectsAreActive);
    };

    updateClientNavigation();
    window.addEventListener('hashchange', updateClientNavigation);

    clientProjectsLink.addEventListener('click', (event) => {
        if (window.location.pathname !== projectsUrl.pathname) {
            return;
        }

        event.preventDefault();
        if (window.location.hash !== projectsUrl.hash) {
            window.history.pushState(null, '', projectsUrl.hash);
        }
        clientProjectsSection.scrollIntoView({ behavior: 'smooth', block: 'start' });
        updateClientNavigation();
    });
}

document.addEventListener('click', (event) => {
    const button = event.target instanceof Element ? event.target.closest('[data-preview-reload]') : null;
    if (!(button instanceof HTMLButtonElement)) return;

    const frame = document.getElementById(button.dataset.previewReload);
    if (frame instanceof HTMLIFrameElement) frame.src = frame.src;
});

