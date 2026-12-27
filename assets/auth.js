document.addEventListener('click', (event) => {
    const toggle = event.target instanceof Element ? event.target.closest('[data-password-toggle]') : null;
    if (!(toggle instanceof HTMLButtonElement)) return;

    const input = document.getElementById(toggle.getAttribute('aria-controls'));
    const showIcon = toggle.querySelector('[data-password-icon-show]');
    const hideIcon = toggle.querySelector('[data-password-icon-hide]');
    if (!(input instanceof HTMLInputElement) || !showIcon || !hideIcon) return;

    const revealPassword = input.type === 'password';
    input.type = revealPassword ? 'text' : 'password';
    toggle.setAttribute('aria-label', revealPassword ? 'Masquer le mot de passe' : 'Afficher le mot de passe');
    toggle.setAttribute('aria-pressed', String(revealPassword));
    showIcon.hidden = revealPassword;
    hideIcon.hidden = !revealPassword;
});
