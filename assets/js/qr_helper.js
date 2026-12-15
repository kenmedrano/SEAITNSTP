/**
 * SEAIT NSTP — Universal Web & Mobile Phone Live Camera + Multi-Pass QR Scanner
 *
 * Works seamlessly on:
 *  1. Desktop Web Browsers (PC/Laptop webcams via http://localhost or https://)
 *  2. Mobile Phone Browsers & Installed PWA (Rear/Front cameras via https:// or localhost)
 *  3. Plain HTTP LAN on Mobile Phones (1-tap HTTPS live stream upgrade + native rear camera capture fallback)
 */

window.SeaitQrScanner = (function() {
    let activeStream = null;
    let activeVideoEl = null;
    let activeReaderId = null;
    let activeStatusId = null;
    let currentOnDecode = null;
    let availableCameras = [];
    let currentCameraIndex = -1;
    let currentDeviceId = null;
    let scanTimer = null;
    let isDecodingFrame = false;
    let isScanPaused = false;
    let scanTick = 0;

    let zxingHelperInstance = null;
    let nativeDetector = null;
    const workCanvas = document.createElement('canvas');
    const workCtx = workCanvas.getContext('2d', { willReadFrequently: true });

    function isSecureCameraContext() {
        return Boolean(
            navigator.mediaDevices &&
            typeof navigator.mediaDevices.getUserMedia === 'function'
        );
    }

    function getHttpsEquivalentUrl() {
        if (window.location.protocol === 'https:') return window.location.href;
        return 'https://' + window.location.hostname + window.location.pathname + window.location.search + window.location.hash;
    }

    function getDecoderEngine() {
        if (!nativeDetector && 'BarcodeDetector' in window) {
            try {
                nativeDetector = new BarcodeDetector({ formats: ['qr_code'] });
            } catch (e) {
                nativeDetector = null;
            }
        }
        if (!zxingHelperInstance && typeof Html5Qrcode !== 'undefined') {
            try {
                let holder = document.getElementById('seaitHiddenQrEngine');
                if (!holder) {
                    holder = document.createElement('div');
                    holder.id = 'seaitHiddenQrEngine';
                    holder.style.cssText = 'position:fixed;left:-9999px;top:-9999px;width:10px;height:10px;overflow:hidden;pointer-events:none;opacity:0;';
                    document.body.appendChild(holder);
                }
                zxingHelperInstance = new Html5Qrcode('seaitHiddenQrEngine');
            } catch (e) {
                zxingHelperInstance = null;
            }
        }
        return { nativeDetector, zxingHelperInstance };
    }

    async function decodeCanvasElement(canvas) {
        const { nativeDetector: nd, zxingHelperInstance: zx } = getDecoderEngine();

        // 1. Hardware-accelerated BarcodeDetector if available
        if (nd) {
            try {
                const codes = await nd.detect(canvas);
                if (codes && codes.length > 0 && codes[0].rawValue) {
                    return codes[0].rawValue.trim();
                }
            } catch (e) {}
        }

        // 2. Bundled ZXing / Html5Qrcode robust canvas decoder
        if (zx && zx.qrcode) {
            try {
                if (typeof zx.qrcode.decodeRobustlyAsync === 'function') {
                    const res = await zx.qrcode.decodeRobustlyAsync(canvas);
                    if (res && res.text) return res.text.trim();
                } else if (typeof zx.qrcode.decodeAsync === 'function') {
                    const res = await zx.qrcode.decodeAsync(canvas);
                    if (res && res.text) return res.text.trim();
                }
            } catch (e) {}
        }

        return null;
    }

    async function requestCameraStream(preferredDeviceId) {
        const attempts = [];

        if (preferredDeviceId) {
            attempts.push({
                video: {
                    deviceId: { exact: preferredDeviceId },
                    width: { ideal: 1280 },
                    height: { ideal: 720 }
                },
                audio: false
            });
        }

        // Prefer rear camera on phones; 'ideal' also succeeds on laptop/desktop webcams
        attempts.push({
            video: {
                facingMode: { ideal: 'environment' },
                width: { ideal: 1280 },
                height: { ideal: 720 }
            },
            audio: false
        });

        // Standard front/webcam preference
        attempts.push({
            video: {
                facingMode: 'user',
                width: { ideal: 1280 },
                height: { ideal: 720 }
            },
            audio: false
        });

        // Universal fallback for any desktop webcam or phone camera
        attempts.push({
            video: true,
            audio: false
        });

        let lastError = null;
        for (const constraints of attempts) {
            try {
                const stream = await navigator.mediaDevices.getUserMedia(constraints);
                if (stream) return stream;
            } catch (err) {
                lastError = err;
                // If user explicitly denied permission, don't keep re-trying identical prompts
                if (err && (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError')) {
                    break;
                }
            }
        }
        throw lastError || new Error('Camera access unavailable');
    }

    async function refreshCameraList(activeTrack) {
        if (!navigator.mediaDevices || typeof navigator.mediaDevices.enumerateDevices !== 'function') {
            return;
        }
        try {
            const devices = await navigator.mediaDevices.enumerateDevices();
            availableCameras = devices
                .filter(d => d.kind === 'videoinput')
                .map((d, idx) => ({
                    id: d.deviceId,
                    label: d.label || `Camera ${idx + 1}`
                }));

            if (activeTrack && typeof activeTrack.getSettings === 'function') {
                const settings = activeTrack.getSettings();
                if (settings && settings.deviceId) {
                    currentDeviceId = settings.deviceId;
                    const idx = availableCameras.findIndex(c => c.id === settings.deviceId);
                    if (idx !== -1) currentCameraIndex = idx;
                }
            }
            if (currentCameraIndex === -1 && availableCameras.length > 0) {
                currentCameraIndex = 0;
            }
        } catch (e) {}
    }

    function renderFallbackPromptInReader(readerEl, statusEl, reasonMessage) {
        const httpsUrl = getHttpsEquivalentUrl();
        const isHttpLan = window.location.protocol === 'http:' &&
            window.location.hostname !== 'localhost' &&
            window.location.hostname !== '127.0.0.1';

        readerEl.innerHTML = `
            <div style="width:100%;height:100%;display:flex;flex-direction:column;align-items:center;justify-content:center;padding:10px;text-align:center;background:radial-gradient(circle at center, rgba(239,68,68,.18), rgba(7,2,4,.95));color:#f8fafc;gap:6px;">
                <div style="width:36px;height:36px;border-radius:50%;background:rgba(239,68,68,.2);border:1.5px solid rgba(239,68,68,.55);display:flex;align-items:center;justify-content:center;font-size:16px;color:#fca5a5;">
                    <i class="fa-solid fa-camera"></i>
                </div>
                <div style="font-size:.70rem;font-weight:700;line-height:1.25;">${reasonMessage}</div>
                <div style="display:flex;flex-direction:column;gap:5px;width:100%;">
                    ${isHttpLan ? `
                        <a href="${httpsUrl}" class="btn btn-primary btn-xs" style="width:100%;justify-content:center;text-decoration:none;font-size:.68rem;">
                            <i class="fa-solid fa-lock"></i> Switch to HTTPS
                        </a>
                    ` : `
                        <button type="button" class="btn btn-primary btn-xs" style="width:100%;justify-content:center;font-size:.68rem;" onclick="window.SeaitQrScanner.retryCamera()">
                            <i class="fa-solid fa-rotate-right"></i> Retry Camera
                        </button>
                    `}
                    <label class="btn btn-secondary btn-xs" style="width:100%;justify-content:center;cursor:pointer;margin:0;font-size:.68rem;">
                        <i class="fa-solid fa-camera-retro"></i> Phone Camera
                        <input type="file" accept="image/*" capture="environment" style="display:none;" onchange="window.SeaitQrScanner.handleFallbackInput(this)">
                    </label>
                </div>
            </div>
        `;

        if (statusEl) {
            if (isHttpLan) {
                statusEl.innerHTML = `Mobile browsers require <strong>HTTPS</strong> for live video over Wi-Fi. Tap <strong>Enable Live Camera (HTTPS)</strong> above or use <strong>Snap with Phone Camera</strong>.`;
            } else {
                statusEl.textContent = reasonMessage;
            }
        }
    }

    async function startLiveCamera(readerElementId, statusElementId, onDecodeCallback, preferredDeviceId) {
        activeReaderId = readerElementId;
        activeStatusId = statusElementId;
        currentOnDecode = onDecodeCallback;

        const readerEl = document.getElementById(readerElementId);
        const statusEl = statusElementId ? document.getElementById(statusElementId) : null;
        if (!readerEl) return false;

        await stopLiveCamera();

        if (!isSecureCameraContext()) {
            renderFallbackPromptInReader(
                readerEl,
                statusEl,
                'Live Camera Stream Requires HTTPS on Mobile Wi-Fi'
            );
            return false;
        }

        try {
            if (statusEl) {
                statusEl.textContent = 'Requesting camera access (allow permission in browser)...';
            }

            let stream = await requestCameraStream(preferredDeviceId || null);
            let videoTrack = stream.getVideoTracks()[0] || null;
            await refreshCameraList(videoTrack);

            // If no specific camera was requested and we are on a multi-camera phone that opened the front camera first,
            // automatically switch to the rear/back camera if one is listed.
            if (!preferredDeviceId && availableCameras.length > 1 && videoTrack) {
                const currentLabel = (videoTrack.label || '').toLowerCase();
                const isFront = /front|user|facetime|selfie/i.test(currentLabel);
                const rearIdx = availableCameras.findIndex(c => /back|rear|environment|0/i.test(c.label) && !/front|user/i.test(c.label));
                if (isFront && rearIdx !== -1 && availableCameras[rearIdx].id !== currentDeviceId) {
                    try {
                        const rearStream = await requestCameraStream(availableCameras[rearIdx].id);
                        stream.getTracks().forEach(t => t.stop());
                        stream = rearStream;
                        videoTrack = stream.getVideoTracks()[0] || null;
                        currentCameraIndex = rearIdx;
                        currentDeviceId = availableCameras[rearIdx].id;
                    } catch (e) {}
                }
            }

            activeStream = stream;

            // Mount live <video> inside readerEl
            readerEl.innerHTML = '';
            const video = document.createElement('video');
            video.setAttribute('autoplay', '');
            video.setAttribute('playsinline', '');
            video.setAttribute('webkit-playsinline', '');
            video.setAttribute('muted', '');
            video.muted = true;
            video.style.cssText = 'width:100%;height:100%;object-fit:cover;display:block;background:#000;border-radius:20px;';
            video.srcObject = stream;
            readerEl.appendChild(video);
            activeVideoEl = video;

            await video.play();

            const camLabel = (videoTrack && videoTrack.label)
                ? videoTrack.label
                : (availableCameras[currentCameraIndex]?.label || 'Live Camera');

            if (statusEl) {
                if (availableCameras.length > 1) {
                    const optionsHtml = availableCameras.map((c, idx) => {
                        const sel = (c.id === currentDeviceId || idx === currentCameraIndex) ? 'selected' : '';
                        return `<option value="${escapeHtml(c.id)}" ${sel}>${escapeHtml(c.label || ('Camera ' + (idx + 1)))}</option>`;
                    }).join('');
                    statusEl.innerHTML = `
                        <div style="display:flex;align-items:center;justify-content:center;gap:8px;flex-wrap:wrap;">
                            <span style="color:#10B981;font-weight:700;"><i class="fa-solid fa-video"></i> Active:</span>
                            <select onchange="window.SeaitQrScanner.selectCameraById(this.value)" style="background:rgba(15,4,8,.9);color:#f8fafc;border:1px solid rgba(239,68,68,.45);border-radius:8px;padding:4px 8px;font-size:.76rem;max-width:220px;">
                                ${optionsHtml}
                            </select>
                        </div>
                    `;
                } else {
                    statusEl.innerHTML = `<span style="color:#10B981;font-weight:700;"><i class="fa-solid fa-circle-check"></i> ${escapeHtml(camLabel)}</span> — Align QR code inside the frame`;
                }
            }

            startFrameDecodeLoop(video, readerEl);
            return true;
        } catch (err) {
            const msg = (err && (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError'))
                ? 'Camera permission was blocked. Please allow camera access in your browser address bar.'
                : 'Could not start camera (' + (err && err.message ? err.message : 'No camera found') + ').';
            renderFallbackPromptInReader(readerEl, statusEl, msg);
            return false;
        }
    }

    function startFrameDecodeLoop(video, readerEl) {
        if (scanTimer) clearInterval(scanTimer);
        isDecodingFrame = false;
        isScanPaused = false;
        scanTick = 0;
        getDecoderEngine();

        scanTimer = setInterval(async () => {
            if (isScanPaused || isDecodingFrame || !video || video.readyState < 2 || !video.videoWidth || !video.videoHeight) {
                return;
            }
            isDecodingFrame = true;
            scanTick++;

            try {
                let decodedText = null;

                // Fast Pass 1: Direct BarcodeDetector on <video> if supported
                if (nativeDetector) {
                    try {
                        const codes = await nativeDetector.detect(video);
                        if (codes && codes.length > 0 && codes[0].rawValue) {
                            decodedText = codes[0].rawValue.trim();
                        }
                    } catch (e) {}
                }

                // Pass 2: Draw video frame onto workCanvas and run ZXing / BarcodeDetector
                if (!decodedText) {
                    const vw = video.videoWidth;
                    const vh = video.videoHeight;
                    const mode = scanTick % 3;

                    if (mode === 0) {
                        // Center square crop (matches the square scanner box) with white quiet-zone border
                        const minDim = Math.min(vw, vh);
                        const cropSize = Math.floor(minDim * 0.80);
                        const sx = Math.floor((vw - cropSize) / 2);
                        const sy = Math.floor((vh - cropSize) / 2);
                        const target = 440;
                        workCanvas.width = target + 32;
                        workCanvas.height = target + 32;
                        workCtx.fillStyle = '#ffffff';
                        workCtx.fillRect(0, 0, workCanvas.width, workCanvas.height);
                        workCtx.drawImage(video, sx, sy, cropSize, cropSize, 16, 16, target, target);
                    } else if (mode === 1) {
                        // Full video frame scaled to max 560px
                        const scale = Math.min(1, 560 / Math.max(vw, vh));
                        const dw = Math.max(160, Math.round(vw * scale));
                        const dh = Math.max(160, Math.round(vh * scale));
                        workCanvas.width = dw + 24;
                        workCanvas.height = dh + 24;
                        workCtx.fillStyle = '#ffffff';
                        workCtx.fillRect(0, 0, workCanvas.width, workCanvas.height);
                        workCtx.drawImage(video, 0, 0, vw, vh, 12, 12, dw, dh);
                    } else {
                        // High-contrast binarized center crop (boosts webcam & colored SEAIT QR frame detection)
                        const minDim = Math.min(vw, vh);
                        const cropSize = Math.floor(minDim * 0.78);
                        const sx = Math.floor((vw - cropSize) / 2);
                        const sy = Math.floor((vh - cropSize) / 2);
                        const target = 400;
                        workCanvas.width = target + 32;
                        workCanvas.height = target + 32;
                        workCtx.fillStyle = '#ffffff';
                        workCtx.fillRect(0, 0, workCanvas.width, workCanvas.height);
                        workCtx.drawImage(video, sx, sy, cropSize, cropSize, 16, 16, target, target);

                        const imgData = workCtx.getImageData(0, 0, workCanvas.width, workCanvas.height);
                        const d = imgData.data;
                        for (let i = 0; i < d.length; i += 4) {
                            const lum = 0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2];
                            const v = lum < 132 ? 0 : 255;
                            d[i] = d[i + 1] = d[i + 2] = v;
                        }
                        workCtx.putImageData(imgData, 0, 0);
                    }

                    decodedText = await decodeCanvasElement(workCanvas);
                }

                if (decodedText) {
                    if (navigator.vibrate) {
                        try { navigator.vibrate(120); } catch (e) {}
                    }
                    const frameWrap = readerEl.closest('.qr-scan-frame-wrap');
                    if (frameWrap) {
                        frameWrap.style.borderColor = '#10B981';
                        setTimeout(() => { frameWrap.style.borderColor = ''; }, 600);
                    }
                    if (typeof currentOnDecode === 'function') {
                        currentOnDecode(decodedText);
                    }
                }
            } catch (e) {
                // Ignore frame decode miss
            } finally {
                isDecodingFrame = false;
            }
        }, 160);
    }

    async function switchCamera(statusElementId) {
        const statusId = statusElementId || activeStatusId;
        if (!activeReaderId || !currentOnDecode) return;

        await refreshCameraList(activeStream ? activeStream.getVideoTracks()[0] : null);
        if (!availableCameras || availableCameras.length < 2) {
            if (typeof showToast === 'function') {
                showToast('Only one camera detected on this device.', 'info');
            }
            return;
        }

        currentCameraIndex = (currentCameraIndex + 1) % availableCameras.length;
        const nextCam = availableCameras[currentCameraIndex];
        currentDeviceId = nextCam.id;

        await startLiveCamera(activeReaderId, statusId, currentOnDecode, nextCam.id);
    }

    async function selectCameraById(deviceId) {
        if (!activeReaderId || !currentOnDecode || !deviceId) return;
        const idx = availableCameras.findIndex(c => c.id === deviceId);
        if (idx !== -1) currentCameraIndex = idx;
        currentDeviceId = deviceId;
        await startLiveCamera(activeReaderId, activeStatusId, currentOnDecode, deviceId);
    }

    async function retryCamera() {
        if (!activeReaderId || !currentOnDecode) return;
        await startLiveCamera(activeReaderId, activeStatusId, currentOnDecode, currentDeviceId);
    }

    async function handleFallbackInput(inputEl) {
        if (!inputEl || !inputEl.files || !inputEl.files[0]) return;
        const file = inputEl.files[0];
        if (typeof showToast === 'function') showToast('Scanning QR code from image...', 'info');
        try {
            const decoded = await decodeQrFromImageFile(file);
            if (decoded && typeof currentOnDecode === 'function') {
                currentOnDecode(decoded);
            }
        } catch (err) {
            if (typeof showToast === 'function') {
                showToast('Could not detect QR code in image. Try holding closer.', 'error');
            }
        } finally {
            inputEl.value = '';
        }
    }

    function pauseScanning() {
        isScanPaused = true;
    }

    function resumeScanning() {
        isScanPaused = false;
        isDecodingFrame = false;
    }

    async function stopLiveCamera() {
        if (scanTimer) {
            clearInterval(scanTimer);
            scanTimer = null;
        }
        isDecodingFrame = false;
        isScanPaused = false;
        if (activeVideoEl) {
            try {
                activeVideoEl.pause();
                activeVideoEl.srcObject = null;
            } catch (e) {}
            activeVideoEl = null;
        }
        if (activeStream) {
            try {
                activeStream.getTracks().forEach(track => track.stop());
            } catch (e) {}
            activeStream = null;
        }
    }

    /**
     * Multi-Pass QR Image Decoder for Phone Camera Snapshots & Gallery Photos
     */
    async function decodeQrFromImageFile(file) {
        if (!file) throw new Error('No image selected');
        getDecoderEngine();

        const img = await loadImageFromFile(file);
        const variants = [
            { scaleMax: 1000, threshold: null, cropRatio: 1.0 },
            { scaleMax: 750,  threshold: 135,  cropRatio: 1.0 },
            { scaleMax: 800,  threshold: null, cropRatio: 0.70 },
            { scaleMax: 650,  threshold: 135,  cropRatio: 0.70 },
            { scaleMax: 650,  threshold: 160,  cropRatio: 0.65 },
            { scaleMax: 500,  threshold: 110,  cropRatio: 0.80 }
        ];

        for (const v of variants) {
            renderImageVariantToCanvas(img, workCanvas, workCtx, v.scaleMax, v.threshold, v.cropRatio);
            const result = await decodeCanvasElement(workCanvas);
            if (result) return result;
        }

        // Final fallback via Html5Qrcode.scanFile if available
        if (zxingHelperInstance && typeof zxingHelperInstance.scanFile === 'function') {
            try {
                const direct = await zxingHelperInstance.scanFile(file, false);
                if (direct) return direct.trim();
            } catch (e) {}
        }

        throw new Error('Could not detect QR code in photo');
    }

    function renderImageVariantToCanvas(img, canvas, ctx, maxDim, threshold, cropRatio) {
        let sx = 0, sy = 0, sw = img.width, sh = img.height;
        if (cropRatio && cropRatio < 1.0) {
            sw = Math.floor(img.width * cropRatio);
            sh = Math.floor(img.height * cropRatio);
            sx = Math.floor((img.width - sw) / 2);
            sy = Math.floor((img.height - sh) / 2);
        }

        const ratio = Math.min(1, maxDim / Math.max(sw, sh));
        const dw = Math.max(140, Math.round(sw * ratio));
        const dh = Math.max(140, Math.round(sh * ratio));

        canvas.width = dw + 40;
        canvas.height = dh + 40;
        ctx.fillStyle = '#ffffff';
        ctx.fillRect(0, 0, canvas.width, canvas.height);
        ctx.drawImage(img, sx, sy, sw, sh, 20, 20, dw, dh);

        if (typeof threshold === 'number') {
            const imgData = ctx.getImageData(0, 0, canvas.width, canvas.height);
            const d = imgData.data;
            for (let i = 0; i < d.length; i += 4) {
                const lum = 0.299 * d[i] + 0.587 * d[i + 1] + 0.114 * d[i + 2];
                const bw = lum < threshold ? 0 : 255;
                d[i] = d[i + 1] = d[i + 2] = bw;
            }
            ctx.putImageData(imgData, 0, 0);
        }
    }

    function loadImageFromFile(file) {
        return new Promise((resolve, reject) => {
            const url = URL.createObjectURL(file);
            const img = new Image();
            img.onload = () => {
                URL.revokeObjectURL(url);
                resolve(img);
            };
            img.onerror = (err) => {
                URL.revokeObjectURL(url);
                reject(err);
            };
            img.src = url;
        });
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    return {
        isSecureCameraContext,
        getHttpsEquivalentUrl,
        startLiveCamera,
        switchCamera,
        selectCameraById,
        retryCamera,
        handleFallbackInput,
        pauseScanning,
        resumeScanning,
        stopLiveCamera,
        decodeQrFromImageFile
    };
})();
