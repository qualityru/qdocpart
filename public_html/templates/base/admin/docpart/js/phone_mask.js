//Обработка поля ввода E-mail и телефона. Используется <script src="https://unpkg.com/imask"></script>

(function () {
    if (typeof IMask === 'undefined') {
        return;
    }

    /**
     * Приводит цифры из маски к формату +7… перед отправкой формы.
     */
    function normalizePhoneValue(raw) {
        if (raw.startsWith('8')) {
            raw = '7' + raw.slice(1);
        }

        if (raw.startsWith('7')) {
            raw = '+' + raw;
        }

        return raw;
    }

    function looksLikePhone(value) {
        const digits = value.replace(/\D/g, '');

        return value.startsWith('+7') || value.startsWith('8') || digits.length >= 6;
    }

    /**
     * Подключает IMask к полю с автоопределением email/phone по вводу.
     */
    function bindContactInput(input) {
        let phoneMask = null;

        function setupPhoneMask(value) {
            if (!phoneMask) {
                phoneMask = IMask(input, {
                    mask: '+{7} (000) 000-00-00',
                    lazy: true,
                });
            }

            phoneMask.value = value;
        }

        function removePhoneMask() {
            if (phoneMask) {
                phoneMask.destroy();
                phoneMask = null;
            }
        }

        function syncMask(value) {
            if (value.includes('@')) {
                removePhoneMask();
                return;
            }

            if (looksLikePhone(value)) {
                setupPhoneMask(value);
                return;
            }

            removePhoneMask();
        }

        input.addEventListener('input', function () {
            syncMask(this.value);
        });

        const form = input.closest('form');
        if (form) {
            form.addEventListener('submit', function () {
                if (!phoneMask) {
                    return;
                }

                input.value = normalizePhoneValue(phoneMask.unmaskedValue);
            });
        }

        syncMask(input.value);
    }

    const usernameInput = document.getElementById('_username');
    if (usernameInput) {
        bindContactInput(usernameInput);
    }

    const contactInput = document.querySelector('[data-auth-contact-input]');
    if (contactInput) {
        bindContactInput(contactInput);
    }
})();
