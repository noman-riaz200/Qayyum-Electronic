(function () {
    document.querySelectorAll('.copy-phone').forEach(function (button) {
        button.addEventListener('click', function () {
            const phone = button.getAttribute('data-phone') || '';
            if (!phone) {
                return;
            }

            const done = function () {
                if (button.querySelector('svg')) {
                    button.classList.add('is-copied');
                    setTimeout(function () {
                        button.classList.remove('is-copied');
                    }, 1200);
                    return;
                }

                const original = button.textContent;
                button.textContent = 'Copied';
                setTimeout(function () {
                    button.textContent = original;
                }, 1200);
            };

            if (navigator.clipboard && navigator.clipboard.writeText) {
                navigator.clipboard.writeText(phone).then(done).catch(function () {
                    window.prompt('Phone number', phone);
                });
                return;
            }

            window.prompt('Phone number', phone);
        });
    });

    const modal = document.getElementById('dailyDueAlert');
    if (modal && window.bootstrap) {
        const instance = new bootstrap.Modal(modal);
        instance.show();

        modal.addEventListener('hidden.bs.modal', function () {
            const token = document.querySelector('meta[name="csrf-token"]');
            fetch(modal.getAttribute('data-dismiss-url'), {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': token ? token.getAttribute('content') : '',
                    'Accept': 'application/json',
                },
            });
        });
    }
})();
