import './bootstrap';
import QRCode from 'qrcode';
import './public-feedback.js';


[
    ['checkInQrCanvas', 'checkInQrError', 'check-in'],
    ['checkOutQrCanvas', 'checkOutQrError', 'check-out'],
].forEach(([canvasId, errorId, label]) => {
    const canvas = document.getElementById(canvasId);

    if (!canvas) {
        return;
    }

    QRCode.toCanvas(canvas, canvas.dataset.scanUrl, {
        width: 240,
        margin: 2,
        errorCorrectionLevel: 'M',
    }).catch((error) => {
        console.error(`Unable to render the ${label} QR code.`, error);
        const errorMessage = document.getElementById(errorId);
        if (errorMessage) {
            errorMessage.hidden = false;
        }
    });
});

const qrCheckInForm = document.getElementById('qrCheckInForm');

if (qrCheckInForm) {
    const checkInButton = document.getElementById('qrCheckInButton');
    const result = document.getElementById('qrCheckInResult');

    qrCheckInForm.addEventListener('submit', (event) => {
        event.preventDefault();
        result.textContent = '';

        if (!navigator.geolocation) {
            result.textContent = 'Location unavailable. This browser does not provide location services.';
            result.className = 'mt-3 mb-0 text-danger';
            return;
        }

        checkInButton.disabled = true;
        checkInButton.textContent = 'Processing...';

        navigator.geolocation.getCurrentPosition(async (position) => {
            const formData = new FormData(qrCheckInForm);
            formData.set('latitude', String(position.coords.latitude));
            formData.set('longitude', String(position.coords.longitude));
            formData.set('accuracy', String(position.coords.accuracy));

            try {
                const response = await fetch(qrCheckInForm.action, {
                    method: 'POST',
                    body: formData,
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                });
                const data = await response.json();
                result.textContent = data.message || 'Location verification could not be completed.';
                result.className = `mt-3 mb-0 ${data.status === 'success' ? 'text-success' : 'text-danger'}`;
                if (data.status === 'success') {
                    checkInButton.textContent = 'Checked In';
                    return;
                }
            } catch (error) {
                console.error('QR check-in request failed.', error);
                result.textContent = 'Check-in could not be completed. Check your connection and try again.';
                result.className = 'mt-3 mb-0 text-danger';
            } finally {
                if (checkInButton.textContent !== 'Checked In') {
                    checkInButton.disabled = false;
                    checkInButton.textContent = 'Check In';
                }
            }
        }, (error) => {
            if (error.code === error.PERMISSION_DENIED) {
                result.textContent = 'Location permission denied. Allow location access in your browser to continue.';
            } else {
                result.textContent = 'Location unavailable. Make sure your device location is enabled and try again.';
            }
            result.className = 'mt-3 mb-0 text-danger';
            checkInButton.disabled = false;
            checkInButton.textContent = 'Check In';
        }, {
            enableHighAccuracy: true,
            maximumAge: 0,
            timeout: 15000,
        });
    });
}

const checkInQrRefresh = document.getElementById('checkInQrRefresh');

