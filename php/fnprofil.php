
<?php
header('Content-Type: application/javascript; charset=utf-8');
?>

<script>

document.addEventListener('DOMContentLoaded', function () {

    const form = document.getElementById('profil-form');

    if (!form) {
        return;
    }

    form.addEventListener('submit', function (e) {

        const username = document.getElementById('profil-username').value.trim();
        const email = document.getElementById('profil-email').value.trim();

        if (username === '' || email === '') {

            e.preventDefault();
            alert("Tous les champs sont obligatoires.");
            return;
        }

        if (!confirm("Enregistrer les modifications de votre profil ?")) {
            e.preventDefault();
        }

    });

});

</script>