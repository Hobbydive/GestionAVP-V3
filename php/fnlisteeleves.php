<script defer>
    // ---------------------------------------------------------------------------------------------
    // Initialisation des contrôles

    function lel_init_controls() {


    }

    // ---------------------------------------------------------------------------------------------
    //  Initialisation des events

    function lel_init_events() {

        lel_maj_datas();

        const btnclose = document.getElementById('lel-btnclose');
        if (btnclose) btnclose.onclick = closelistes;
    }

    // ---------------------------------------------------------------------------------------------
    //  appel api selon choix avec paramètres 'an' et 'lic' type = listes

    async function lel_maj_datas() {
        const mySearch = '../apis/apiactivites.php?type=listeeleves';
        const monTablo = document.getElementById('lel-monTablo');
        if (!monTablo) return;

        try {
            const response = await fetch(mySearch, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'GET'
                })
            });
            if (!response.ok) throw new Error(`Erreur HTTP : ${response.status}`);
            const data = await response.json();
            if (!Array.isArray(data)) throw new Error('Réponse API invalide : liste attendue.');
            lel_affiche_liste(data);
        } catch (error) {
            console.error('Erreur chargement liste élèves :', error);
            // Ne pas effacer la liste existante en cas d'échec réseau/API.
        }
    }

    // ---------------------------------------------------------------------------------------------
    //  fermer la fenêtre

    function closelistes() {

        window.location = "/includes/index.php?menu=0";

    }

    // ---------------------------------------------------------------------------------------------
    // mise à jour de la liste

    function lel_majliste(data) {
        lel_retour_lic();
    }

    // ---------------------------------------------------------------------------------------------
    // Effacer un élève de la liste

    async function lbl_efface_eleve(id) {
        if (!id) return;
        try {
            const response = await fetch('../apis/apiactivites.php?type=eleve', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-API-KEY': API_KEY,
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({
                    action: 'DELETE',
                    fiid: id
                })
            });
            const data = await response.json();
            if (!response.ok || (data && data.success === false)) {
                throw new Error(data?.message || `Erreur HTTP : ${response.status}`);
            }
            await lel_maj_datas();
        } catch (error) {
            console.error('Erreur suppression élève :', error);
            glo_customAlert("La suppression de l'élève a échoué.");
        }
    }

    // ---------------------------------------------------------------------------------------------
    // Afficher la liste selon requête

    function lel_affiche_liste(data) {
        const monTablo = document.getElementById('lel-monTablo');
        if (!monTablo || !Array.isArray(data)) return;

        // Suppression ciblée des anciennes lignes de cette liste uniquement.
        monTablo.querySelectorAll('tr[id^="tr"]').forEach(row => row.remove());

        data.forEach(item => {
            if (!item || item.fiid == null) return;
            const tr = document.createElement('tr');
            const td1 = document.createElement('td');
            tr.className = 'lel-ligne';
            tr.id = 'tr' + item.fiid;

            let clicTimer = null;

            tr.addEventListener('click', function() {
                if (clicTimer !== null) {
                    clearTimeout(clicTimer);
                }

                clicTimer = setTimeout(() => {
                    lel_save_liste(String(item.fiid));
                    clicTimer = null;
                }, 250);
            });

            tr.addEventListener('dblclick', function(event) {
                event.preventDefault();
                event.stopPropagation();

                if (clicTimer !== null) {
                    clearTimeout(clicTimer);
                    clicTimer = null;
                }
            });

            tr.addEventListener('dblclick', function(event) {
                event.preventDefault();
                event.stopPropagation();
            });
            td1.id = 'td1' + item.fiid;
            td1.textContent = `${item.finom ?? ''} ${item.fiprenom ?? ''}`.trim();

            tr.addEventListener('contextmenu', event => {
                event.preventDefault();
                glo_customAlert(`Voulez-vous supprimer de la liste l'élève ${td1.textContent} ?`,
                    () => lbl_efface_eleve(String(item.fiid)),
                    () => {});
            });

            tr.appendChild(td1);
            monTablo.appendChild(tr);
        });
    }

    // ---------------------------------------------------------------------------------------------
    // sauvegarde position liste et radio

    function lel_save_liste(id) {
        localStorage.setItem('active_fiid', id);
        localStorage.setItem('active_page', 'listeeleves.php');
        lel_affiche_eleve(id);
    }

    // ---------------------------------------------------------------------------------------------
    // afficher fiche après clic + mémoriser page avant

    let lel_popup_en_cours = false;

    function lel_affiche_eleve(id) {
        if (lel_popup_en_cours) return;
        lel_popup_en_cours = true;
        ouvrirPopup('/includes/ficheeleve.php?id=' + encodeURIComponent(id));
        // Réautoriser une ouverture après un délai court, pour éviter les doubles clics.
        window.setTimeout(() => {
            lel_popup_en_cours = false;
        }, 800);
        //window.location = "index.php?menu=1&id=" + id + "&popup=88";

    }
</script>