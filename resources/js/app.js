let deferredInstallPrompt = null;
let dismissedForPageLoad = false;
let installedAppDetected = false;

const isInstalled = () => (
    installedAppDetected
    || window.matchMedia('(display-mode: standalone)').matches
    || window.navigator.standalone === true
);

const detectInstalledApp = async () => {
    if (isInstalled()) {
        return true;
    }

    if ('getInstalledRelatedApps' in navigator) {
        try {
            const relatedApps = await navigator.getInstalledRelatedApps();
            installedAppDetected = relatedApps.some((app) => app.platform === 'webapp');
        } catch {
            installedAppDetected = false;
        }
    }

    return isInstalled();
};

const isIos = () => (
    /iphone|ipad|ipod/i.test(window.navigator.userAgent)
    && !window.MSStream
);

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

const showInstallPrompt = ({ ios = false, manual = false } = {}) => {
    if (isInstalled() || dismissedForPageLoad) {
        return;
    }

    const elements = getInstallElements();

    if (!elements.prompt) {
        return;
    }

    if (ios) {
        elements.description.textContent = 'Нажмите «Поделиться», затем «На экран Домой».';
        elements.installButton.classList.add('hidden');
    } else if (manual) {
        elements.description.textContent = 'Откройте меню браузера и выберите «Установить приложение».';
        elements.installButton.classList.add('hidden');
    } else {
        elements.description.textContent = 'Добавьте автосервис на телефон или компьютер для быстрого запуска.';
        elements.installButton.classList.remove('hidden');
    }

    elements.prompt.classList.remove('hidden');
};

const dismissInstallPrompt = () => {
    dismissedForPageLoad = true;
    hideInstallPrompt();
};

const initializeInstallPrompt = async () => {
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

    if (await detectInstalledApp()) {
        hideInstallPrompt();

        return;
    }

    if (isIos() && !isInstalled()) {
        showInstallPrompt({ ios: true });
    } else if (deferredInstallPrompt) {
        showInstallPrompt();
    } else {
        window.setTimeout(() => showInstallPrompt({ manual: true }), 1000);
    }
};

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    deferredInstallPrompt = event;
    showInstallPrompt();
});

window.addEventListener('appinstalled', () => {
    deferredInstallPrompt = null;
    installedAppDetected = true;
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