if (checkInQrRefresh) {
    const canvas = document.getElementById('checkInQrCanvas');
    const countdown = document.getElementById('checkInQrCountdown');
    const error = document.getElementById('checkInQrError');
    let refreshInProgress = false;
    let expiresAt = Date.parse(checkInQrRefresh.dataset.expiresAt);
    let serverTimeOffset = 0;
    let refreshAllowed = false;

    const updateCountdown = () => {
        const remainingSeconds = Math.max(0, Math.ceil(
            (expiresAt - (Date.now() + serverTimeOffset)) / 1000
        ));
        const minutes = Math.floor(remainingSeconds / 60);
        const seconds = remainingSeconds % 60;
        countdown.textContent = `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;

        if (remainingSeconds === 0 && refreshAllowed) {
            refreshExpiredCheckInQr();
        }
    };

    const refreshExpiredCheckInQr = async () => {
        if (document.visibilityState !== 'visible' || refreshInProgress) {
            return;
        }

        refreshInProgress = true;
        try {
            const statusResponse = await fetch(checkInQrRefresh.dataset.sessionStatusUrl, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });
            if (!statusResponse.ok) {
                throw new Error(`Check-in QR status request failed with status ${statusResponse.status}.`);
            }

            const status = await statusResponse.json();
            if (!status.is_active || !status.session) {
                window.clearInterval(statusTimer);
                window.clearInterval(countdownTimer);
                return;
            }

            serverTimeOffset = Date.parse(status.server_time) - Date.now();
            expiresAt = Date.parse(status.session.expires_at);
            refreshAllowed = status.refresh_allowed;
            updateCountdown();

            if (status.check_in_phase === 'closed') {
                window.clearInterval(statusTimer);
                window.clearInterval(countdownTimer);
                return;
            }

            const tokenExpired = Date.parse(status.session.expires_at) <= Date.parse(status.server_time);
            if (!refreshAllowed || !tokenExpired) {
                return;
            }

            const response = await fetch(checkInQrRefresh.dataset.refreshUrl, {
                method: 'POST',
                body: new URLSearchParams({ _token: checkInQrRefresh.dataset.csrfToken }),
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
                },
                credentials: 'same-origin',
            });
            const data = await response.json();
            if (!response.ok || !data.is_active || !data.session) {
                if (response.status === 409) {
                    window.clearInterval(statusTimer);
                    window.clearInterval(countdownTimer);
                    return;
                }
                throw new Error(data.message || `Check-in QR refresh failed with status ${response.status}.`);
            }

            await QRCode.toCanvas(canvas, data.session.scan_url, {
                width: 240,
                margin: 2,
                errorCorrectionLevel: 'M',
            });
            canvas.dataset.scanUrl = data.session.scan_url;
            expiresAt = Date.parse(data.session.expires_at);
            checkInQrRefresh.dataset.expiresAt = data.session.expires_at;
            updateCountdown();
            error.hidden = true;
        } catch (refreshError) {
            console.error('Unable to refresh the expired check-in QR.', refreshError);
            if (error) {
                error.textContent = 'The QR could not refresh automatically. Use Refresh QR or reload this page.';
                error.hidden = false;
            }
        } finally {
            refreshInProgress = false;
        }
    };

    const countdownTimer = window.setInterval(updateCountdown, 1000);
    const statusTimer = window.setInterval(refreshExpiredCheckInQr, 5000);
    updateCountdown();
    refreshExpiredCheckInQr();
}

const qrCheckOutForm = document.getElementById('qrCheckOutForm');

if (qrCheckOutForm) {
    const checkOutButton = document.getElementById('qrCheckOutButton');
    const result = document.getElementById('qrCheckOutResult');

    qrCheckOutForm.addEventListener('submit', async (event) => {
        event.preventDefault();
        result.textContent = '';
        checkOutButton.disabled = true;
        checkOutButton.textContent = 'Processing...';

        try {
            const response = await fetch(qrCheckOutForm.action, {
                method: 'POST',
                body: new FormData(qrCheckOutForm),
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });
            const data = await response.json();

            if (!response.ok || data.status !== 'success') {
                result.textContent = data.message || 'Check-out could not be completed.';
                result.className = 'mt-3 mb-0 text-danger';
                const terminalStatuses = [
                    'already_checked_out',
                    'not_checked_in',
                    'checkout_missing',
                    'invalid_qr',
                    'registration_unavailable',
                    'attendance_unavailable',
                ];
                if (terminalStatuses.includes(data.status)) {
                    checkOutButton.textContent = 'Check-Out Unavailable';
                } else {
                    checkOutButton.disabled = false;
                    checkOutButton.textContent = 'Check Out';
                }
                return;
            }

            result.textContent = data.message;
            result.className = 'mt-3 mb-0 text-success';
            checkOutButton.textContent = 'Checked Out';
            const checkOutTime = document.getElementById('qrCheckOutTime');
            if (checkOutTime && data.check_out_at) {
                checkOutTime.textContent = new Date(data.check_out_at).toLocaleString();
            }
        } catch (error) {
            console.error('QR check-out request failed.', error);
            result.textContent = 'Check-out could not be completed. Check your connection and try again.';
            result.className = 'mt-3 mb-0 text-danger';
            checkOutButton.disabled = false;
            checkOutButton.textContent = 'Check Out';
        }
    });
}

if (document.getElementById('registeredParticipants')) {
    let refreshInProgress = false;

    window.setInterval(async () => {
        if (document.visibilityState !== 'visible' || refreshInProgress) {
            return;
        }

        refreshInProgress = true;

        try {
            const currentRoster = document.getElementById('registeredParticipants');
            if (!currentRoster) {
                return;
            }

            const response = await fetch(currentRoster.dataset.attendanceRosterUrl, {
                headers: {
                    'Accept': 'text/html',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error(`Attendance roster refresh failed with status ${response.status}.`);
            }

            const template = document.createElement('template');
            template.innerHTML = (await response.text()).trim();
            const updatedRoster = template.content.querySelector('#registeredParticipants');

            if (!updatedRoster) {
                throw new Error('Attendance roster refresh returned an invalid response.');
            }

            currentRoster.replaceWith(updatedRoster);
        } catch (error) {
            console.error('Unable to refresh the hearing attendance roster.', error);
            const status = document.getElementById('attendanceRosterRefreshStatus');
            if (status) {
                status.textContent = 'Live updates are unavailable. Refresh this page to try again.';
            }
        } finally {
            refreshInProgress = false;
        }
    }, 15000);
}


// Hearing Scheduling: live Check-Out QR countdown.
const checkOutQrRefresh = document.getElementById('checkOutQrRefresh');

if (checkOutQrRefresh) {
    const countdown = document.getElementById('checkOutQrCountdown');
    let expiresAt = Date.parse(checkOutQrRefresh.dataset.expiresAt);

    const updateCheckOutCountdown = () => {
        if (!countdown || !Number.isFinite(expiresAt)) {
            return;
        }

        const remainingSeconds = Math.max(0, Math.ceil((expiresAt - Date.now()) / 1000));
        const minutes = Math.floor(remainingSeconds / 60);
        const seconds = remainingSeconds % 60;
        countdown.textContent = `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;

        if (remainingSeconds === 0) {
            countdown.classList.add('text-danger');
        } else {
            countdown.classList.remove('text-danger');
        }
    };

    updateCheckOutCountdown();
    window.setInterval(updateCheckOutCountdown, 1000);
}

