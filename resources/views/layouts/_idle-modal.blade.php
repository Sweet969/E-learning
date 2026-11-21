<!-- Idle Session Warning Modal (R10) -->
<div class="modal fade" id="idleWarningModal" data-bs-backdrop="static" data-bs-keyboard="false" tabindex="-1" aria-labelledby="idleModalLabel" aria-hidden="true" role="dialog">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content shadow border-0 rounded-3">
            <div class="modal-header bg-warning-subtle text-warning-emphasis border-0 py-3">
                <h5 class="modal-title d-flex align-items-center gap-2 fw-bold" id="idleModalLabel">
                    <i class="bi bi-clock-history fs-4 text-warning"></i>
                    Peringatan Sesi Kedaluwarsa
                </h5>
            </div>
            <div class="modal-body py-4 text-center">
                <p class="text-secondary mb-3">
                    Sesi Anda akan segera berakhir karena tidak ada aktivitas. Untuk menjaga keamanan akun Anda, sistem akan mengeluarkan Anda secara otomatis dalam:
                </p>
                <div class="display-5 fw-bold text-danger my-3" id="idleCountdownText">
                    <span id="idleCountdownSeconds">60</span> detik
                </div>
                <p class="text-muted small mb-0">
                    Klik tombol <strong>Perpanjang Sesi</strong> di bawah untuk tetap melanjutkan pekerjaan Anda tanpa terputus.
                </p>
            </div>
            <div class="modal-footer border-0 justify-content-center gap-2 bg-light py-3">
                <form method="POST" action="{{ route('logout') }}" class="d-inline" id="idleLogoutForm">
                    @csrf
                    <button type="submit" class="btn btn-outline-secondary px-3">
                        <i class="bi bi-box-arrow-right me-1"></i> Keluar Sekarang
                    </button>
                </form>
                <button type="button" class="btn btn-primary px-4 fw-semibold" id="btnExtendSession">
                    <i class="bi bi-arrow-repeat me-1"></i> Perpanjang Sesi
                </button>
            </div>
        </div>
    </div>
</div>

