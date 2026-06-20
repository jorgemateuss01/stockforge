document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('.alert:not(.alert-permanent)').forEach(function (alerta) {
        setTimeout(function () {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(alerta);
            if (bsAlert) {
                bsAlert.close();
            }
        }, 5000);
    });

    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            const msg = form.getAttribute('data-confirm') || 'Confirma esta ação?';
            if (!confirm(msg)) {
                e.preventDefault();
            }
        });
    });
});
