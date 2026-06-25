import './bootstrap';
import jsQR from 'jsqr';

const decodeQrFromBlob = async (blob) => {
    const bitmap = await createImageBitmap(blob);
    const canvas = document.createElement('canvas');
    canvas.width = bitmap.width;
    canvas.height = bitmap.height;
    const context = canvas.getContext('2d');

    if (!context) {
        return '';
    }

    context.drawImage(bitmap, 0, 0);
    const imageData = context.getImageData(0, 0, canvas.width, canvas.height);
    const result = jsQR(imageData.data, imageData.width, imageData.height);

    return result?.data ?? '';
};

const wireCameraCapture = () => {
    document.querySelectorAll('[data-camera-capture]').forEach((captureRoot) => {
        const form = captureRoot.closest('form');
        const startButton = captureRoot.querySelector('[data-camera-start]');
        const shotButton = captureRoot.querySelector('[data-camera-shot]');
        const retakeButton = captureRoot.querySelector('[data-camera-retake]');
        const status = captureRoot.querySelector('[data-camera-status]');
        const video = captureRoot.querySelector('[data-camera-video]');
        const canvas = captureRoot.querySelector('[data-camera-canvas]');
        const preview = captureRoot.querySelector('[data-camera-preview]');
        const empty = captureRoot.querySelector('[data-camera-empty]');
        const payloadTarget = form?.querySelector('[data-qr-payload]');

        if (!form || !startButton || !shotButton || !retakeButton || !status || !video || !canvas || !preview || !empty) {
            return;
        }

        let stream = null;
        let capturedBlob = null;

        const stopStream = () => {
            stream?.getTracks().forEach((track) => track.stop());
            stream = null;
        };

        const resetPreview = () => {
            capturedBlob = null;
            preview.hidden = true;
            preview.removeAttribute('src');
            video.hidden = false;
            empty.hidden = true;
            shotButton.disabled = !stream;
            retakeButton.hidden = true;
            if (payloadTarget) {
                payloadTarget.value = '';
            }
        };

        startButton.addEventListener('click', async () => {
            stopStream();

            try {
                stream = await navigator.mediaDevices.getUserMedia({
                    video: {
                        facingMode: { ideal: 'environment' },
                    },
                    audio: false,
                });
            } catch (error) {
                status.textContent = 'Camera access failed. Allow camera access in Safari and try again.';
                return;
            }

            video.srcObject = stream;
            video.hidden = false;
            preview.hidden = true;
            empty.hidden = true;
            shotButton.disabled = false;
            retakeButton.hidden = true;
            status.textContent = 'Rear camera active. Frame the card, then take the photo.';

            try {
                await video.play();
            } catch (error) {
                status.textContent = 'The camera opened, but playback did not start. Try again.';
            }
        });

        shotButton.addEventListener('click', async () => {
            if (!stream || video.videoWidth === 0 || video.videoHeight === 0) {
                status.textContent = 'Wait for the camera preview before taking the photo.';
                return;
            }

            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            const context = canvas.getContext('2d');

            if (!context) {
                status.textContent = 'The browser could not prepare the capture.';
                return;
            }

            context.drawImage(video, 0, 0, canvas.width, canvas.height);

            const blob = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', 0.92));

            if (!blob) {
                status.textContent = 'Photo capture failed. Try again.';
                return;
            }

            capturedBlob = blob;
            stopStream();
            preview.src = URL.createObjectURL(blob);
            preview.hidden = false;
            video.hidden = true;
            shotButton.disabled = true;
            retakeButton.hidden = false;
            status.textContent = 'Photo captured. Submit when the card looks clear.';

            if (payloadTarget) {
                payloadTarget.value = await decodeQrFromBlob(blob);
            }
        });

        retakeButton.addEventListener('click', async () => {
            resetPreview();
            startButton.click();
        });

        form.addEventListener('submit', async (event) => {
            if (!capturedBlob) {
                event.preventDefault();
                status.textContent = 'Open the camera and take the card photo before submitting.';
                return;
            }

            event.preventDefault();
            status.textContent = 'Saving encounter...';

            const formData = new FormData(form);
            formData.set('card_image', capturedBlob, `card-${Date.now()}.jpg`);

            const response = await fetch(form.action, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin',
                headers: {
                    Accept: 'text/html,application/xhtml+xml',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (response.redirected) {
                window.location.assign(response.url);
                return;
            }

            if (response.ok) {
                window.location.assign(response.url);
                return;
            }

            status.textContent = 'Capture saved failed. Check the card image and try again.';
        });

        window.addEventListener('beforeunload', stopStream);
    });
};

const wireCopyButtons = () => {
    document.querySelectorAll('[data-copy-text]').forEach((button) => {
        const originalLabel = button.textContent;

        button.addEventListener('click', async () => {
            const text = button.getAttribute('data-copy-text') ?? '';

            if (text) {
                await navigator.clipboard.writeText(text);
                button.textContent = 'Copied';
                window.setTimeout(() => {
                    button.textContent = originalLabel;
                }, 1200);
            }
        });
    });
};

const wirePresencePolling = () => {
    const pollUrl = document.body.dataset.pollUrl;
    const indicator = document.querySelector('[data-presence-indicator]');

    if (!pollUrl || !indicator) {
        return;
    }

    const poll = async () => {
        const response = await fetch(pollUrl, {
            headers: { Accept: 'application/json' },
        });

        if (!response.ok) {
            return;
        }

        const data = await response.json();

        if (data.opened_at) {
            indicator.innerHTML = `<strong>Page opened</strong><span>${new Date(data.opened_at).toLocaleString()}</span>`;
        }
    };

    poll();
    window.setInterval(poll, 5000);
};

const wireGeolocation = () => {
    document.querySelectorAll('[data-geolocate-form]').forEach((form) => {
        const button = form.querySelector('[data-location-button]');
        const status = form.querySelector('[data-location-status]');
        const labelInput = form.querySelector('[data-location-label]');
        const cityInput = form.querySelector('[data-location-city]');
        const regionInput = form.querySelector('[data-location-region]');
        const latitudeInput = form.querySelector('[data-latitude]');
        const longitudeInput = form.querySelector('[data-longitude]');
        const accuracyInput = form.querySelector('[data-accuracy]');
        const lookupUrl = form.getAttribute('data-location-lookup-url');

        if (!button || !status || !latitudeInput || !longitudeInput || !accuracyInput || !lookupUrl) {
            return;
        }

        const applyLocation = async (latitude, longitude) => {
            const url = new URL(lookupUrl, window.location.origin);
            url.searchParams.set('latitude', latitude.toString());
            url.searchParams.set('longitude', longitude.toString());

            const response = await fetch(url, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error('lookup-failed');
            }

            const location = await response.json();

            if (cityInput && location.city) {
                cityInput.value = location.city;
            }

            if (regionInput && location.region) {
                regionInput.value = location.region;
            }

            if (labelInput && !labelInput.value) {
                if (location.city) {
                    labelInput.value = `Event near ${location.city}`;
                } else if (location.label) {
                    labelInput.value = location.label;
                }
            }

            const summary = [location.city, location.region].filter(Boolean).join(', ');
            status.textContent = summary
                ? `Location found: ${summary}.`
                : 'Coordinates saved, but no city-level match was available.';
        };

        button.addEventListener('click', () => {
            if (!navigator.geolocation) {
                status.textContent = 'This browser does not support location access.';
                return;
            }

            button.setAttribute('disabled', 'disabled');
            status.textContent = 'Requesting location permission...';

            navigator.geolocation.getCurrentPosition(async (position) => {
                const latitude = position.coords.latitude;
                const longitude = position.coords.longitude;
                const accuracy = position.coords.accuracy;

                latitudeInput.value = latitude.toString();
                longitudeInput.value = longitude.toString();
                accuracyInput.value = accuracy.toString();
                status.textContent = 'Coordinates captured. Resolving city and region...';

                try {
                    await applyLocation(latitude, longitude);
                } catch (error) {
                    status.textContent = 'Coordinates captured, but place lookup failed. You can still continue.';
                } finally {
                    button.removeAttribute('disabled');
                }
            }, (error) => {
                if (error.code === error.PERMISSION_DENIED) {
                    status.textContent = 'Location permission was denied. Allow it in the browser and try again.';
                } else if (error.code === error.TIMEOUT) {
                    status.textContent = 'Location lookup timed out. Try again.';
                } else {
                    status.textContent = 'Location could not be determined. Try again.';
                }

                button.removeAttribute('disabled');
            }, {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0,
            });
        });
    });
};

wireCameraCapture();
wireCopyButtons();
wirePresencePolling();
wireGeolocation();
