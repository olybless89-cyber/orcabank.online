{{-- Installs the inbox as a home screen app. Chrome fires beforeinstallprompt; iOS
     has no such event, so Safari users get the Share menu instructions instead. --}}
<button type="button" id="mail-install-btn" class="mail-install-btn" hidden>
    <i class="fa fa-mobile-alt"></i> Install app
</button>

<script>
    (function () {
        var btn = document.getElementById('mail-install-btn');
        if (!btn) return;

        var standalone = window.matchMedia('(display-mode: standalone)').matches ||
            window.navigator.standalone === true;
        if (standalone) return;

        var ios = /iPad|iPhone|iPod/.test(navigator.userAgent) ||
            (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        var promptEvent = null;
        var hint = document.getElementById('mail-install-hint');

        window.addEventListener('beforeinstallprompt', function (event) {
            event.preventDefault();
            promptEvent = event;
            btn.hidden = false;
        });

        // iOS never fires the event, so offer the manual route straight away.
        if (ios) btn.hidden = false;

        btn.addEventListener('click', function () {
            if (promptEvent) {
                promptEvent.prompt();
                promptEvent.userChoice.then(function () {
                    promptEvent = null;
                    btn.hidden = true;
                });
                return;
            }

            if (!hint) return;
            hint.textContent = ios
                ? 'Tap the Share button, then choose "Add to Home Screen".'
                : 'Open this page in Chrome, then pick "Install app" from the browser menu.';
            hint.hidden = false;
        });
    })();
</script>
