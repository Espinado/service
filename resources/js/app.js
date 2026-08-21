const INSTALL_DISMISSED_KEY = 'car-service-install-dismissed-at';
const DISMISS_FOR_MS = 7 * 24 * 60 * 60 * 1000;

let deferredInstallPrompt = null;

const isInstalled = () => (
    window.matchMedia('(display-mode: standalone)').matches
    || window.navigator.standalone === true
);

const isIos = () => (
    /iphone|ipad|ipod/i.test(window.navigator.userAgent)
    && !window.MSStream
);

const wasRecentlyDismissed = () => {
    const dismissedAt = Number(window.localStorage.getItem(INSTALL_DISMISSED_KEY) || 0);

    return Date.now() - dismissedAt < DISMISS_FOR_MS;
};

const getInstallElements = () => ({
    prompt: document.getElementById('install-app-prompt'),
    description: document.getElementById('install-app-description'),
    installButton: document.getElementById('install-app-button'),
    dismissButton: document.getElementById('dismiss-install-app'),
    closeButton: document.getElementById('close-install-app'),
});

const hideInstallPrompt = () => {
    getInstallElements().prompt?.classList.add('hidden');
};

const showInstallPrompt = ({ ios = false } = {}) => {
    if (isInstalled() || wasRecentlyDismissed()) {
        return;
    }

    const elements = getInstallElements();

    if (!elements.prompt) {
        return;
    }

    if (ios) {
        elements.description.textContent = 'Нажмите «Поделиться», затем «На экран Домой».';
        elements.installButton.classList.add('hidden');
    } else {
        elements.description.textContent = 'Добавьте автосервис на телефон или компьютер для быстрого запуска.';
        elements.installButton.classList.remove('hidden');
    }

    elements.prompt.classList.remove('hidden');
};

const dismissInstallPrompt = () => {
    window.localStorage.setItem(INSTALL_DISMISSED_KEY, String(Date.now()));
    hideInstallPrompt();
};

const initializeInstallPrompt = () => {
    const elements = getInstallElements();

    if (!elements.prompt || elements.prompt.dataset.initialized === 'true') {
        return;
    }

    elements.prompt.dataset.initialized = 'true';

    elements.installButton?.addEventListener('click', async () => {
        if (!deferredInstallPrompt) {
            return;
        }

        deferredInstallPrompt.prompt();
        await deferredInstallPrompt.userChoice;
        deferredInstallPrompt = null;
        hideInstallPrompt();
    });

    elements.dismissButton?.addEventListener('click', dismissInstallPrompt);
    elements.closeButton?.addEventListener('click', dismissInstallPrompt);

    if (isIos() && !isInstalled()) {
        showInstallPrompt({ ios: true });
    } else if (deferredInstallPrompt) {
        showInstallPrompt();
    }
};

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    deferredInstallPrompt = event;
    showInstallPrompt();
});

window.addEventListener('appinstalled', () => {
    deferredInstallPrompt = null;
    window.localStorage.removeItem(INSTALL_DISMISSED_KEY);
    hideInstallPrompt();
});

if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js');
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeInstallPrompt, { once: true });
} else {
    initializeInstallPrompt();
}

document.addEventListener('livewire:navigated', initializeInstallPrompt);