// Hearing Scheduling: full-screen QR display overlay.
const qrDisplayOverlay = document.getElementById('qrDisplayOverlay');
const qrDisplayCanvas = document.getElementById('qrDisplayCanvas');
const qrDisplayClose = document.getElementById('qrDisplayClose');
const qrDisplayLabel = document.getElementById('qrDisplayLabel');
const qrDisplayCountdown = document.getElementById('qrDisplayCountdown');
let qrDisplayTimer = null;
let qrDisplayExpiresAt = null;

const closeQrDisplay = async () => {
    if (qrDisplayOverlay) {
        qrDisplayOverlay.classList.remove('is-open');
        qrDisplayOverlay.setAttribute('aria-hidden', 'true');
    }

    if (qrDisplayTimer) {
        window.clearInterval(qrDisplayTimer);
        qrDisplayTimer = null;
    }

    if (document.fullscreenElement) {
        try {
            await document.exitFullscreen();
        } catch (error) {
            console.debug('Unable to exit fullscreen.', error);
        }
    }
};

const openQrDisplay = async (button) => {
    if (!qrDisplayOverlay || !qrDisplayCanvas) {
        return;
    }

    const scanUrl = button.dataset.scanUrl;
    qrDisplayExpiresAt = Date.parse(button.dataset.expiresAt || '');

    if (!scanUrl) {
        return;
    }

    try {
        await QRCode.toCanvas(qrDisplayCanvas, scanUrl, {
            width: 520,
            margin: 2,
            errorCorrectionLevel: 'M',
        });

        qrDisplayLabel.textContent = button.dataset.qrLabel || 'QR CODE';
        qrDisplayOverlay.classList.add('is-open');
        qrDisplayOverlay.setAttribute('aria-hidden', 'false');

        const updateDisplayCountdown = () => {
            if (!Number.isFinite(qrDisplayExpiresAt)) {
                qrDisplayCountdown.textContent = '--:--';
                return;
            }

            const remainingSeconds = Math.max(0, Math.ceil((qrDisplayExpiresAt - Date.now()) / 1000));
            const minutes = Math.floor(remainingSeconds / 60);
            const seconds = remainingSeconds % 60;
            qrDisplayCountdown.textContent = `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;

            if (remainingSeconds === 0 && qrDisplayTimer) {
                window.clearInterval(qrDisplayTimer);
                qrDisplayTimer = null;
            }
        };

        if (qrDisplayTimer) {
            window.clearInterval(qrDisplayTimer);
        }

        updateDisplayCountdown();
        qrDisplayTimer = window.setInterval(updateDisplayCountdown, 1000);

        if (qrDisplayOverlay.requestFullscreen) {
            try {
                await qrDisplayOverlay.requestFullscreen();
            } catch (error) {
                console.debug('Browser fullscreen was not granted; overlay display remains active.', error);
            }
        }
    } catch (error) {
        console.error('Unable to render the full-screen QR code.', error);
    }
};

document.querySelectorAll('[data-qr-display-button]').forEach((button) => {
    button.addEventListener('click', () => openQrDisplay(button));
});

if (qrDisplayClose) {
    qrDisplayClose.addEventListener('click', closeQrDisplay);
}

if (qrDisplayOverlay) {
    qrDisplayOverlay.addEventListener('click', (event) => {
        if (event.target === qrDisplayOverlay) {
            closeQrDisplay();
        }
    });
}

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && qrDisplayOverlay?.classList.contains('is-open')) {
        closeQrDisplay();
    }
});
