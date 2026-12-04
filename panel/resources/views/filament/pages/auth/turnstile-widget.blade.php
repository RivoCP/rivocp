@if($enabled)
    <div
        wire:ignore
        x-data="{
            widgetId: null,
            renderWidget() {
                if (typeof window.turnstile === 'undefined' || !this.$refs.container) return;
                if (this.widgetId !== null) {
                    window.turnstile.reset(this.widgetId);
                    return;
                }
                this.widgetId = window.turnstile.render(this.$refs.container, {
                    sitekey: @js($siteKey),
                    theme: @js($theme),
                    action: 'login',
                    callback: (token) => { $wire.set('turnstileToken', token); },
                    'expired-callback': () => { $wire.set('turnstileToken', ''); },
                    'error-callback': () => { $wire.set('turnstileToken', ''); },
                });
            },
            init() {
                if (!document.getElementById('cf-turnstile-api-script')) {
                    const s = document.createElement('script');
                    s.id = 'cf-turnstile-api-script';
                    s.src = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit';
                    s.async = true;
                    s.defer = true;
                    s.onload = () => this.renderWidget();
                    document.head.appendChild(s);
                } else {
                    const wait = setInterval(() => {
                        if (typeof window.turnstile !== 'undefined') {
                            clearInterval(wait);
                            this.renderWidget();
                        }
                    }, 100);
                }
                window.addEventListener('reset-turnstile', () => {
                    $wire.set('turnstileToken', '');
                    if (typeof window.turnstile !== 'undefined' && this.widgetId !== null) {
                        window.turnstile.reset(this.widgetId);
                    }
                });
            }
        }"
        class="my-2 flex justify-center"
    >
        <div x-ref="container"></div>
    </div>
@endif
