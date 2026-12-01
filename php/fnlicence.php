<?php


require_once  __DIR__ . "/../admin/config.php";
require_once  ROOT . "/php/fnglobales.php";

?>
<script>
    const API_KEY = <?php echo json_encode(API_KEY); ?>;
    const CSRF_TOKEN = <?php echo json_encode($_SESSION['csrf_token'] ?? ''); ?>;

    // --------------------------------------------------------------------------------------------
    // initialisation des datas du membre depuis licence_init.php

    async function lic_init_datasmembre() {

        const urlParams = new URLSearchParams(window.location.search);
        const id = urlParams.get('id');

        const titre = document.getElementById('lic-titrenom');
        const nolicence = document.getElementById('lic-numerodelicence');
        const typelicence = document.getElementById('lic-typelicence');

        try {

            const response = await fetch(
                `/apis/apimembres.php?type=fiche`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-API-KEY': API_KEY
                    },
                    body: JSON.stringify({
                        'action': 'GET',
                        'id': id
                    })
                }
            );

            if (!response.ok) {
                throw new Error(`Erreur HTTP ${response.status}`);
            }

            const data = await response.json();

            if (!data.success || !data.data) {
                throw new Error("Données membre absentes");
            }

            const membre = data.data;

            titre.textContent = membre.fiprenom + " " + membre.finom + ' - ';
            nolicence.value = membre.filicence;
            typelicence.value = membre.fitypelicence;

            const anneemembre = membre.finaissance.substring(0, 4);

            const annee = document.getElementById('lic-anneemembre');
            annee.value = anneemembre;

            await retour_typedemembre(anneemembre);
            await lic_init_dataslicence(anneemembre);

        } catch (error) {
            console.error('Erreur lors de la récupération des données du membre :', error);
        }
    }

    async function retour_typedemembre(annee) {

        const titre = document.getElementById('lic-titrenom');

        

        try {

            const response = await fetch(
                `/apis/apimembres.php?type=typemembre`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-API-KEY': API_KEY
                    },
                    body: JSON.stringify({
                        'action': 'GET',
                        'id': annee
                    })
                }
            );

            if (!response.ok) {
                throw new Error(`Erreur HTTP ${response.status}`);
            }

            const data = await response.json();

            if (!data.success || !data.data) {
                throw new Error("Données membre absentes");
            }

            // const membre = data.data;

            titre.textContent += data.data;

        } catch (error) {
            console.error('Erreur lors de la récupération du type de membre :', error);
        }
    }

    // --------------------------------------------------------------------------------------------
    // initialisation des datas du membre depuis licence_init.php

    async function lic_init_dataslicence(anneemembre) {

        const ffp = document.getElementById('lic-ffpvalue');
        const club = document.getElementById('lic-clubvalue');

        const mySearch = '../apis/apioutils.php?type=tarifs&ne=' + anneemembre;

        try {

            const response = await fetch(
                mySearch, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Accept': 'application/json',
                        'Content-Type': 'application/json',
                        'X-API-KEY': API_KEY
                    },
                    body: JSON.stringify({
                        'action': 'GET',
                        'ne': anneemembre
                    })
                }
            );

            if (!response.ok) {
                throw new Error(`Erreur HTTP ${response.status}`);
            }

            const data = await response.json();

            if (!data || data.success !== true || data.licence === undefined || data.club === undefined) {
                throw new Error("Réponse tarifs invalide ou données absentes");
            }

            ffp.value = data.licence;
            club.value = data.club;

            lic_init_events();

        } catch (error) {
            console.error('Erreur lors de la récupération des tarifs :', error);
        }
    }


    // --------------------------------------------------------------------------------------------
    // initialisation des datas du membre depuis licence_init.php

    async function lic_init_events() {

        const annee = document.getElementById('lic-anneemembre');
        const tabloLicence = document.getElementById('lic-tablolicence');
        tabloLicence.onload = function() {
            type_lic_change(); //annee.value);
        }

        const ffp = document.getElementById('lic-ffp');
        ffp.onkeyup = function() {
            calcule();
        }

        const club = document.getElementById('lic-club');
        club.onkeyup = function() {
            calcule();
        }

        const contribution = document.getElementById('lic-cv');
        contribution.onkeyup = function() {
            calcule();
        }

        document.getElementsByName('houf').forEach(item => {
            item.addEventListener('change', type_lic_change);
        });

        const btnvalider = document.getElementById('lic-btnvalider');

        btnvalider.onclick = async function(e) {
            e.preventDefault();
            e.stopPropagation();
            await valider();
        };

        const btnclose = document.getElementById('lic-closeBtn');
        btnclose.onclick = function() {
            closeLicence();
        }

        await select_typelicence();

        const today = new Date();
        const yyyy = today.getFullYear();
        const mm = String(today.getMonth() + 1).padStart(2, '0'); // mois
        const dd = String(today.getDate()).padStart(2, '0'); // jour


        document.getElementById('lic-licencedate').value = `${yyyy}-${mm}-${dd}`;

    }

    // --------------------------------------------------------------------------------------------
    // 

    async function type_lic_change() {

        var ffp = document.getElementById('lic-ffpvalue').value;
        var club = document.getElementById('lic-clubvalue').value;

        var radio = document.getElementsByName('houf');
        radio.forEach(item => {
            if (item.checked) {
                const mychoice = item.value;


                switch (mychoice) {
                    case 'annuelle':
                        document.getElementById('lic-ffp').value = ffp;
                        document.getElementById('lic-club').value = club;
                        break;
                    case 'loisir':
                        document.getElementById('lic-ffp').value = 0;
                        document.getElementById('lic-club').value = 0;
                        break;
                    case 'club':
                        document.getElementById('lic-ffp').value = 0;
                        document.getElementById('lic-club').value = club;
                        break;
                }
            }
        });
        calcule();
    }

    // --------------------------------------------------------------------------------------------
    // 

    function calcule() {

        const tarifFFP = Number(document.getElementById("lic-ffp").value || 0);
        const tarifCLUB = Number(document.getElementById("lic-club").value || 0);
        const tarifCV = Number(document.getElementById("lic-cv").value || 0);

        const total = tarifFFP + tarifCLUB + tarifCV;
        document.getElementById("lic-total").value = Number.isFinite(total) ? total : 0;
    }

    // --------------------------------------------------------------------------------------------
    // 


    async function valider() {

        const urlParams = new URLSearchParams(window.location.search);
        const thisid = urlParams.get('id');

        const numero_licence = document.getElementById("lic-numerodelicence").value;

        var lidate = document.getElementById("lic-licencedate").value;
        var litype = "";

        if (document.getElementById("lic-rdannuel").checked) litype = "A";
        if (document.getElementById("lic-rdclub").checked) litype = "C";
        if (document.getElementById("lic-rdloisir").checked) litype = "L";

        var ffp = document.getElementById("lic-ffp").value ?
            document.getElementById("lic-ffp").value :
            "0";

        var club = document.getElementById("lic-club").value ?
            document.getElementById("lic-club").value :
            "0";

        var cv = document.getElementById("lic-cv").value ?
            document.getElementById("lic-cv").value :
            "0";

        var paietype = "";

        if (document.getElementById("lic-rdespeces").checked) paietype = "espèces";
        if (document.getElementById("lic-rdcheque").checked) paietype = "chèque";
        if (document.getElementById("lic-rdvirement").checked) paietype = "virement";

        if (!thisid) {
            alert("Identifiant du membre absent.");
            return;
        }
        if (!lidate || !litype || !paietype) {
            alert("Veuillez vérifier la date, le type de licence et le mode de règlement.");
            return;
        }

        const montants = [ffp, club, cv];
        if (montants.some(v => v === "" || !Number.isFinite(Number(v)) || Number(v) < 0)) {
            alert("Les montants doivent être numériques et positifs ou nuls.");
            return;
        }

        const datas = {
            myid: thisid,
            lidate: lidate,
            litype: litype,
            ffp: ffp,
            club: club,
            cv: cv,
            reglement: paietype,
            numero_licence: numero_licence
        };

        try {

            const response = await fetch("/apis/apiactivites.php?type=licence", {
                method: "POST",
                credentials: "same-origin",
                headers: {
                    "Content-Type": "application/json",
                    "X-API-KEY": API_KEY,
                    "X-CSRF-TOKEN": CSRF_TOKEN
                },
                body: JSON.stringify({
                    action: "SET",
                    data: datas
                })
            });

            const texte = await response.text();
            let resultat;
            try {
                resultat = JSON.parse(texte);
            } catch {
                throw new Error("Réponse JSON invalide de l'API : " + texte);
            }
            console.log("Réponse API :", resultat);

            if (!response.ok || resultat.error || resultat.success === false) {
                throw new Error(resultat.error || resultat.message || "Erreur enregistrement licence");
            }

            console.log("Enregistrement réussi, préparation du reload");

            console.log("RELOAD PAGE PARENTE !");
            parent.location.reload();

        } catch (err) {

            console.error("Erreur enregistrement licence :", err);
            alert("Erreur lors de l'enregistrement : " + err.message);

        }
    }


    function closeLicence() {

        parent.fermerPopup()
        const url = new URL(window.location.href);
        url.searchParams.delete("popup");
        window.history.replaceState({}, "", url);

    }

    // --------------------------------------------------------------------------------------------
    // 



    // --------------------------------------------------------------------------------------------
    // 
    async function select_typelicence() {

        const typelicence = document.getElementById('lic-typelicence');
        switch (typelicence.value) {
            case 'annuelle':
                document.getElementById('lic-rdannuel').click();
                break;
            case 'club':
                document.getElementById('lic-rdclub').click();
                break;
            case 'loisir':
                document.getElementById('lic-rdloisir').click();
                break;
        }

    }
</script>