(() => {
    const dialog = document.querySelector('[data-qr-dialog]');
    const reader = document.querySelector('[data-qr-reader]');
    const message = document.querySelector('[data-qr-message]');
    if (!dialog || !reader || !message) return;

    let scanner = null;
    let targetInput = null;
    let starting = false;

    const stopScanner = async () => {
        if (!scanner) return;
        try {
            if (scanner.isScanning) await scanner.stop();
            scanner.clear();
        } catch (error) {
            // Keep closing the camera dialog even if a browser already stopped the stream.
        }
        scanner = null;
        reader.replaceChildren();
    };

    document.querySelectorAll('[data-scan-purok-qr]').forEach((button) => {
        button.addEventListener('click', async () => {
            if (starting) return;
            const form = button.closest('form');
            targetInput = form?.querySelector('[name="purok_qr_payload"]') ?? null;
            const routeSelect = form?.querySelector('[data-purok-route-select]') ?? null;
            if (!targetInput) return;
            if (!navigator.mediaDevices?.getUserMedia) {
                message.textContent = 'Camera access is unavailable. Open this page on HTTPS or localhost, then try again.';
                dialog.showModal();
                return;
            }

            starting = true;
            message.textContent = 'Starting camera…';
            dialog.showModal();
            try {
                scanner = new Html5Qrcode('purok-qr-reader', {
                    formatsToSupport: [Html5QrcodeSupportedFormats.QR_CODE],
                    verbose: false
                });
                await scanner.start(
                    { facingMode: 'environment' },
                    { fps: 10, qrbox: { width: 250, height: 250 }, aspectRatio: 1 },
                    async (decodedText) => {
                        if (!targetInput) return;
                        const payload = decodedText.trim();
                        targetInput.value = payload;
                        const qrIdMatch = /^PUROK:(\d{6})$/i.exec(payload);
                        const matchedRoute = routeSelect && Array.from(routeSelect.options).find((option) => {
                            if (qrIdMatch) return option.dataset.purokId === qrIdMatch[1];
                            return option.dataset.area?.trim().toLocaleLowerCase() === payload.toLocaleLowerCase();
                        });
                        if (matchedRoute) routeSelect.value = matchedRoute.value;
                        targetInput.dispatchEvent(new Event('input', { bubbles: true }));
                        message.textContent = matchedRoute
                            ? 'QR code scanned and matching route selected. Add the grade and photo evidence.'
                            : 'QR code scanned, but it does not match an in-progress route. Check the route and QR code.';
                        await stopScanner();
                    },
                    () => {
                        message.textContent = 'Point the camera at the purok QR code.';
                    }
                );
                message.textContent = 'Point the camera at the purok QR code.';
            } catch (error) {
                await stopScanner();
                message.textContent = 'Could not start the scanner. Check camera permission and use HTTPS or localhost.';
            } finally {
                starting = false;
            }
        });
    });

    document.querySelector('[data-close-qr]')?.addEventListener('click', () => dialog.close());
    dialog.addEventListener('close', () => { void stopScanner(); });
})();
