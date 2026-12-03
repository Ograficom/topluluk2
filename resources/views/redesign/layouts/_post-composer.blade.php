{{-- Yeni gönderi penceresi: "Yaz" ve [data-post-composer-trigger] taşıyan her bağlantı posts.create sayfasını getirir,
     içindeki .post-create-modal-page'i (sitenin editor.js'li formu) bu sayfanın üstünde açar. Sitenin kendi düzeninden
     (layouts/app.blade.php, @auth içindeki betik) olduğu gibi alındı; orada değişirse burası da değişmeli. --}}
<script>
(() => {
    if (window.__ografiPostComposerBound) return;
    window.__ografiPostComposerBound = true;

    let composerReturnFocus = null;
    let composerPreviousOverflow = '';

    const closeComposer = () => {
        const modal = document.querySelector('.post-create-modal-page[data-live-composer="1"]');
        if (!modal) return;

        modal.querySelector('form')?.dispatchEvent(new Event('ografi:composer-close'));
        modal.remove();
        document.body.classList.remove('post-composer-open');
        document.body.style.overflow = composerPreviousOverflow;

        if (composerReturnFocus && document.contains(composerReturnFocus)) {
            composerReturnFocus.focus({ preventScroll: true });
        }
        composerReturnFocus = null;
    };

    document.addEventListener('click', async (event) => {
        const trigger = event.target.closest('[data-post-composer-trigger]');
        if (trigger) {
            event.preventDefault();
            if (document.querySelector('.post-create-modal-page[data-live-composer="1"]')) return;

            const originalText = trigger.innerHTML;
            trigger.setAttribute('aria-busy', 'true');

            try {
                const response = await fetch(trigger.href, {
                    cache: 'no-store',
                    credentials: 'same-origin',
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }
                });
                if (!response.ok) throw new Error('Composer request failed: ' + response.status);

                const html = await response.text();
                const parsed = new DOMParser().parseFromString(html, 'text/html');
                const source = parsed.querySelector('.post-create-modal-page');
                if (!source) throw new Error('Composer markup not found');

                composerReturnFocus = document.activeElement instanceof HTMLElement
                    ? document.activeElement
                    : trigger;
                composerPreviousOverflow = document.body.style.overflow;

                const modal = source.cloneNode(true);
                modal.dataset.liveComposer = '1';
                modal.setAttribute('role', 'dialog');
                modal.setAttribute('aria-modal', 'true');
                modal.setAttribute('aria-label', modal.querySelector('.repost-modal-heading')?.textContent.trim() || 'Yeni yayın');

                document.body.appendChild(modal);
                // Yeni tasarıma özgü tek ek: formun dışında duran stiller (Konum, Widget, Video pencereleri) de gelsin.
                // Eski düzende bu pencereler stillerini ayrıca eski stil dosyalarından alıyordu; yeni sayfalarda o dosyalar yok.
                parsed.querySelectorAll('style[id^="post-"]').forEach(style => {
                    if (!document.getElementById(style.id)) document.head.appendChild(style.cloneNode(true));
                });
                document.body.classList.add('post-composer-open');
                document.body.style.overflow = 'hidden';

                const composerScripts = Array.from(parsed.querySelectorAll('script')).filter(script =>
                    !script.src && (
                        script.textContent.includes('const start = () =>') ||
                        script.textContent.includes('const initComposerDetails = () =>')
                    )
                );
                composerScripts.forEach(oldScript => {
                    const newScript = document.createElement('script');
                    newScript.textContent = oldScript.textContent;
                    document.body.appendChild(newScript);
                });

                modal.querySelector('#quote-comment, #post-title')?.focus();
            } catch (error) {
                console.error('Post composer açılamadı:', error);
                window.location.href = trigger.href;
            } finally {
                trigger.removeAttribute('aria-busy');
                trigger.innerHTML = originalText;
            }
            return;
        }

        const liveModal = document.querySelector('.post-create-modal-page[data-live-composer="1"]');
        if (!liveModal) return;

        const expandButton = event.target.closest('[data-post-composer-expand]');
        if (expandButton) {
            const expanded = liveModal.classList.toggle('is-expanded');
            expandButton.setAttribute('aria-pressed', expanded ? 'true' : 'false');
            expandButton.setAttribute('aria-label', expanded ? 'Küçült' : 'Genişlet');
            return;
        }

        // Ignore backdrop clicks so an unfinished post is not discarded accidentally.
        const closeButton = event.target.closest('.addpost__modal-close');
        if (closeButton && liveModal.contains(closeButton)) {
            event.preventDefault();
            closeComposer();
        }
    });

    document.addEventListener('keydown', event => {
        const modal = document.querySelector('.post-create-modal-page[data-live-composer="1"]');
        if (!modal) return;

        if (event.key === 'Escape') {
            const openPanel = modal.querySelector('[data-composer-location-panel]:not([hidden]), [data-composer-video-panel]:not([hidden])');
            if (openPanel) {
                event.preventDefault();
                openPanel.hidden = true;
                modal.querySelector('[data-composer-location-toggle]')?.setAttribute('aria-expanded', 'false');
                modal.querySelector('[data-composer-video-toggle]')?.setAttribute('aria-expanded', 'false');
                return;
            }

            const openSettings = modal.querySelector('.post-composer-advanced[open]');
            if (openSettings) {
                event.preventDefault();
                openSettings.open = false;
                return;
            }

            event.preventDefault();
            closeComposer();
            return;
        }

        if (event.key !== 'Tab') return;

        const focusable = Array.from(modal.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]):not([type="hidden"]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
        )).filter(element => element.getClientRects().length > 0);

        if (!focusable.length) {
            event.preventDefault();
            modal.focus();
            return;
        }

        const first = focusable[0];
        const last = focusable[focusable.length - 1];

        if (event.shiftKey && (document.activeElement === first || !modal.contains(document.activeElement))) {
            event.preventDefault();
            last.focus();
        } else if (!event.shiftKey && (document.activeElement === last || !modal.contains(document.activeElement))) {
            event.preventDefault();
            first.focus();
        }
    });
})();
</script>
