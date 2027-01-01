(() => {
    if ('serviceWorker' in navigator) {
        navigator.serviceWorker.register('sw.js').then(() => navigator.serviceWorker.ready)
            .then(reg => reg.active.postMessage('refresh-catalog'))
            .catch(err => console.warn('Offline support unavailable:', err));
    }

    const installed = matchMedia('(display-mode: standalone)').matches || navigator.standalone;
    const ios = /iphone|ipad|ipod/i.test(navigator.userAgent);
    const snoozed = () => { try { return Date.now() < Number(localStorage.getItem('install_snooze')); } catch { return false; } };
    let prompt = null;

    function banner(text, action) {
        if (installed || snoozed() || document.getElementById('installBar')) return;
        const bar = document.createElement('div');
        bar.id = 'installBar';
        bar.setAttribute('role', 'region');
        bar.setAttribute('aria-label', 'Install app');
        const label = document.createElement('span');
        label.textContent = text;
        bar.append(label);
        if (action) {
            const go = document.createElement('button');
            go.className = 'go';
            go.textContent = 'Install app';
            go.onclick = action;
            bar.append(go);
        }
        const no = document.createElement('button');
        no.textContent = 'Not now';
        no.onclick = () => {
            try { localStorage.setItem('install_snooze', Date.now() + 7 * 864e5); } catch {}
            bar.remove();
        };
        bar.append(no);
        document.body.append(bar);
    }

    addEventListener('beforeinstallprompt', e => {
        e.preventDefault();
        prompt = e;
        banner('Get ShopMobile on your home screen', async () => {
            prompt.prompt();
            await prompt.userChoice;
            document.getElementById('installBar')?.remove();
        });
    });
    addEventListener('appinstalled', () => document.getElementById('installBar')?.remove());
    if (ios) banner('To install: tap Share, then Add to Home Screen');

    // Permanent button: works even when the banner was dismissed or the browser offers no prompt
    const button = document.getElementById('installBtn');
    if (button) {
        button.hidden = !!installed;
        button.onclick = async () => {
            if (prompt) {
                prompt.prompt();
                await prompt.userChoice;
                prompt = null;
                document.getElementById('installBar')?.remove();
                return;
            }
            alert(!window.isSecureContext
                ? 'Installing needs a secure (https) address, or localhost on this computer.'
                : ios
                    ? 'In Safari, tap Share, then Add to Home Screen.'
                    : 'Open your browser menu and choose Install app or Add to Home screen. If it is missing, the app may already be installed, or this browser does not support it (try Chrome or Edge).');
        };
        addEventListener('appinstalled', () => { button.hidden = true; });
    }

    const status = () => document.body.classList.toggle('is-offline', !navigator.onLine);
    addEventListener('online', status);
    addEventListener('offline', status);
    status();
})();
