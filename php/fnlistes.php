<script>
    // Empêche la restauration des filtres de relancer indéfiniment les appels API.
    let lis_restore_deja = false;

    //$.getScript( "/fonctions/fnglobales.php" );

    // ---------------------------------------------------------------------------------------------
    // Initialisation des contrôles

    function lis_init_controls() {

        
            const licences = document.getElementById('lis-rdtous');
            licences.checked = true;
            lic_rdlicence_change(licences);

            const annees = document.getElementById('lis-rdtoutes');
            annees.checked = true;

        const annee = document.getElementById('lis-label_annee');
        const an = annee_licence();
        annee.textContent = an;
        const anneem1 = document.getElementById('lis-label_annee-1');
        lic_rdannee_change(annee);

        anneem1.textContent = an - 1;

        const entetes = document.getElementById('lis-entetes');
        const tr = document.createElement('tr');
        const th1 = document.createElement('th');
        const th2 = document.createElement('th');
        const th3 = document.createElement('th');

        th1.className = 'lis-Entlnom';
        th1.textContent = 'Nom';

        th2.className = 'lis-Entl2';
        th2.textContent = 'Licence';

        th3.className = 'lis-Entl3';
        th3.textContent = 'Qualification';

        entetes.appendChild(tr);
        tr.appendChild(th1);
        tr.appendChild(th2);
        tr.appendChild(th3);
    }

    // ---------------------------------------------------------------------------------------------
    //  Initialisation des events

    function lis_init_events() {

        const rdlictous = document.getElementById('lis-rdtous');
        rdlictous.onchange = function() {
            lic_rdlicence_change(rdlictous);
        }

        const rdlicloisir = document.getElementById('lis-rdloisir');
        rdlicloisir.onchange = function() {
            lic_rdlicence_change(rdlicloisir);
        }

        const rdlicclub = document.getElementById('lis-rdclub');
        rdlicclub.onchange = function() {
            lic_rdlicence_change(rdlicclub);
        }

        const rdlicannuelle = document.getElementById('lis-rdannuelle');
        rdlicannuelle.onchange = function() {
            lic_rdlicence_change(rdlicannuelle);
        }

        const rdlicanclub = document.getElementById('lis-rdan_club');
        rdlicanclub.onchange = function() {
            lic_rdlicence_change(rdlicanclub);
        }

        const rdantous = document.getElementById('lis-rdtoutes');
        rdantous.onchange = function() {
            lic_rdannee_change(rdantous);
        }

        const rdanact = document.getElementById('lis-rdannee');
        rdanact.onchange = function() {
            lic_rdannee_change(rdanact);
        }

        const rdanavant = document.getElementById('lis-rdannee-1');
        rdanavant.onchange = function() {
            lic_rdannee_change(rdanavant);
        }

        const btnfermer = document.getElementById('lis-btnclose');
        btnfermer.onclick = function() {
            closelistes();
        }

    }

    // ---------------------------------------------------------------------------------------------
    // Changement type de licences

    function lic_rdlicence_change(element) {

        lis_maj_datas(lis_retour_an(), lis_retour_lic());

    }

    // ---------------------------------------------------------------------------------------------
    // Changement année

    function lic_rdannee_change(element) {

        lis_maj_datas(lis_retour_an(), lis_retour_lic());

    }


    // ---------------------------------------------------------------------------------------------
    // return année de la licence de décembre à novembre

    function annee_licence() {
        let date1 = new Date();
        let mois = date1.getMonth();

        let an = date1.getFullYear();
        if (mois == 11) an++;

        return an;
    }

    // ---------------------------------------------------------------------------------------------
    //  appel api selon choix avec paramètres 'an' et 'lic' type = listes


    async function lis_maj_datas(an, lic) {
        try {
            if (typeof an === 'undefined') an = 'tous';
            if (typeof lic === 'undefined') lic = 'tous';

            const response = await fetch(
                `/apis/apimembres.php?type=listes`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-API-KEY': API_KEY
                    },
                    body: JSON.stringify({
                        'action': 'GET',
                        'an': an,
                        'lic': lic
                    })
                }
            );

            if (!response.ok) {
                throw new Error(`Erreur HTTP ${response.status}`);
            } else {

                const data = await response.json();

                // L'API type=listes renvoie directement un tableau (pas un objet success/data).
                if (!Array.isArray(data)) {
                    throw new Error(data?.message || 'Réponse API invalide : tableau attendu.');
                }

                lis_affiche_liste(data);
            }
        } catch (error) {
            console.error("Erreur lors de la mise à jour des données :", error);
        }
    }
    // ---------------------------------------------------------------------------------------------
    // mise à jour des paramètres 'an' et 'lic' selon onchange radio boutons

    function lis_retour_lic() {
        const tous = document.getElementById('lis-rdtous');
        const loisir = document.getElementById('lis-rdloisir');
        const club = document.getElementById('lis-rdclub');
        const annuelle = document.getElementById('lis-rdannuelle');
        const anetclub = document.getElementById('lis-rdan_club');

        if (tous.checked) return 'tous';
        if (loisir.checked) return 'loisir';
        if (club.checked) return 'club';
        if (annuelle.checked) return 'annuelle';
        if (anetclub.checked) return 'anetclub';
    }

    function lis_retour_an() {
        const tous = document.getElementById('lis-rdtoutes');
        const an = document.getElementById('lis-rdannee');
        const anavant = document.getElementById('lis-rdannee-1');

        if (tous.checked) return 'tous';
        if (an.checked) return 'an';
        if (anavant.checked) return 'anavant';
    }

    // ---------------------------------------------------------------------------------------------
    //  fermer la fenêtre

    function closelistes() {

        window.location = "/includes/index.php?menu=0";

    }

    // ---------------------------------------------------------------------------------------------
    // mise à jour de la liste

    function lis_majliste(data) {
        lis_retour_lic();
    }

    // ---------------------------------------------------------------------------------------------
    // Afficher la liste selon requête

    async function lis_affiche_liste(data) {

        let oldtr = document.querySelectorAll('tr');

        oldtr.forEach(item => {
            if (item.id.substring(0, 2) == "tr")
                item.remove();
        });

        const nbfiches = document.getElementById('lis-nbdefiches');
        if (data.length > 1) {
            nbfiches.textContent = data.length + " fiches";
        } else {
            nbfiches.textContent = data.length + " fiche";
        }

        if (data.length > 0) {

            var i = 0;
            var responseJson = data;
            const monTablo = document.getElementById('lis-monTablo');
            const menu = document.querySelector("#context-menu");



            responseJson.forEach(item => {

                var tr = document.createElement('tr');
                var td1 = document.createElement('td');
                var td2 = document.createElement('td');
                var td3 = document.createElement('td');

                tr.addEventListener("contextmenu", function(event) {
                    // On a ouvert le menu
                    // On empêche le "vrai" menu d'apparaître
                    event.preventDefault();

                });

                tr.oncontextmenu = function() {
                    glo_customAlert("Voulez-vous annuler la licence ( " + td1.textContent + " ) ?",
                        () => lis_efface_licence(`${item.fiid}`),
                        () => console.log("Annulé"));
                }

                tr.onclick = function() {
                    lis_save_liste(`${item.fiid}`);
                }

                tr.className = 'lis-ligne';
                mytop = i + "px";

                tr.id = 'tr' + `${item.fiid}`;

                td1.id = 'td1' + `${item.fiid}`;
                td1.textContent = `${item.finom}` + " " + `${item.fiprenom}`;

                td2.className = 'lis-licence';
                td2.id = 'td2' + `${item.fiid}`;
                td2.textContent = `${item.liannee}` + " " + `${item.fitypelicence}`;

                td3.className = 'lis-qualif';
                td3.id = 'td3' + `${item.fiid}`;
                td3.textContent = `${item.finiveau}`;

                td1.style.width = "250px";
                td2.style.width = "200px";
                td3.style.width = "150px";

                // Ajouter la ligne dans la div principale
                monTablo.appendChild(tr);
                tr.appendChild(td1);
                tr.appendChild(td2);
                tr.appendChild(td3);

            });
        }

        if (!lis_restore_deja) {
            lis_restore_deja = true;
            lis_restore_liste();
        }
    }

    // ---------------------------------------------------------------------------------------------
    //

    async function lis_efface_licence(id) {

        const myApi = "/apis/apiactivites.php?type=licence";
        try {
            const response = await fetch(myApi, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-API-KEY': API_KEY,
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({
                    action: 'DELETE',
                    id: id
                })
            });

            const result = await response.json();
            if (!response.ok || result.success !== true) {
                throw new Error(result.message || result.error || `Erreur HTTP ${response.status}`);
            }

            alert("Licence supprimée avec succès");
            await lis_maj_datas(lis_retour_an(), lis_retour_lic());
        } catch (error) {
            console.error('Erreur suppression licence :', error);
            alert('Erreur lors de la suppression : ' + error.message);
        }
    }

    // ---------------------------------------------------------------------------------------------
    //

    function affiche_menu_delete(element, x, y) {

        const place = document.getElementById('menuclicdroit');
        const cadre = document.createElement('ul');
        const ligne = document.createElement('li');
        place.top = y.toString() + 'px';
        place.left = x.toString() + 'px';
        place.style.position = 'absolute';
        place.style.background = 'blue';
        place.zIndex = 150; //.setStyle({'z-index':'30'});
        place.width = '450px';
        place.height = '450px';
        place.appendChild(cadre);
        cadre.appendChild(ligne);

    }

    // ---------------------------------------------------------------------------------------------
    // sauvegarde position liste et radio

    function lis_save_liste(id) {

        const rows = document.querySelectorAll("tbody tr");

        rows.forEach((tr, index) => {

            localStorage.setItem("activeRow", id);
            localStorage.setItem("active_an", lis_retour_an());
            localStorage.setItem("active_lic", lis_retour_lic());
            localStorage.setItem("active_page", "listes.php");

        });
        lis_affiche_fiche(id);
    }

    // ---------------------------------------------------------------------------------------------
    // restauration position liste et radio

    async function lis_restore_liste() {

        // Restaurer la ligne


        const prov = localStorage.getItem("active_page");
        if (prov == "listes.php") {

            const an = await localStorage.getItem("active_an");
            switch (an) {
                case "tous":
                    document.getElementById('lis-rdtoutes').checked = true;
                    break;
                case "an":
                    document.getElementById('lis-rdannee').checked = true;
                    break;
                case "anavant":
                    document.getElementById('lis-rdannee-1').checked = true;
                    break;
            }

            const lic = await localStorage.getItem("active_lic");
            switch (lic) {
                case "tous":
                    document.getElementById('lis-rdtous').checked = true;
                    break;
                case "loisir":
                    document.getElementById('lis-rdloisir').checked = true;
                    break;
                case "club":
                    document.getElementById('lis-rdclub').checked = true;
                    break;
                case "annuelle":
                    document.getElementById('lis-rdannuelle').checked = true;
                    break;
                case "anetclub":
                    document.getElementById('lis-rdan_club').checked = true;
                    break;
            }
            lis_maj_datas(lis_retour_an(), lis_retour_lic());
            // const savedIndex = await (localStorage.getItem("activeRow"));   
            // const postablo = await document.getElementById('tr' + savedIndex); 
            // const rows = await document.querySelectorAll("tablo");

            // await postablo.scrollIntoView(true);

            // localStorage.removeItem("active_an");
            // localStorage.removeItem("active_lic");
            // localStorage.removeItem("active_page");
            // localStorage.removeItem("activeRow");

        }

    }

    // ---------------------------------------------------------------------------------------------
    // afficher fiche après clic + mémoriser page avant

    function lis_affiche_fiche(id) {

        window.location = "/includes/index.php?menu=1&id=" + id;

    }
</script>