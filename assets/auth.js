document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
    const input = document.getElementById(toggle.getAttribute('aria-controls'));
    const showIcon = toggle.querySelector('[data-password-icon-show]');
    const hideIcon = toggle.querySelector('[data-password-icon-hide]');

    if (!(input instanceof HTMLInputElement) || !showIcon || !hideIcon) {
        throw new Error('Le bouton d’affichage du mot de passe est mal configuré.');
    }

    toggle.addEventListener('click', () => {
        const revealPassword = input.type === 'password';
        input.type = revealPassword ? 'text' : 'password';
        toggle.setAttribute('aria-label', revealPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
        toggle.setAttribute('aria-pressed', String(revealPassword));
        showIcon.hidden = revealPassword;
        hideIcon.hidden = !revealPassword;
    });
});
