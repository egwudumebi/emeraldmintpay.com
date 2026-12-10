/**
 * Identity verification: a three-step form (details, photo ID, selfie) with a guided selfie camera.
 *
 * Without JavaScript every step shows at once and the selfie can still be chosen through the file input.
 */
const form = document.querySelector('[data-identity-form]');

if (form instanceof HTMLFormElement) {
    const steps = [...form.querySelectorAll('[data-step]')];
    const stepper = [...form.querySelectorAll('[data-stepper]')];
    const selfieInput = form.querySelector('[data-selfie-input]');
    let current = Number(form.dataset.initialStep || '1');

    form.classList.add('is-identity-wizard');

    const value = (name) => {
        const field = form.elements.namedItem(name);

        if (field instanceof RadioNodeList) {
            return field.value;
        }

        return field instanceof HTMLInputElement || field instanceof HTMLSelectElement ? field.value.trim() : '';
    };

    const showError = (message) => {
        const error = steps[current - 1]?.querySelector('[data-step-error]');

        if (error) {
            error.textContent = message;
        }
    };

    const show = (number, focus = true) => {
        current = number;
        steps.forEach((step) => step.classList.toggle('is-active', Number(step.dataset.step) === number));
        stepper.forEach((item) => {
            const position = Number(item.dataset.stepper);
            item.dataset.state = position < number ? 'done' : (position === number ? 'current' : 'upcoming');
        });
        showError('');

        if (focus) {
            form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            steps[number - 1]?.querySelector('h2')?.setAttribute('tabindex', '-1');
            steps[number - 1]?.querySelector('h2')?.focus({ preventScroll: true });
        }
    };

    const problems = {
        1: () => {
            if (! value('legal_name')) return 'Enter your full legal name.';
            if (! value('date_of_birth')) return 'Enter your date of birth.';
            if (! value('nationality')) return 'Choose your citizenship.';
            if (! value('country')) return 'Choose the country you live in.';
            if (! value('address_line') || ! value('city')) return 'Enter your street address and city.';
            if (form.elements.namedItem('registration_number') && ! value('registration_number')) return 'Enter the business registration number.';
            if (form.elements.namedItem('owners[0][name]') && (! value('owners[0][name]') || ! value('owners[0][role]'))) return 'Name at least one owner or director and their role.';
            return null;
        },
        2: () => {
            if (! value('document_number')) return 'Enter the document number.';
            if (! value('document_expires_at')) return 'Enter the expiry date.';
            if (! value('issuing_country')) return 'Choose the country that issued the ID.';
            const upload = form.elements.namedItem('document_file');
            if (form.dataset.hasDocument !== 'true' && upload instanceof HTMLInputElement && ! upload.files?.length) return 'Upload a photo or scan of your ID.';
            return null;
        },
        3: () => {
            if (form.dataset.hasSelfie !== 'true' && selfieInput instanceof HTMLInputElement && ! selfieInput.files?.length) return 'Take a selfie to continue.';
            const consent = form.elements.namedItem('consent');
            if (consent instanceof HTMLInputElement && ! consent.checked) return 'Tick the box to confirm your details.';
            return null;
        },
    };

    form.addEventListener('click', (event) => {
        const target = event.target instanceof Element ? event.target : null;

        if (target?.closest('[data-next]')) {
            const problem = problems[current]?.();

            if (problem) {
                showError(problem);
                return;
            }

            show(current + 1);
        }

        if (target?.closest('[data-back]')) {
            show(current - 1);
        }
    });

    form.addEventListener('submit', (event) => {
        for (const number of [1, 2, 3]) {
            const problem = problems[number]();

            if (problem) {
                event.preventDefault();
                show(number);
                showError(problem);
                return;
            }
        }
    });

    show(current, false);

    /* ID upload */
    const dropzone = form.querySelector('[data-dropzone]');
    const documentInput = form.elements.namedItem('document_file');

    if (dropzone instanceof HTMLElement && documentInput instanceof HTMLInputElement) {
        const label = dropzone.querySelector('[data-dropzone-label]');
        const describe = () => {
            const file = documentInput.files?.[0];

            if (file && label) {
                label.textContent = `${file.name} · ${(file.size / 1024 / 1024).toFixed(1)} MB`;
                dropzone.classList.add('border-desk-teal', 'bg-emerald-50/40');
            }
        };

        documentInput.addEventListener('change', describe);
        ['dragenter', 'dragover'].forEach((type) => dropzone.addEventListener(type, (event) => {
            event.preventDefault();
            dropzone.classList.add('border-desk-teal');
        }));
        dropzone.addEventListener('dragleave', () => dropzone.classList.remove('border-desk-teal'));
        dropzone.addEventListener('drop', (event) => {
            event.preventDefault();

            if (event.dataTransfer?.files.length) {
                documentInput.files = event.dataTransfer.files;
                describe();
            }
        });
    }

    /* Selfie */
    const camera = document.querySelector('[data-camera]');
    const selfie = form.querySelector('[data-selfie]');

    if (camera instanceof HTMLElement && selfie instanceof HTMLElement && selfieInput instanceof HTMLInputElement) {
        const video = camera.querySelector('[data-camera-video]');
        const shot = camera.querySelector('[data-camera-shot]');
        const prompt = camera.querySelector('[data-camera-prompt]');
        const guide = camera.querySelector('[data-camera-guide]');
        const countdown = camera.querySelector('[data-camera-countdown]');
        const captureButton = camera.querySelector('[data-camera-capture]');
        const live = camera.querySelector('[data-camera-live]');
        const review = camera.querySelector('[data-camera-review]');
        const preview = selfie.querySelector('[data-selfie-preview]');
        const placeholder = selfie.querySelector('[data-selfie-placeholder]');
        const status = selfie.querySelector('[data-selfie-status]');
        const openLabel = selfie.querySelector('[data-selfie-open-label]');
        const fallback = selfie.querySelector('[data-selfie-fallback]');
        const nativeInput = selfie.querySelector('[data-selfie-native]');
        let stream = null;
        let captured = null;
        let timer = null;

        const say = (text) => {
            if (prompt) {
                prompt.textContent = text;
            }
        };

        const setMode = (mode) => {
            live?.classList.toggle('hidden', mode !== 'live');
            live?.classList.toggle('flex', mode === 'live');
            review?.classList.toggle('hidden', mode !== 'review');
            review?.classList.toggle('flex', mode === 'review');
            shot?.classList.toggle('hidden', mode !== 'review');
            guide?.setAttribute('stroke', mode === 'review' ? '#34d399' : 'white');
            guide?.setAttribute('stroke-dasharray', mode === 'review' ? '0' : '6 6');
        };

        const stop = () => {
            window.clearInterval(timer);
            stream?.getTracks().forEach((track) => track.stop());
            stream = null;
        };

        const close = () => {
            stop();
            camera.classList.add('hidden');
            camera.classList.remove('flex');
            document.body.style.overflow = '';
        };

        const useFile = (file) => {
            const transfer = new DataTransfer();
            transfer.items.add(file);
            selfieInput.files = transfer.files;

            if (preview instanceof HTMLImageElement) {
                preview.src = URL.createObjectURL(file);
                preview.classList.remove('hidden');
            }

            placeholder?.classList.add('hidden');
            fallback?.classList.add('hidden');

            if (status) {
                status.textContent = 'Selfie ready. Check it looks clear, then submit.';
            }

            if (openLabel) {
                openLabel.textContent = 'Retake selfie';
            }

            showError('');
        };

        const startLive = async () => {
            captured = null;
            setMode('live');
            say('Starting your camera…');
            captureButton?.setAttribute('disabled', '');

            if (! navigator.mediaDevices?.getUserMedia || ! (video instanceof HTMLVideoElement)) {
                close();
                fallback?.classList.remove('hidden');
                return;
            }

            try {
                stream = await navigator.mediaDevices.getUserMedia({
                    video: { facingMode: 'user', width: { ideal: 1280 }, height: { ideal: 960 } },
                    audio: false,
                });
                video.srcObject = stream;
                await video.play();
                say('Position your face inside the oval and look straight ahead.');
                captureButton?.removeAttribute('disabled');
            } catch {
                close();
                fallback?.classList.remove('hidden');
            }
        };

        /**
         * Average brightness of the face area, 0–255, as a simple lighting check.
         */
        const brightness = (context, width, height) => {
            const { data } = context.getImageData(Math.round(width * 0.3), Math.round(height * 0.25), Math.round(width * 0.4), Math.round(height * 0.4));
            let total = 0;

            for (let index = 0; index < data.length; index += 16) {
                total += 0.299 * data[index] + 0.587 * data[index + 1] + 0.114 * data[index + 2];
            }

            return total / (data.length / 16);
        };

        const snap = () => {
            if (! (video instanceof HTMLVideoElement) || ! video.videoWidth) {
                return;
            }

            const sourceAspect = video.videoWidth / video.videoHeight;
            const targetAspect = 3 / 4;
            const cropWidth = sourceAspect > targetAspect ? video.videoHeight * targetAspect : video.videoWidth;
            const cropHeight = sourceAspect > targetAspect ? video.videoHeight : video.videoWidth / targetAspect;
            const canvas = document.createElement('canvas');
            canvas.width = 720;
            canvas.height = 960;
            const context = canvas.getContext('2d', { willReadFrequently: true });

            if (! context) {
                return;
            }

            // Mirror to match what the customer saw on screen.
            context.translate(canvas.width, 0);
            context.scale(-1, 1);
            context.drawImage(video, (video.videoWidth - cropWidth) / 2, (video.videoHeight - cropHeight) / 2, cropWidth, cropHeight, 0, 0, canvas.width, canvas.height);

            const light = brightness(context, canvas.width, canvas.height);

            canvas.toBlob((blob) => {
                if (! blob) {
                    return;
                }

                captured = new File([blob], 'selfie.jpg', { type: 'image/jpeg' });

                if (shot instanceof HTMLImageElement) {
                    shot.src = URL.createObjectURL(blob);
                }

                stop();
                setMode('review');
                say(light < 60
                    ? 'This photo looks dark. For the best result, retake it facing a light source.'
                    : 'Is your whole face clear and in focus?');
            }, 'image/jpeg', 0.9);
        };

        captureButton?.addEventListener('click', () => {
            captureButton.setAttribute('disabled', '');
            let seconds = 3;
            say('Hold still…');
            countdown?.classList.remove('hidden');
            countdown?.classList.add('flex');

            if (countdown) {
                countdown.textContent = String(seconds);
            }

            timer = window.setInterval(() => {
                seconds -= 1;

                if (seconds > 0) {
                    if (countdown) {
                        countdown.textContent = String(seconds);
                    }

                    return;
                }

                window.clearInterval(timer);
                countdown?.classList.add('hidden');
                countdown?.classList.remove('flex');
                snap();
            }, 1000);
        });

        selfie.querySelector('[data-selfie-open]')?.addEventListener('click', () => {
            camera.classList.remove('hidden');
            camera.classList.add('flex');
            document.body.style.overflow = 'hidden';
            startLive();
        });

        camera.querySelector('[data-camera-retake]')?.addEventListener('click', startLive);
        camera.querySelector('[data-camera-use]')?.addEventListener('click', () => {
            if (captured) {
                useFile(captured);
            }

            close();
        });
        camera.querySelectorAll('[data-camera-close]').forEach((button) => button.addEventListener('click', close));
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && ! camera.classList.contains('hidden')) {
                close();
            }
        });

        nativeInput?.addEventListener('change', () => {
            const file = nativeInput instanceof HTMLInputElement ? nativeInput.files?.[0] : null;

            if (file) {
                useFile(file);
            }
        });
    }
}
