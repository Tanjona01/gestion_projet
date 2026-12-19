import './bootstrap.js';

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
