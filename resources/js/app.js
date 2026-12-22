

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

const initialiserBoutonsMotDePasse = () => {
    document.querySelectorAll('input[type="password"]').forEach((input) => {
        if (input.dataset.passwordToggleReady === 'true') return;

        const parent = input.parentElement;
        if (!parent) return;

        input.dataset.passwordToggleReady = 'true';
        input.classList.add('password-toggle-input', 'w-full', 'pr-12');

        const wrapper = document.createElement('div');
        wrapper.className = 'password-toggle-wrapper relative block w-full';
        parent.insertBefore(wrapper, input);
        wrapper.appendChild(input);

        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'password-toggle-button absolute right-3 top-1/2 z-10 flex h-8 w-8 -translate-y-1/2 items-center justify-center text-gray-500 hover:text-[#388E24] focus:outline-none';
        button.setAttribute('aria-label', 'Afficher le mot de passe');
        button.innerHTML = '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.06 12.35a1 1 0 0 1 0-.7C3.52 8.2 7.24 5 12 5s8.48 3.2 9.94 6.65a1 1 0 0 1 0 .7C20.48 15.8 16.76 19 12 19s-8.48-3.2-9.94-6.65Z"/><circle cx="12" cy="12" r="3"/></svg>';

        button.addEventListener('click', () => {
            const visible = input.type === 'text';
            input.type = visible ? 'password' : 'text';
            button.setAttribute('aria-label', visible ? 'Afficher le mot de passe' : 'Masquer le mot de passe');
            button.innerHTML = visible
                ? '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2.06 12.35a1 1 0 0 1 0-.7C3.52 8.2 7.24 5 12 5s8.48 3.2 9.94 6.65a1 1 0 0 1 0 .7C20.48 15.8 16.76 19 12 19s-8.48-3.2-9.94-6.65Z"/><circle cx="12" cy="12" r="3"/></svg>'
                : '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m2 2 20 20"/><path d="M6.71 6.71C4.7 7.88 3.14 9.57 2.06 11.65a1 1 0 0 0 0 .7C3.52 15.8 7.24 19 12 19c1.56 0 3.03-.34 4.32-.93"/><path d="M10.73 5.07A8.7 8.7 0 0 1 12 5c4.76 0 8.48 3.2 9.94 6.65a1 1 0 0 1 0 .7 11.7 11.7 0 0 1-2.16 3.19"/><path d="M9.88 9.88A3 3 0 0 0 12 15c1.66 0 3-1.34 3-3 0-.83-.34-1.58-.88-2.12"/></svg>';
        });

        wrapper.appendChild(button);
    });
};

const ajusterEspacementMotDePasse = () => {
    document.querySelectorAll('input[type="password"], input.password-toggle-input').forEach((input) => {
        input.classList.add('pr-12');
    });
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        initialiserBoutonsMotDePasse();
        ajusterEspacementMotDePasse();
    });
} else {
    initialiserBoutonsMotDePasse();
    ajusterEspacementMotDePasse();
}
