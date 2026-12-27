/**
 * Views/assets/js/qr-scanner.js
 * Local browser camera & image-file QR scanner for HB FITNESS Backoffice.
 * - Uses bundled jsQR (zero external network calls, zero frame uploads).
 * - Strict 64-hex token parsing (never navigates to arbitrary URLs).
 * - Explicit camera start/stop, rear-camera preference, camera selector,
 *   duplicate-scan suppression, and automatic stream cleanup on page exit.
 */
(function () {
    'use strict';

    var root = document.getElementById('hb-qr-scanner-root');
    if (!root) return;

    var startBtn     = document.getElementById('qr-start-camera-btn');
    var stopBtn      = document.getElementById('qr-stop-camera-btn');
    var cameraSelect = document.getElementById('qr-camera-select');
    var videoEl      = document.getElementById('qr-camera-video');
    var videoWrap    = document.getElementById('qr-camera-preview-wrap');
    var statusEl     = document.getElementById('qr-camera-status');
    var fileInput    = document.getElementById('qr-image-file');
    var tokenInput   = document.getElementById('qr-token-input');
    var verifyForm   = document.getElementById('qr-verify-form');
    var canvas       = document.createElement('canvas');
    var ctx          = canvas.getContext('2d', { willReadFrequently: true });

    var msg = {
        ready:       root.getAttribute('data-msg-ready')       || 'Camera idle. Click Start Scanner or enter a token manually.',
        starting:    root.getAttribute('data-msg-starting')    || 'Requesting camera permission...',
        scanning:    root.getAttribute('data-msg-scanning')    || 'Scanning locally... Point camera at participant QR pass.',
        stopped:     root.getAttribute('data-msg-stopped')     || 'Camera scanner stopped.',
        denied:      root.getAttribute('data-msg-denied')      || 'Camera permission was denied. Allow camera access or use manual entry.',
        insecure:    root.getAttribute('data-msg-insecure')    || 'Camera access requires HTTPS or localhost. Use manual entry or image upload.',
        unsupported: root.getAttribute('data-msg-unsupported') || 'Camera scanning is not supported in this browser. Use manual entry.',
        invalidQr:   root.getAttribute('data-msg-invalid')     || 'Scanned QR code is not a valid HB FITNESS check-in token.',
        noQrInImage: root.getAttribute('data-msg-no-qr')       || 'No QR code was detected in the selected image.',
        detected:    root.getAttribute('data-msg-detected')    || 'Valid QR token detected. Submitting check-in...',
        noCamera:    root.getAttribute('data-msg-no-camera')   || 'No camera device was found. Use manual entry or image upload.'
    };

    var activeStream   = null;
    var rafId          = null;
    var lastToken      = '';
    var lastTokenTime  = 0;
    var TOKEN_REGEX    = /^[a-f0-9]{64}$/i;

    function setStatus(text, isError) {
        if (!statusEl) return;
        statusEl.textContent = text;
        statusEl.className = 'small mt-2 ' + (isError ? 'text-danger' : 'text-silver');
    }

    function parseSafeToken(raw) {
        if (typeof raw !== 'string') return null;
        var trimmed = raw.trim();
        // Reject URLs or arbitrary payloads; accept strictly 64-char hex token
        if (!TOKEN_REGEX.test(trimmed)) return null;
        return trimmed.toLowerCase();
    }

    function handleDecodedPayload(rawData, autoSubmit) {
        var token = parseSafeToken(rawData);
        if (!token) {
            setStatus(msg.invalidQr, true);
            return false;
        }
        var now = Date.now();
        if (token === lastToken && (now - lastTokenTime) < 3000) {
            return false;
        }
        lastToken = token;
        lastTokenTime = now;

        if (tokenInput) {
            tokenInput.value = token;
        }
        setStatus(msg.detected, false);
        stopCamera(true);
        if (autoSubmit && verifyForm && !verifyForm.querySelector('button[type="submit"]').disabled) {
            verifyForm.submit();
        }
        return true;
    }

    function stopCamera(keepStatus) {
        if (rafId !== null) {
            cancelAnimationFrame(rafId);
            rafId = null;
        }
        if (activeStream) {
            activeStream.getTracks().forEach(function (track) {
                try { track.stop(); } catch (e) {}
            });
            activeStream = null;
        }
        if (videoEl) {
            videoEl.srcObject = null;
        }
        if (videoWrap) {
            videoWrap.classList.add('d-none');
        }
        if (startBtn) startBtn.disabled = false;
        if (stopBtn)  stopBtn.disabled  = true;
        if (!keepStatus) setStatus(msg.stopped, false);
    }

    function populateCameras() {
        if (!cameraSelect || !navigator.mediaDevices || !navigator.mediaDevices.enumerateDevices) return;
        navigator.mediaDevices.enumerateDevices().then(function (devices) {
            var cams = devices.filter(function (d) { return d.kind === 'videoinput'; });
            var currentVal = cameraSelect.value;
            cameraSelect.innerHTML = '';
            if (cams.length === 0) {
                cameraSelect.classList.add('d-none');
                return;
            }
            cams.forEach(function (cam, idx) {
                var opt = document.createElement('option');
                opt.value = cam.deviceId;
                opt.textContent = cam.label || ('Camera ' + (idx + 1));
                cameraSelect.appendChild(opt);
            });
            if (currentVal) cameraSelect.value = currentVal;
            cameraSelect.classList.toggle('d-none', cams.length < 2);
        }).catch(function () {});
    }

    function scanFrame() {
        if (!activeStream || !videoEl || typeof window.jsQR !== 'function') return;
        if (videoEl.readyState === videoEl.HAVE_ENOUGH_DATA && videoEl.videoWidth > 0) {
            canvas.width = videoEl.videoWidth;
            canvas.height = videoEl.videoHeight;
            ctx.drawImage(videoEl, 0, 0, canvas.width, canvas.height);
            var imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
            var code = window.jsQR(imgData.data, imgData.width, imgData.height, { inversionAttempts: 'dontInvert' });
            if (code && code.data) {
                if (handleDecodedPayload(code.data, true)) {
                    return;
                }
            }
        }
        rafId = requestAnimationFrame(scanFrame);
    }

    function startCamera(deviceId) {
        if (!window.isSecureContext) {
            setStatus(msg.insecure, true);
            return;
        }
        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia || typeof window.jsQR !== 'function') {
            setStatus(msg.unsupported, true);
            return;
        }
        stopCamera(true);
        setStatus(msg.starting, false);
        if (startBtn) startBtn.disabled = true;

        var constraints = deviceId
            ? { video: { deviceId: { exact: deviceId } }, audio: false }
            : { video: { facingMode: { ideal: 'environment' } }, audio: false };

        navigator.mediaDevices.getUserMedia(constraints).then(function (stream) {
            activeStream = stream;
            if (videoEl) {
                videoEl.srcObject = stream;
                videoEl.setAttribute('playsinline', 'true');
                videoEl.play();
            }
            if (videoWrap) videoWrap.classList.remove('d-none');
            if (stopBtn) stopBtn.disabled = false;
            setStatus(msg.scanning, false);
            populateCameras();
            rafId = requestAnimationFrame(scanFrame);
        }).catch(function (err) {
            if (startBtn) startBtn.disabled = false;
            if (stopBtn)  stopBtn.disabled  = true;
            var name = err && err.name ? err.name : '';
            if (name === 'NotAllowedError' || name === 'PermissionDeniedError') {
                setStatus(msg.denied, true);
            } else if (name === 'NotFoundError' || name === 'DevicesNotFoundError') {
                setStatus(msg.noCamera, true);
            } else {
                setStatus(msg.unsupported, true);
            }
        });
    }

    if (startBtn) {
        startBtn.addEventListener('click', function () {
            startCamera(cameraSelect && !cameraSelect.classList.contains('d-none') ? cameraSelect.value : '');
        });
    }
    if (stopBtn) {
        stopBtn.addEventListener('click', function () {
            stopCamera(false);
        });
    }
    if (cameraSelect) {
        cameraSelect.addEventListener('change', function () {
            if (activeStream) startCamera(cameraSelect.value);
        });
    }

    // Optional local QR image-file decoding (never uploads file to external service)
    if (fileInput) {
        fileInput.addEventListener('change', function () {
            var file = fileInput.files && fileInput.files[0];
            if (!file || typeof window.jsQR !== 'function') return;
            var reader = new FileReader();
            reader.onload = function (ev) {
                var img = new Image();
                img.onload = function () {
                    canvas.width = img.naturalWidth || img.width;
                    canvas.height = img.naturalHeight || img.height;
                    ctx.fillStyle = '#ffffff';
                    ctx.fillRect(0, 0, canvas.width, canvas.height);
                    ctx.drawImage(img, 0, 0);
                    var imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                    var code = window.jsQR(imgData.data, imgData.width, imgData.height);
                    if (code && code.data) {
                        handleDecodedPayload(code.data, false);
                    } else {
                        setStatus(msg.noQrInImage, true);
                    }
                };
                img.src = ev.target.result;
            };
            reader.readAsDataURL(file);
        });
    }

    // Automatic camera stream cleanup when leaving or hiding the page
    window.addEventListener('pagehide', function () { stopCamera(true); });
    window.addEventListener('beforeunload', function () { stopCamera(true); });
    document.addEventListener('visibilitychange', function () {
        if (document.hidden && activeStream) stopCamera(true);
    });

    setStatus(msg.ready, false);
})();
