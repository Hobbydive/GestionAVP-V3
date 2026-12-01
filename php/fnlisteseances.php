<script defer>
    // ---------------------------------------------------------------------------------------------
    // Initialisation des contrôles

    function lse_init_controls() {

        const datedu = document.getElementById('lse-datedu');
        const dateau = document.getElementById('lse-dateau');
        if (!datedu || !dateau) return;

        const yyyy = new Date().getFullYear();
        const memorydu = localStorage.getItem("active_du");
        const memoryau = localStorage.getItem("active_au");

        if (memorydu && memoryau) {
            datedu.value = memorydu;
            dateau.value = memoryau;
        } else {
            datedu.value = yyyy + '-01-01';
            dateau.value = yyyy + '-12-31';
        }
        lse_maj_datas(datedu.value, dateau.value);
    }

    // ---------------------------------------------------------------------------------------------
    // Initialisation des events

    function lse_init_events() {

        const datedu = document.getElementById('lse-datedu');
        const dateau = document.getElementById('lse-dateau');
        const btnclose = document.getElementById('lse-btnclose');

        if (datedu && dateau) {
            datedu.onchange = function() { lse_maj_datas(datedu.value, dateau.value); };
            dateau.onchange = function() { lse_maj_datas(datedu.value, dateau.value); };
        }

        if (btnclose) {
            btnclose.onclick = function() { location.href = "index.php?menu=0"; };
        }
    }

    // ---------------------------------------------------------------------------------------------
    // Affiche la date en français

    function jsdateenfrancais(madate) {

        const jour = ["Dimanche", "Lundi", "Mardi", "Mercredi", "Jeudi", "Vendredi", "Samedi"];
        const mois = ["janvier", "février", "mars", "avril", "mai", "juin", "juillet", "août", "septembre", "octobre", "novembre", "décembre"];
        const datebrute = new Date(madate);

        if (Number.isNaN(datebrute.getTime())) return "date invalide";
        return jour[datebrute.getDay()] + " " + datebrute.getDate() + " " + mois[datebrute.getMonth()] + " " + datebrute.getFullYear();
    }

    // ---------------------------------------------------------------------------------------------
    // Chargement des séances pour l'intervalle sélectionné

    async function lse_maj_datas(du, au) {

        const mySearch = '../apis/apiactivites.php?type=listeseances';
        const monTablo = document.getElementById('lse-monTablo');

        if (!du || !au || du > au) {
            console.warn('Intervalle de dates invalide.');
            return;
        }

        try {
            const response = await fetch(mySearch, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ du: du, au: au, action: 'GET' })
            });

            if (!response.ok) {
                throw new Error('Erreur HTTP ' + response.status);
            }

            const data = await response.json();
            if (!Array.isArray(data)) {
                throw new Error('Format de réponse inattendu de l’API.');
            }
            lse_affiche_liste(data);

        } catch (error) {
            console.error('Erreur lors du chargement des séances :', error);
            // En cas d'erreur, ne pas supprimer les données affichées précédemment.
            if (monTablo) {
                const message = document.getElementById('lse-erreur');
                if (message) message.textContent = 'Impossible de charger les séances. Réessayez.';
            }
        }
    }

    // ---------------------------------------------------------------------------------------------
    // Fermer la fenêtre

    function closelistes() {
        window.location = "/includes/index.php?menu=0";
    }

    // ---------------------------------------------------------------------------------------------
    // Mise à jour de la liste (fonction conservée)

    function lse_majliste(data) {
        lse_retour_lic();
    }

    // ---------------------------------------------------------------------------------------------
    // Afficher la liste selon la requête

    function lse_affiche_liste(data) {

        const monTablo = document.getElementById('lse-monTablo');
        if (!monTablo) return;

        // Ne supprimer que les lignes créées par cette liste.
        monTablo.querySelectorAll('tr[id^="tr"]').forEach(item => item.remove());

        if (!Array.isArray(data) || data.length === 0) return;

        data.forEach(item => {

            if (!item || item.seid === undefined || item.sedate === undefined) return;

            const tr = document.createElement('tr');
            const td1 = document.createElement('td');

            tr.className = 'lse-ligne';
            tr.id = 'tr' + item.seid;
            tr.onclick = function() { lse_save_liste(String(item.seid)); };

            td1.id = 'td1' + item.seid;
            td1.textContent = "séance du " + jsdateenfrancais(item.sedate).toLowerCase();

            tr.appendChild(td1);
            monTablo.appendChild(tr);
        });
    }

    // ---------------------------------------------------------------------------------------------
    // Sauvegarde des paramètres de liste avant navigation

    function lse_save_liste(id) {

        const datedu = document.getElementById('lse-datedu');
        const dateau = document.getElementById('lse-dateau');

        localStorage.setItem("active_seid", id);
        if (datedu) localStorage.setItem("active_du", datedu.value);
        if (dateau) localStorage.setItem("active_au", dateau.value);
        localStorage.setItem("active_page", "listeseance.php");

        lse_affiche_seance(id);
    }

    // ---------------------------------------------------------------------------------------------
    // Afficher la fiche après clic

    function lse_affiche_seance(id) {
        window.location = "/includes/index.php?menu=5&id=" + encodeURIComponent(id);
    }
</script>
