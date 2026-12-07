(function () {
    'use strict';

    function init() {
        var form = document.getElementById('kdcom-privacy-form');
        if (!form) return;

        var msgBox = document.getElementById('kdcom-privacy-message');
        var btn = document.getElementById('kdcom-privacy-submit');
        var ajaxUrl = (window.kdcomPrivacyForm && kdcomPrivacyForm.ajaxUrl) || '/wp-admin/admin-ajax.php';

        form.addEventListener('submit', function (e) {
            e.preventDefault();

            btn.disabled = true;
            btn.textContent = 'Envoi en cours...';
            msgBox.style.display = 'none';

            var formData = new FormData(form);

            fetch(ajaxUrl, {
                method: 'POST',
                body: formData,
                credentials: 'same-origin'
            })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    msgBox.style.display = 'block';
                    msgBox.className = '';
                    var ok = data && data.success;
                    if (ok) {
                        msgBox.classList.add('kdcom-success');
                        form.reset();
                    } else {
                        msgBox.classList.add('kdcom-error');
                    }
                    msgBox.textContent = (data && data.data && data.data.message) ? data.data.message : 'Une erreur est survenue.';
                })
                .catch(function () {
                    msgBox.style.display = 'block';
                    msgBox.className = 'kdcom-error';
                    msgBox.textContent = 'Erreur reseau. Veuillez reessayer.';
                })
                .finally(function () {
                    btn.disabled = false;
                    btn.textContent = 'Envoyer ma demande';
                });
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
