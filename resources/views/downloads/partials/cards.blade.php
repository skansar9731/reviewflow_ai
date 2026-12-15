<div class="grid gap-4 sm:gap-6 lg:grid-cols-2">
    {{-- Android App (APK) --}}
    <section class="flex min-w-0 flex-col justify-between rounded-2xl border border-slate-200/80 bg-white p-5 shadow-xs sm:p-6">
        <div>
            <div class="flex items-start justify-between gap-3">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-700">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M10.5 1.5H8.25A2.25 2.25 0 006 3.75v16.5a2.25 2.25 0 002.25 2.25h7.5A2.25 2.25 0 0018 20.25V3.75a2.25 2.25 0 00-2.25-2.25H13.5m-3 0V3h3V1.5m-3 0h3m-3 18.75h3" />
                    </svg>
                </div>
                <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $androidArtifact ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-600/20' : 'bg-amber-50 text-amber-800 ring-1 ring-amber-600/20' }}">
                    {{ $androidArtifact ? 'Available' : 'Not Published' }}
                </span>
            </div>

            <h2 class="mt-4 text-base font-bold text-slate-900">Android App (APK)</h2>
            <p class="mt-1 text-xs leading-relaxed text-slate-600">
                Official <strong>GSM DIGITAL SOLUTIONS AI</strong> Android application package for managing your business reviews, QR links, and replies on mobile.
            </p>

            @if ($androidArtifact)
                <dl class="mt-4 space-y-1.5 rounded-xl bg-slate-50 p-3 text-xs">
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">App ID</dt>
                        <dd class="truncate font-mono font-medium text-slate-800">{{ $androidArtifact['package_id'] }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Version</dt>
                        <dd class="font-medium text-slate-800">v{{ $androidArtifact['version'] }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">File Size</dt>
                        <dd class="font-medium text-slate-800">{{ $androidArtifact['size_human'] }}</dd>
                    </div>
                    <div class="flex justify-between gap-2">
                        <dt class="text-slate-500">Release Date</dt>
                        <dd class="font-medium text-slate-800">{{ $androidArtifact['release_date'] }}</dd>
                    </div>
                </dl>

                <div class="mt-3 rounded-xl bg-indigo-50/60 p-3 text-xs text-slate-700">
                    <p class="font-semibold text-indigo-950">How to install on Android:</p>
                    <p class="mt-1 text-slate-600">Tap <strong>Download Android APK</strong>, open the downloaded <code>.apk</code> file, and allow installation from your browser if prompted.</p>
                </div>
            @else
                <div class="mt-4 rounded-xl border border-dashed border-slate-200 bg-slate-50/70 p-3 text-xs text-slate-600">
                    No signed Android APK has been published yet. Once the production HTTPS domain is verified and the release APK is signed, it will appear here for download. In the meantime, install the <strong>Web App (PWA)</strong>.
                </div>
            @endif
        </div>

        <div class="mt-5">
            @if ($androidArtifact)
                <a href="{{ route($androidDownloadRoute, ['v' => $androidArtifact['cache_key']]) }}"
                   class="inline-flex min-h-[44px] w-full items-center justify-center rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-indigo-700">
                    Download Android APK
                </a>
            @else
                <button type="button" disabled
                        class="inline-flex min-h-[44px] w-full cursor-not-allowed items-center justify-center rounded-xl border border-slate-200 bg-slate-100 px-4 py-2.5 text-sm font-semibold text-slate-500">
                    Android APK Not Yet Available
                </button>
            @endif
        </div>
    </section>

    {{-- Web App (PWA) --}}
    <section class="flex min-w-0 flex-col justify-between rounded-2xl border border-violet-200 bg-white p-5 shadow-xs sm:p-6">
        <div>
            <div class="flex items-start justify-between gap-3">
                <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-violet-50 text-violet-700">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.75" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                    </svg>
                </div>
                <span id="pwa-status-badge" class="inline-flex items-center rounded-full bg-violet-50 px-2.5 py-0.5 text-xs font-semibold text-violet-700 ring-1 ring-violet-600/20">
                    {{ $pwaManifestExists && $pwaSwExists ? 'Ready to Install' : 'Web App' }}
                </span>
            </div>

            <h2 class="mt-4 text-base font-bold text-slate-900">Web App (PWA)</h2>
            <p class="mt-1 text-xs leading-relaxed text-slate-600">
                Install <strong>GSM DIGITAL SOLUTIONS AI</strong> directly from your browser for an app-like full-screen experience with your existing login session.
            </p>

            <div class="mt-4 space-y-2.5 rounded-xl bg-slate-50 p-3 text-xs text-slate-700">
                <div>
                    <p class="font-semibold text-slate-900">Android (Chrome / Edge):</p>
                    <p class="mt-0.5 text-slate-600">Tap <strong>Install Web App Now</strong> below when available, or open browser menu (<strong>⋮</strong>) &rarr; <strong>Add to Home screen</strong> / <strong>Install app</strong>.</p>
                </div>
                <div id="pwa-ios-instructions">
                    <p class="font-semibold text-slate-900">iPhone / iPad (iOS Safari):</p>
                    <p class="mt-0.5 text-slate-600">Tap the <strong>Share</strong> button (<span aria-hidden="true">⬆️</span>) in Safari &rarr; scroll down and tap <strong>Add to Home Screen</strong>.</p>
                </div>
                <div>
                    <p class="font-semibold text-slate-900">Desktop (Chrome / Edge):</p>
                    <p class="mt-0.5 text-slate-600">Click the <strong>Install</strong> icon in the address bar, or open menu &rarr; <strong>Apps / Save and share</strong> &rarr; <strong>Install GSM DIGITAL SOLUTIONS AI</strong>.</p>
                </div>
            </div>
        </div>

        <div class="mt-5 space-y-2">
            <button type="button" id="pwa-install-btn"
                    class="hidden min-h-[44px] w-full items-center justify-center rounded-xl bg-violet-600 px-4 py-2.5 text-sm font-semibold text-white shadow-xs transition hover:bg-violet-700">
                Install Web App Now
            </button>
            <p id="pwa-install-status" role="status" class="text-center text-xs text-slate-600">
                Use the install instructions above on supported HTTPS browsers.
            </p>
        </div>
    </section>
</div>

<script>
    (function () {
        let deferredPrompt = null;
        const installBtn = document.getElementById('pwa-install-btn');
        const statusText = document.getElementById('pwa-install-status');
        const statusBadge = document.getElementById('pwa-status-badge');
        const iosBlock = document.getElementById('pwa-ios-instructions');

        const isStandalone = window.matchMedia('(display-mode: standalone)').matches || window.navigator.standalone === true;
        const ua = window.navigator.userAgent || '';
        const isIos = /iPad|iPhone|iPod/.test(ua) && !window.MSStream;

        if (isStandalone) {
            if (statusBadge) {
                statusBadge.textContent = 'Installed';
                statusBadge.className = 'inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-600/20';
            }
            if (statusText) {
                statusText.textContent = 'GSM DIGITAL SOLUTIONS AI is already installed and running in app mode.';
            }
            return;
        }

        if (isIos && iosBlock) {
            iosBlock.classList.add('rounded-lg', 'border', 'border-violet-200', 'bg-violet-50/60', 'p-2');
            if (statusText) {
                statusText.textContent = 'On iOS Safari, use Share → Add to Home Screen above.';
            }
        }

        window.addEventListener('beforeinstallprompt', function (event) {
            event.preventDefault();
            deferredPrompt = event;
            if (installBtn) {
                installBtn.classList.remove('hidden');
                installBtn.classList.add('inline-flex');
            }
            if (statusText) {
                statusText.textContent = 'Ready for one-click Web App installation.';
            }
        });

        installBtn?.addEventListener('click', async function () {
            if (!deferredPrompt) return;
            installBtn.disabled = true;
            deferredPrompt.prompt();
            const choice = await deferredPrompt.userChoice;
            deferredPrompt = null;
            installBtn.disabled = false;
            installBtn.classList.add('hidden');
            installBtn.classList.remove('inline-flex');
            if (statusText) {
                statusText.textContent = choice.outcome === 'accepted'
                    ? 'Web App installation started.'
                    : 'Installation cancelled. You can install anytime from your browser menu.';
            }
        });

        window.addEventListener('appinstalled', function () {
            if (statusBadge) {
                statusBadge.textContent = 'Installed';
                statusBadge.className = 'inline-flex items-center rounded-full bg-emerald-50 px-2.5 py-0.5 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-600/20';
            }
            if (statusText) {
                statusText.textContent = 'GSM DIGITAL SOLUTIONS AI is installed as a Web App.';
            }
        });
    })();
</script>
