const BUILD_VERSION_KEY = 'car-service-build-version';
const RELEASE_CHECK_INTERVAL_MS = 30 * 1000;
const SERVICE_WORKER_CHECK_INTERVAL_MS = 5 * 60 * 1000;

let deferredInstallPrompt = null;
let dismissedForPageLoad = false;
let installedAppDetected = false;
let pendingServiceWorkerRegistration = null;
let pendingBuildVersion = null;
let reloadForUpdate = false;
let updateDismissedForPageLoad = false;
let updateNotificationShown = false;
let releaseCheckInProgress = false;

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

const getUpdateElements = () => ({
    prompt: document.getElementById('update-app-prompt'),
    updateButton: document.getElementById('update-app-button'),
    dismissButton: document.getElementById('dismiss-update-app'),
});

const readStoredBuildVersion = () => {
    try {
        return window.localStorage.getItem(BUILD_VERSION_KEY);
    } catch {
        return null;
    }
};

const storeBuildVersion = (version) => {
    if (!version) {
        return;
    }

    try {
        window.localStorage.setItem(BUILD_VERSION_KEY, version);
    } catch {
        // Storage can be unavailable in private browsing modes.
    }
};

const getServerBuildVersion = async () => {
    const response = await fetch(`/app-version?update-check=${Date.now()}`, {
        cache: 'no-store',
        headers: { 'Cache-Control': 'no-cache' },
    });
    const release = await response.json();

    return release.version;
};

const showUpdatePrompt = () => {
    if (updateDismissedForPageLoad) {
        return;
    }

    hideInstallPrompt();
    getUpdateElements().prompt?.classList.remove('hidden');
};

const hideUpdatePrompt = () => {
    getUpdateElements().prompt?.classList.add('hidden');
};

const showSystemUpdateNotification = async (registration) => {
    if (
        updateNotificationShown
        || !registration
        || !('Notification' in window)
        || Notification.permission !== 'granted'
    ) {
        return;
    }

    updateNotificationShown = true;

    await registration.showNotification('Доступно обновление «Автосервиса»', {
        body: 'Откройте приложение и нажмите «Обновить сейчас».',
        icon: '/icons/icon-192-wrench-v2.png',
        badge: '/icons/icon-192-wrench-v2.png',
        tag: 'car-service-update',
        renotify: true,
    });
};

const announceUpdate = (registration, buildVersion = null) => {
    pendingServiceWorkerRegistration = registration;
    pendingBuildVersion = buildVersion || pendingBuildVersion;
    showUpdatePrompt();
    showSystemUpdateNotification(registration);
};

const checkForBuildUpdate = async (registration) => {
    if (releaseCheckInProgress) {
        return;
    }

    releaseCheckInProgress = true;

    try {
        const serverVersion = await getServerBuildVersion();
        const storedVersion = readStoredBuildVersion();

        if (!storedVersion) {
            storeBuildVersion(serverVersion);

            return;
        }

        if (storedVersion !== serverVersion) {
            announceUpdate(registration, serverVersion);
        }
    } catch {
        // A failed update check must not block the application.
    } finally {
        releaseCheckInProgress = false;
    }
};

const initializeUpdatePrompt = () => {
    const elements = getUpdateElements();

    if (!elements.prompt || elements.prompt.dataset.initialized === 'true') {
        return;
    }

    elements.prompt.dataset.initialized = 'true';

    elements.updateButton?.addEventListener('click', async () => {
        if (!pendingBuildVersion) {
            try {
                pendingBuildVersion = await getServerBuildVersion();
            } catch {
                pendingBuildVersion = null;
            }
        }

        storeBuildVersion(pendingBuildVersion);
        reloadForUpdate = true;
        hideUpdatePrompt();

        const waitingWorker = pendingServiceWorkerRegistration?.waiting;

        if (waitingWorker) {
            waitingWorker.postMessage({ type: 'SKIP_WAITING' });
            window.setTimeout(() => window.location.reload(), 5000);
        } else {
            window.location.reload();
        }
    });

    elements.dismissButton?.addEventListener('click', () => {
        updateDismissedForPageLoad = true;
        hideUpdatePrompt();
    });

    if (pendingServiceWorkerRegistration || pendingBuildVersion) {
        showUpdatePrompt();
    }
};

const monitorServiceWorker = (registration) => {
    if (registration.waiting && navigator.serviceWorker.controller) {
        announceUpdate(registration);
    }

    registration.addEventListener('updatefound', () => {
        const installingWorker = registration.installing;

        installingWorker?.addEventListener('statechange', () => {
            if (installingWorker.state === 'installed' && navigator.serviceWorker.controller) {
                announceUpdate(registration);
            }
        });
    });
};

const initializePwaUpdates = async () => {
    if (!('serviceWorker' in navigator)) {
        return;
    }

    try {
        const registration = await navigator.serviceWorker.register('/sw.js', {
            updateViaCache: 'none',
        });

        monitorServiceWorker(registration);
        await registration.update();
        await checkForBuildUpdate(registration);

        const checkReleaseNow = () => checkForBuildUpdate(registration);
        const checkEverythingNow = () => {
            registration.update();
            checkReleaseNow();
        };

        window.setInterval(checkReleaseNow, RELEASE_CHECK_INTERVAL_MS);
        window.setInterval(() => registration.update(), SERVICE_WORKER_CHECK_INTERVAL_MS);
        window.addEventListener('focus', checkEverythingNow);
        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                checkEverythingNow();
            }
        });
    } catch {
        // Service worker support can be blocked by the browser or network.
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

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => {
        initializeInstallPrompt();
        initializeUpdatePrompt();
    }, { once: true });
} else {
    initializeInstallPrompt();
    initializeUpdatePrompt();
}

if ('serviceWorker' in navigator) {
    navigator.serviceWorker.addEventListener('controllerchange', () => {
        if (reloadForUpdate) {
            window.location.reload();
        }
    });

    window.addEventListener('load', initializePwaUpdates);
}

document.addEventListener('livewire:navigated', () => {
    initializeInstallPrompt();
    initializeUpdatePrompt();
});