<script>
(function() {
    'use strict';

    document.addEventListener('DOMContentLoaded', function() {
        const modalElement = document.getElementById('idleWarningModal');
        if (!modalElement || typeof bootstrap === 'undefined') {
            return;
        }

        const idleModal = new bootstrap.Modal(modalElement, {
            backdrop: 'static',
            keyboard: false
        });

        const countdownDisplay = document.getElementById('idleCountdownSeconds');
        const btnExtend = document.getElementById('btnExtendSession');
        const logoutForm = document.getElementById('idleLogoutForm');

        // Parameter otoritatif dari server
        const initialServerTime = {{ now()->timestamp }};
        const lifetimeMinutes = {{ (int) config('session.lifetime', 120) }};
        const lifetimeSeconds = lifetimeMinutes * 60;
        const warningThreshold = Math.min(60, Math.max(10, Math.floor(lifetimeSeconds / 2)));
        const refreshUrl = "{{ route('session.refresh') }}";
        const loginRedirectUrl = "{{ route('login') }}?expired=1";
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');

        // Estimasi offset jam klien terhadap server (ms)
        let clockOffsetMs = Date.now() - (initialServerTime * 1000);

        // Waktu kedaluwarsa absolut dari server (dalam ms)
        let serverExpiresAtMs = {{ ((int) session('last_activity', now()->timestamp) + ((int) config('session.lifetime', 120) * 60)) * 1000 }};

        // Cek apakah ada sinkronisasi dari tab lain yang lebih baru di localStorage
        try {
            const storedSync = localStorage.getItem('elearning_session_synced');
            if (storedSync) {
                const parsed = JSON.parse(storedSync);
                if (parsed && parsed.expires_at && (parsed.expires_at * 1000) > serverExpiresAtMs) {
                    serverExpiresAtMs = parsed.expires_at * 1000;
                    if (parsed.server_time) {
                        clockOffsetMs = Date.now() - (parsed.server_time * 1000);
                    }
                }
            }
        } catch (e) {}

        let warningTimer = null;
        let countdownTimer = null;
        let isModalVisible = false;

        function getEffectiveServerTimeMs() {
            return Date.now() - clockOffsetMs;
        }

        function getRemainingSeconds() {
            return Math.floor((serverExpiresAtMs - getEffectiveServerTimeMs()) / 1000);
        }

        function scheduleNextCheck() {
            clearTimeout(warningTimer);
            const remaining = getRemainingSeconds();

            if (remaining <= 0) {
                handleSessionExpired();
                return;
            }

            if (remaining <= warningThreshold) {
                showWarningModal(remaining);
                return;
            }

            // Sesi masih panjang, jadwalkan timer saat waktu memasuki batas peringatan
            const msUntilWarning = (remaining - warningThreshold) * 1000;
            warningTimer = setTimeout(function() {
                evaluateSessionState();
            }, Math.max(100, msUntilWarning));
        }

        function showWarningModal(initialSeconds) {
            if (isModalVisible) return;
            isModalVisible = true;

            let secondsLeft = initialSeconds ?? getRemainingSeconds();
            if (countdownDisplay) countdownDisplay.textContent = Math.max(0, secondsLeft);

            idleModal.show();

            clearInterval(countdownTimer);
            countdownTimer = setInterval(function() {
                const rem = getRemainingSeconds();
                if (countdownDisplay) countdownDisplay.textContent = Math.max(0, rem);

                if (rem <= 0) {
                    clearInterval(countdownTimer);
                    handleSessionExpired();
                }
            }, 1000);
        }

        function hideWarningModal() {
            if (!isModalVisible) return;
            isModalVisible = false;
            clearInterval(countdownTimer);
            idleModal.hide();
        }

        function handleSessionExpired() {
            hideWarningModal();
            if (logoutForm) {
                logoutForm.submit();
            } else {
                window.location.href = loginRedirectUrl;
            }
        }

        function evaluateSessionState() {
            const remaining = getRemainingSeconds();
            if (remaining <= 0) {
                handleSessionExpired();
            } else if (remaining <= warningThreshold) {
                showWarningModal(remaining);
            } else {
                if (isModalVisible) {
                    hideWarningModal();
                }
                scheduleNextCheck();
            }
        }

        function refreshSessionOnServer() {
            if (!refreshUrl) return;

            btnExtend.disabled = true;
            btnExtend.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Memperpanjang...';

            fetch(refreshUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken || '',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            })
            .then(function(response) {
                if (!response.ok) {
                    throw new Error('Sesi tidak valid.');
                }
                return response.json();
            })
            .then(function(data) {
                if (data.status === 'success' && data.expires_at) {
                    serverExpiresAtMs = data.expires_at * 1000;
                    if (data.server_time) {
                        clockOffsetMs = Date.now() - (data.server_time * 1000);
                    }
                    hideWarningModal();

                    // Sinkronisasikan status yang TELAH TERKONFIRMASI SERVER ke tab lain
                    try {
                        localStorage.setItem('elearning_session_synced', JSON.stringify({
                            expires_at: data.expires_at,
                            server_time: data.server_time,
                            ts: Date.now()
                        }));
                    } catch (e) {}

                    scheduleNextCheck();
                } else {
                    throw new Error('Respons server tidak sesuai.');
                }
            })
            .catch(function(err) {
                window.location.href = loginRedirectUrl;
            })
            .finally(function() {
                btnExtend.disabled = false;
                btnExtend.innerHTML = '<i class="bi bi-arrow-repeat me-1"></i> Perpanjang Sesi';
            });
        }

        if (btnExtend) {
            btnExtend.addEventListener('click', function(e) {
                e.preventDefault();
                refreshSessionOnServer();
            });
        }

        // Sinkronisasi multi-tab: hanya bereaksi jika ada perpanjangan yang telah dikonfirmasi server
        window.addEventListener('storage', function(e) {
            if (e.key === 'elearning_session_synced' && e.newValue) {
                try {
                    const parsed = JSON.parse(e.newValue);
                    if (parsed && parsed.expires_at) {
                        const newExpiresAtMs = parsed.expires_at * 1000;
                        if (newExpiresAtMs > serverExpiresAtMs) {
                            serverExpiresAtMs = newExpiresAtMs;
                            if (parsed.server_time) {
                                clockOffsetMs = Date.now() - (parsed.server_time * 1000);
                            }
                            if (isModalVisible) {
                                hideWarningModal();
                            }
                            scheduleNextCheck();
                        }
                    }
                } catch (err) {}
            }
        });

        // Event bangun dari sleep / tab kembali aktif / window focus
        function handleWakeOrVisibility() {
            if (document.visibilityState === 'visible' || document.hasFocus()) {
                evaluateSessionState();
            }
        }

        document.addEventListener('visibilitychange', handleWakeOrVisibility);
        window.addEventListener('pageshow', handleWakeOrVisibility);
        window.addEventListener('focus', handleWakeOrVisibility);

        // Sinkronisasi Response Metadata dari Request Aktif (R10)
        function syncSessionFromHeaders(getHeaderFn, status) {
            // Tolak jika status tidak valid, server error (>= 500), unauthenticated (401), atau token mismatch (419)
            if (status < 200 || status >= 500 || status === 401 || status === 419) {
                return;
            }
            const sessionStatus = getHeaderFn('X-Session-Status') || getHeaderFn('x-session-status');
            // Hanya respons dengan status 'active' yang memperpanjang timer; passive diabaikan
            if (sessionStatus !== 'active') {
                return;
            }
            const expHeader = getHeaderFn('X-Session-Expires-At') || getHeaderFn('x-session-expires-at');
            const srvHeader = getHeaderFn('X-Session-Server-Time') || getHeaderFn('x-session-server-time');
            if (!expHeader) {
                return;
            }
            const expSec = parseInt(expHeader, 10);
            if (isNaN(expSec)) {
                return;
            }
            const newExpiresAtMs = expSec * 1000;
            // Out of order protection: respons lama tidak boleh menimpa expiry baru
            if (newExpiresAtMs > serverExpiresAtMs) {
                serverExpiresAtMs = newExpiresAtMs;
                if (srvHeader) {
                    const srvSec = parseInt(srvHeader, 10);
                    if (!isNaN(srvSec)) {
                        clockOffsetMs = Date.now() - (srvSec * 1000);
                    }
                }
                if (isModalVisible) {
                    hideWarningModal();
                }
                try {
                    localStorage.setItem('elearning_session_synced', JSON.stringify({
                        expires_at: expSec,
                        server_time: srvHeader ? parseInt(srvHeader, 10) : Math.floor((Date.now() - clockOffsetMs) / 1000),
                        ts: Date.now()
                    }));
                } catch (e) {}
                scheduleNextCheck();
            }
        }

        // Interceptor global window.fetch
        const originalFetch = window.fetch;
        if (typeof originalFetch === 'function') {
            window.fetch = function(...args) {
                return originalFetch.apply(this, args).then(function(response) {
                    try {
                        if (response && response.headers) {
                            syncSessionFromHeaders(function(name) {
                                return response.headers.get(name);
                            }, response.status);
                        }
                    } catch (e) {}
                    return response;
                });
            };
        }

        // Interceptor global XMLHttpRequest
        const originalXhrSend = XMLHttpRequest.prototype.send;
        if (typeof originalXhrSend === 'function') {
            XMLHttpRequest.prototype.send = function(...args) {
                this.addEventListener('load', function() {
                    try {
                        const self = this;
                        syncSessionFromHeaders(function(name) {
                            return self.getResponseHeader(name);
                        }, self.status);
                    } catch (e) {}
                });
                return originalXhrSend.apply(this, args);
            };
        }

        // Mulai evaluasi awal
        scheduleNextCheck();
    });
})();
</script>
