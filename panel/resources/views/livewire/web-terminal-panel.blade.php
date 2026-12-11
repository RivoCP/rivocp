<div
    wire:ignore
    x-data="{
        term: null,
        fitAddon: null,
        ws: null,
        status: 'disconnected',
        statusText: 'Bereit zum Verbinden',
        fullscreen: false,
        async ensureAssets() {
            if (!document.getElementById('rivocp-xterm-css')) {
                const link = document.createElement('link');
                link.id = 'rivocp-xterm-css';
                link.rel = 'stylesheet';
                link.href = '/vendor/xterm/xterm.css';
                document.head.appendChild(link);
            }
            const loadScript = (id, src) => new Promise((resolve, reject) => {
                if (document.getElementById(id)) return resolve();
                const s = document.createElement('script');
                s.id = id;
                s.src = src;
                s.onload = resolve;
                s.onerror = reject;
                document.head.appendChild(s);
            });
            await loadScript('rivocp-xterm-js', '/vendor/xterm/xterm.js');
            await loadScript('rivocp-xterm-fit-js', '/vendor/xterm/addon-fit.js');
        },
        async connect() {
            this.disconnect();
            this.status = 'connecting';
            this.statusText = 'Verbinde mit PTY...';
            try {
                await this.ensureAssets();
                if (!this.term) {
                    const TermCtor = window.Terminal;
                    const FitCtor = window.FitAddon?.FitAddon || window.FitAddon;
                    this.term = new TermCtor({
                        cursorBlink: true,
                        fontSize: 13,
                        fontFamily: '\'JetBrains Mono\', ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace',
                        theme: {
                            background: '#090d16',
                            foreground: '#e2e8f0',
                            cursor: '#10b981',
                            selectionBackground: 'rgba(16, 185, 129, 0.28)',
                        },
                    });
                    if (FitCtor) {
                        this.fitAddon = new FitCtor();
                        this.term.loadAddon(this.fitAddon);
                    }
                    this.term.open(this.$refs.termContainer);
                    this.term.onData((data) => {
                        if (this.ws && this.ws.readyState === WebSocket.OPEN) {
                            this.ws.send(data);
                        }
                    });
                    this.term.onResize(({ cols, rows }) => {
                        if (this.ws && this.ws.readyState === WebSocket.OPEN) {
                            this.ws.send(JSON.stringify({ type: 'resize', cols, rows }));
                        }
                    });
                    window.addEventListener('resize', () => this.fit());
                }
                this.term.reset();
                const res = await $wire.requestSessionToken();
                if (!res || !res.ok) {
                    this.status = 'error';
                    this.statusText = res?.error || 'Token-Fehler';
                    this.term.writeln('\x1b[31mFehler: ' + this.statusText + '\x1b[0m');
                    return;
                }
                this.ws = new WebSocket(res.ws_url);
                this.ws.onopen = () => {
                    this.status = 'connected';
                    this.statusText = 'Verbunden ({{ $targetUser }} · {{ $cwd }})';
                    setTimeout(() => { this.fit(); this.term.focus(); }, 60);
                };
                this.ws.onmessage = (ev) => {
                    if (typeof ev.data === 'string') {
                        this.term.write(ev.data);
                    }
                };
                this.ws.onerror = () => {
                    this.status = 'error';
                    this.statusText = 'WebSocket-Verbindungsfehler';
                };
                this.ws.onclose = () => {
                    if (this.status !== 'error') {
                        this.status = 'disconnected';
                        this.statusText = 'Verbindung getrennt';
                    }
                };
            } catch (e) {
                this.status = 'error';
                this.statusText = 'Initialisierung fehlgeschlagen';
            }
        },
        disconnect() {
            if (this.ws) {
                try { this.ws.close(); } catch (_) {}
                this.ws = null;
            }
            this.status = 'disconnected';
            this.statusText = 'Getrennt';
        },
        fit() {
            if (this.fitAddon && this.term) {
                try { this.fitAddon.fit(); } catch (_) {}
            }
        },
        sendQuick(cmd) {
            if (this.ws && this.ws.readyState === WebSocket.OPEN) {
                this.ws.send(cmd + '\n');
                this.term?.focus();
            } else {
                this.connect().then(() => {
                    setTimeout(() => {
                        if (this.ws && this.ws.readyState === WebSocket.OPEN) {
                            this.ws.send(cmd + '\n');
                        }
                    }, 500);
                });
            }
        }
    }"
    :style="fullscreen ? 'position:fixed;inset:0;z-index:9999;background:#090d16;padding:16px;display:flex;flex-direction:column;' : ''"
    class="space-y-3"
>
    {{-- Toolbar --}}
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:8px;">
        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
            <x-filament::badge :color="$scope === 'website' ? 'info' : 'warning'">
                {{ $scope === 'website' ? 'Sandbox (' . $targetUser . '): ' . $cwd : 'Admin-Shell (root)' }}
            </x-filament::badge>
            <span
                x-text="statusText"
                :style="status === 'connected' ? 'color:#10b981;font-size:12px;font-weight:600;' : (status === 'error' ? 'color:#ef4444;font-size:12px;font-weight:600;' : 'color:#64748b;font-size:12px;')"
            ></span>
        </div>

        <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
            <x-filament::button size="xs" color="success" icon="heroicon-m-play" x-on:click="connect()">
                <span x-text="status === 'connected' ? 'Neu verbinden' : 'Terminal verbinden'"></span>
            </x-filament::button>
            <x-filament::button size="xs" color="gray" outlined x-on:click="term?.clear()">
                Leeren
            </x-filament::button>
            <x-filament::button size="xs" color="gray" outlined x-on:click="fullscreen = !fullscreen; setTimeout(() => fit(), 80)">
                <span x-text="fullscreen ? 'Verkleinern' : 'Vollbild'"></span>
            </x-filament::button>
            <x-filament::button size="xs" color="danger" outlined x-show="status === 'connected'" x-on:click="disconnect()">
                Trennen
            </x-filament::button>
        </div>
    </div>

    {{-- Quick Command Chips --}}
    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px;">
        @foreach($quickCommands as $qc)
            <x-filament::button size="xs" color="gray" outlined x-on:click="sendQuick('{{ addslashes($qc) }}')">
                {{ $qc }}
            </x-filament::button>
        @endforeach
    </div>

    {{-- Real xterm.js Canvas --}}
    <div
        x-ref="termContainer"
        id="{{ $terminalId }}"
        :style="fullscreen ? 'flex:1;min-height:0;background:#090d16;border-radius:10px;padding:10px;border:1px solid #1e293b;overflow:hidden;' : 'width:100%;height:460px;background:#090d16;border-radius:10px;padding:10px;border:1px solid #1e293b;overflow:hidden;'"
    ></div>
</div>
