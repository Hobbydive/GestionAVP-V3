<script>
    // ------------------------------------------------------------
    // INITIALISATION
    // ------------------------------------------------------------
    function oca_init_tarifs() {
        oca_affiche_ages();
    }

    function oca_init_events() {
        const btnmodifier = document.getElementById('oca-btnmodifier');
        if (btnmodifier) {
            btnmodifier.onclick = ota_update_tarifs;
        }

        const btnclose = document.getElementById('oca-btnclose');
        if (btnclose) {
            btnclose.onclick = function() {
                location.href = "../includes/index.php?menu=0";
            };
        }
    }

    // ------------------------------------------------------------
    // ANNEE SPORTIVE : passage à l'année suivante au 1er décembre
    // ------------------------------------------------------------
    function js_annee_en_cours() {
        const today = new Date();
        let annee = today.getFullYear();
        if (today.getMonth() + 1 === 12) {
            annee++;
        }
        return annee;
    }

    // ------------------------------------------------------------
    // AFFICHAGE DES SEUILS DE CATEGORIES
    // ------------------------------------------------------------
    async function oca_affiche_ages() {
        const champs = {
            veteran: document.getElementById('oca-veteran1'),
            senior1: document.getElementById('oca-senior1'),
            senior2: document.getElementById('oca-senior2'),
            junior1: document.getElementById('oca-junior1'),
            junior2: document.getElementById('oca-junior2'),
            cadet1: document.getElementById('oca-cadet1'),
            cadet2: document.getElementById('oca-cadet2'),
            minime1: document.getElementById('oca-minime1'),
            minime2: document.getElementById('oca-minime2')
        };

        if (Object.values(champs).some(el => !el)) {
            console.error("Un ou plusieurs champs de catégories sont introuvables.");
            return;
        }

        try {
            const response = await fetch("/apis/apioutils.php?type=catages", {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-API-KEY': API_KEY
                },
                body: JSON.stringify({ action: 'GET' })
            });

            if (!response.ok) {
                throw new Error(`HTTP ${response.status}`);
            }

            const data = await response.json();
            if (!Array.isArray(data)) {
                throw new Error("Réponse API inattendue.");
            }

            if (data.length > 0) {
                const item = data[0];
                champs.veteran.value = item.v1 ?? '';
                champs.senior1.value = item.s1 ?? '';
                champs.senior2.value = item.s2 ?? '';
                champs.junior1.value = item.j1 ?? '';
                champs.junior2.value = item.j2 ?? '';
                champs.cadet1.value = item.c1 ?? '';
                champs.cadet2.value = item.c2 ?? '';
                champs.minime1.value = item.m1 ?? '';
                champs.minime2.value = item.m2 ?? '';
            }
        } catch (error) {
            console.error("Erreur chargement catégories :", error);
            alert("Impossible de charger les catégories d'âge.");
        }
    }

    // ------------------------------------------------------------
    // MISE A JOUR DES SEUILS
    // ------------------------------------------------------------
    async function ota_update_tarifs() {
        const champs = {
            veteran: document.getElementById('oca-veteran1'),
            senior1: document.getElementById('oca-senior1'),
            senior2: document.getElementById('oca-senior2'),
            junior1: document.getElementById('oca-junior1'),
            junior2: document.getElementById('oca-junior2'),
            cadet1: document.getElementById('oca-cadet1'),
            cadet2: document.getElementById('oca-cadet2'),
            minime1: document.getElementById('oca-minime1'),
            minime2: document.getElementById('oca-minime2')
        };

        if (Object.values(champs).some(el => !el)) {
            alert("Un ou plusieurs champs sont introuvables.");
            return;
        }

        const valeurs = {};
        for (const [nom, champ] of Object.entries(champs)) {
            const valeur = champ.value.trim();
            if (valeur === '' || !/^\d{4}$/.test(valeur)) {
                alert("Tous les seuils doivent être renseignés avec une année sur 4 chiffres.");
                champ.focus();
                return;
            }
            valeurs[nom] = Number(valeur);
        }

        const updcatages = {
            action: 'UPDATE',
            annee: js_annee_en_cours(),
            ...valeurs
        };

        try {
            const response = await fetch("/apis/apioutils.php?type=catages", {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-API-KEY': API_KEY,
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify(updcatages)
            });

            const texte = await response.text();
            let data;
            try {
                data = JSON.parse(texte);
            } catch {
                throw new Error("Réponse serveur non JSON : " + texte);
            }

            if (!response.ok || data.success !== true) {
                throw new Error(data.message || `HTTP ${response.status}`);
            }

            alert("Catégories d'âge mises à jour.");
            location.reload();
        } catch (error) {
            console.error("Erreur mise à jour catégories :", error);
            alert("La mise à jour a échoué : " + error.message);
        }
    }
</script>
