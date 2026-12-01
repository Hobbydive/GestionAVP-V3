<?php
require_once  ROOT . "/php/fnficheeleve.php";
require_once  ROOT . "/php/fnglobales.php";
require_once  ROOT . "/admin/config.php";
require_once ROOT . "/php/fngestion-photos.php";
?>
<script>
    // --------------------------------------------------------------------------------------------
    // 

    async function fic_init_selectniveaux() {

        const mySearch = "/apis/apiactivites.php?type=niveaux";
        const monSelect = document.getElementById('fic-cboNiveau');

        try {

            const response = await fetch(mySearch, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-API-KEY': API_KEY
                },
                body: JSON.stringify({
                    action: 'GET'
                })
            });

            const data = await response.json();

            if (Array.isArray(data)) {

                data.forEach(item => {

                    const option = document.createElement('option');
                    option.id = 'niv' + item.ninom;
                    option.myVar = item.ninom;
                    option.textContent = item.ninom;

                    monSelect.appendChild(option);

                });

            }

        } catch (error) {
            console.error("Erreur affichage élèves :", error);
        }
    }

    // --------------------------------------------------------------------------------------------
    // initialisation des events depuis fiche_init.php

    async function fic_init_events(id) {

        const type = (id == 0) ? 'NEW' : 'OLD';

        const nom = document.getElementById('fic-inputPrenom');
        nom.onfocusout = function() {
            upper(nom);
        }

        const prenom = document.getElementById('fic-inputNom');
        prenom.onfocusout = function() {
            upper(prenom);
        }

        const tel1 = document.getElementById('fic-inputTel1');
        tel1.onblur = function() {
            phoneleave(tel1);
        }

        const naissance = document.getElementById('fic-inputNaissance');
        naissance.onblur = function() {
            naissanceleave(naissance);
        }

        const chkecole = document.getElementById('fic-chkEcole');
        const btnecole = document.getElementById('fic-btnEcole');
        btnecole.onclick = function() {
            ecoleclick(id);
        }

        const btnclose = document.getElementById('fic-fifermer');
        btnclose.onclick = function() {
            closefiche();
        }

        const btndelphoto = document.getElementById('btndelphoto');
        btndelphoto.onclick = function() {
            effacerPhotoFTP(id);
        }

        // let idphoto = await glo_getCookie('delphoto');
        // if (idphoto != null) {
        //     delphoto(idphoto);
        //     document.cookie = 'delphoto=; path=/; expires=Thu, 01 Jan 1970 00:00:00 UTC';
        // }

        if (type == 'NEW') {

            const btnlicence = document.getElementById('fic-btnlicence');
            btnlicence.disabled = "disabled";

            btnecole.disabled = "disabled";

            const btnrecord = document.getElementById('fic-btnRecUpt');
            btnrecord.value = "Enregistrer";
            btnrecord.onclick = function() {
                fic_record_new();
            }

        }


        if (type == 'OLD') {

            const urlParams = new URLSearchParams(window.location.search);
            const id = urlParams.get('id');

            const btnrecord = document.getElementById('fic-btnRecUpt');
            btnrecord.onclick = function() {
                fic_btnupdate_active(btnrecord);
            }

            const photo = document.getElementById('fic-photo_membre');
            photo.onclick = function() {
                affiche_photo();
            }
            photo.style.cursor = 'pointer';

            photo.ondblclick = function() {
                modifie_photo();
            }

            const valideForm = document.getElementById('myfile');
            valideForm.onchange = function() {
                valide_fichier();
            }

            const btnlicence = document.getElementById('fic-btnlicence');
            btnlicence.onclick = function() {
                click_licence(id);
            }
            btnlicence.removeAttribute("disabled");

            fic_rempli_fiche(id);

        }
    }

    // --------------------------------------------------------------------------------------------
    // afficher 'Enregistrer' sur bouton et valider event pour update de la fiche

    function fic_btnupdate_active(btnrecord) {

        btnrecord.value = "Enregistrer";
        fic_fiche_OnOff(false);
        const urlParams = new URLSearchParams(window.location.search);
        const id = urlParams.get('id');
        btnrecord.onclick = function() {
            fic_record_update(id);
        }
        const photo = document.getElementById('fic-photo_membre');
        photo.onclick = function() {}
        photo.style.cursor = 'auto';

        const btnlicence = document.getElementById('fic-btnlicence');
        btnlicence.disabled = "disabled";

        const btnecole = document.getElementById('fic-btnEcole');
        btnecole.disabled = "disabled";
    }

    // --------------------------------------------------------------------------------------------
    // Fermer la fiche et retour à l'origine si localStorage active_page de provenance existe

    function closefiche() {

        const prov = localStorage.getItem("active_page");
        if (prov != null) {
            switch (prov) {
                case "listes.php":
                    window.location = "/includes/index.php?menu=3";
                    break;
                case "listeeleves.php":
                    window.location = "/includes/index.php?menu=0";
                    break;
                default:
                    window.location = "/includes/index.php?menu=0";
                    break;
            }
        } else {
            window.location = "/includes/index.php?menu=0";
        }

    }

    async function effacerPhotoFTP(id) {

        if (!confirm("Supprimer la photo ?")) {
            return;
        }

        const myApi = "/apis/apimembres.php?type=photo";

        try {

            const response = await fetch(myApi, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-API-KEY': API_KEY,
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({
                    action: 'DELETE',
                    id: id
                })
            });

            if (!response.ok) {
                throw new Error("Erreur HTTP : " + response.status);
            }

            const resultat = await response.json();

            if (!resultat.success) {
                alert(resultat.message || "Erreur suppression photo !");
                return;
            }

            // Laisser le temps à la requête de se terminer
            await new Promise(resolve => setTimeout(resolve, 300));

            location.reload();

        } catch (err) {

            console.error("Suppression photo :", err);
            alert("Erreur lors de la suppression de la photo");
        }
    }

    function modifie_photo() {
        document.getElementById('myfile').click();
    }

    function valide_fichier() {
        document.forms["fic-mon_formulaire"].submit();
    }



    // --------------------------------------------------------------------------------------------
    // afficher boîte de dialogue fichier

    function affiche_photo() {

        var fileselect = document.getElementById('myfile');
        fileselect.click();

    }


    // --------------------------------------------------------------------------------------------
    // mettre la première lettre en majuscule

    function upper(form_element) {
        var form_element_value = form_element.value;
        form_element.value = primsUPPER(form_element_value);
    }

    function primsUPPER(nom) {

        var prim = "";
        var nom_maj = "";

        if (nom != "") {
            prim = nom.substring(0, 1);
            nom_maj = prim.toUpperCase() + nom.substring(1, nom.length);
        }
        for (let n = 0; n < 4; n++) {
            if (nom_maj.indexOf("-") != -1) {
                var i = nom_maj.indexOf("-", i + 2);
                var debut = nom_maj.substring(0, i + 1);
                var maj = nom_maj.substring(i + 1, i + 2).toUpperCase();
                var suite = nom_maj.substring(i + 2, nom_maj.length);
                nom_maj = debut + maj + suite;
            }
        }

        for (let n = 0; n < 4; n++) {
            if (nom_maj.indexOf(" ") != -1) {
                var i = nom_maj.indexOf(" ", i + 2);
                var debut = nom_maj.substring(0, i + 1);
                var maj = nom_maj.substring(i + 1, i + 2).toUpperCase();
                var suite = nom_maj.substring(i + 2, nom_maj.length);
                nom_maj = debut + maj + suite;
            }
        }

        for (let n = 0; n < 4; n++) {
            if (nom_maj.indexOf("'") != -1) {
                var i = nom_maj.indexOf("'", i + 2);
                var debut = nom_maj.substring(0, i + 1);
                var maj = nom_maj.substring(i + 1, i + 2).toUpperCase();
                var suite = nom_maj.substring(i + 2, nom_maj.length);
                nom_maj = debut + maj + suite;
            }
        }

        return nom_maj;
    }

    // --------------------------------------------------------------------------------------------
    // mise en forme du numéro de téléphone

    function phoneleave(element) {
        var e = document.getElementById('fic-indicatif');

        var esp = String.fromCharCode(160);
        var esp2 = String.fromCharCode(32);
        var t = element.value;
        element.value = t.replaceAll(" ", "").replaceAll(esp, "").replaceAll(esp2, "");

        if (e.value == "+33") {
            if (element.value.length == 10) {
                var tel = element.value;
                element.value = tel.substr(0, 2) + " " + tel.substr(2, 2) + " " + tel.substr(4, 2) + " " +
                    tel.substr(6, 2) + " " + tel.substr(8, 2);
            } else {
                alert("Saisie téléphone érronée : 0123456789 sans espaces");
            }
        }

        if (e.value == "+41") {
            if (element.value.length == 10) {
                var tel = element.value;
                element.value = tel.substr(0, 3) + " " + tel.substr(3, 3) + " " + tel.substr(6, 2) + " " +
                    tel.substr(8, 2);
            } else {
                alert("Saisie téléphone érronée : 0123456789 sans espaces");
            }
        }

        if (e.value == "+32") {
            if (element.value.length == 10) {
                var tel = element.value;
                element.value = tel.substr(0, 4) + " " + tel.substr(4, 2) + " " +
                    tel.substr(6, 2) + " " + tel.substr(8, 2);
            } else {
                alert("Saisie téléphone érronée : 0123456789 sans espaces");
            }
        }
    }

    // --------------------------------------------------------------------------------------------
    // retour du numéro de téléphone avec indicatif

    function new_telephone() {

        var e = document.getElementById('fic-indicatif');
        var element = document.getElementById('fic-inputTel1');

        return e.value + "/" + element.value;

    }

    // --------------------------------------------------------------------------------------------
    // mise en forme de la date de naissance

    function naissanceleave(element) {
        var tiret = String.fromCharCode(45);
        element.value = element.value.replaceAll("/", "").replaceAll("-", "").replaceAll(tiret, "");
        if (element.value.length == 8) {
            var ne = element.value;
            element.value = ne.substr(0, 2) + "/" + ne.substr(2, 2) + "/" +
                ne.substr(4, 4);
        }
    }

    // --------------------------------------------------------------------------------------------
    // Remplissage de la fiche selon id du membre


    async function fic_rempli_fiche(id) {

        if (!id || !Number.isInteger(Number(id))) {
            console.error("ID fiche invalide :", id);
            return;
        }

        try {

            const response = await fetch(
                `/apis/apimembres.php?type=fiche`, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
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

            const item = await response.json();

            if (!item || !item.success || !item.data) {
                console.warn("Fiche introuvable :", item?.message);
                return;
            }

            const fiche = item.data;

            // ------------------------------------------------
            // Fonction utilitaire pour remplir un champ
            // ------------------------------------------------

            const setValue = (id, value) => {
                const element = document.getElementById(id);
                if (element) element.value = value ?? '';
            };

            const setChecked = (id, value) => {
                const element = document.getElementById(id);
                if (element) element.checked = Boolean(value);
            };

            // ------------------------------------------------
            // Identité et coordonnées
            // ------------------------------------------------

            const champs = {
                'fic-inputNom': fiche.finom,
                'fic-inputPrenom': fiche.fiprenom,
                'fic-inputCP': fiche.adcp,
                'fic-inputVille': fiche.adville,
                'fic-inputNo': fiche.adno,
                'fic-inputRue': fiche.adrue,
                'fic-inputCommune': fiche.adquartier,
                'fic-inputTel1': fiche.fitel1 ? format_tel(fiche.fitel1) : '',
                'fic-inputTel2': fiche.fitel2,
                'fic-inputEmail': fiche.ficourriel,
                'fic-inputLicence': fiche.filicence,
                'fic-inputNaissance': fiche.finaissance ?
                    formatDate(fiche.finaissance) : '',
                'fic-dtInscrit': fiche.fidebut
            };

            Object.entries(champs).forEach(([id, value]) => {
                setValue(id, value);
            });

            // ------------------------------------------------
            // Photo
            // ------------------------------------------------

            const photo = document.getElementById('fic-photo_membre');

            if (photo) {
                photo.src = fiche.fiphoto ?
                    SiteWeb + 'images/photos/' + fiche.fiphoto :
                    '';
            }

            // ------------------------------------------------
            // Type de licence
            // ------------------------------------------------

            const licence = document.getElementById('fic-typeLce');

            if (licence) {
                const types = ['annuelle', 'loisir', 'club'];
                licence.selectedIndex = types.indexOf(fiche.fitypelicence);
            }

            // ------------------------------------------------
            // Genre
            // ------------------------------------------------

            setChecked('fic-inputLicenceM', fiche.figenre === 'M');
            setChecked('fic-inputLicenceF', fiche.figenre === 'F');

            // ------------------------------------------------
            // Indicatif téléphonique
            // ------------------------------------------------

            const indic = document.getElementById('fic-indicatif');

            if (indic && fiche.fitel1) {

                const indicatifs = ['+33', '+41', '+32'];
                const valeur = format_indicatif(fiche.fitel1);

                indic.selectedIndex = indicatifs.indexOf(valeur);
            }

            // ------------------------------------------------
            // Adresse ID (champ caché)
            // ------------------------------------------------

            const body = document.getElementById('body_fiche');

            if (body) {

                let label = document.getElementById('label_adid');

                if (!label) {
                    label = document.createElement('label');
                    label.id = 'label_adid';
                    label.style.display = 'none';
                    body.appendChild(label);
                }

                label.textContent = fiche.adid ?? '';
            }

            // ------------------------------------------------
            // École
            // ------------------------------------------------

            setChecked('fic-chkEcole', Number(fiche.fiecole) === 1);

            const btnEcole = document.getElementById('fic-btnEcole');

            if (btnEcole) {
                btnEcole.disabled = Number(fiche.fiecole) !== 1;
            }

            // ------------------------------------------------
            // Année de licence
            // ------------------------------------------------

            const btnLicence = document.getElementById('fic-btnlicence');

            if (btnLicence) {

                const annee = Number(fiche.liannee);

                btnLicence.disabled = annee > 0 && annee === Number(annee_licence());

                if (btnLicence.disabled) {
                    btnLicence.textContent = String(annee);
                    btnLicence.style.zIndex = 30;
                }
            }

            // ------------------------------------------------
            // Niveau
            // ------------------------------------------------

            const niveau = document.getElementById('fic-cboNiveau');

            if (niveau) {

                const option = Array.from(niveau.options).find(
                    opt => opt.textContent.trim() === fiche.finiveau
                );

                if (option) {
                    niveau.value = option.value;
                }
            }

            // ------------------------------------------------
            // Affichage de la fiche
            // ------------------------------------------------

            fic_fiche_OnOff(true);

        } catch (error) {

            console.error("Erreur chargement fiche :", error);

        }
    }



    // --------------------------------------------------------------------------------------------
    // formater 

    function format_indicatif(phone) {

        var indtel = phone.split('/');
        var ind = indtel[0];
        var tel = indtel[1];

        return ind;
    }

    function format_tel(phone) {

        var indtel = phone.split('/');
        var ind = indtel[0];
        var tel = indtel[1];

        return tel;
    }

    function formatDate(dateStr) {
        const [yyyy, mm, dd] = dateStr.split("-");
        return `${dd}/${mm}/${yyyy}`;
    }

    // --------------------------------------------------------------------------------------------
    // Retour année de licence

    function annee_licence() {
        let date1 = new Date();
        let mois = date1.getMonth();

        let an = date1.getFullYear();
        if (mois == 11) an++;

        return an;
    }

    // --------------------------------------------------------------------------------------------
    // Fixer tous les champs de la fiche modifiable ou pas

    function fic_fiche_OnOff(true_false) {

        var valeur = true_false;

        if (valeur) {

            document.getElementById('fic-inputNom').disabled = "disabled";
            document.getElementById('fic-inputPrenom').disabled = "disabled";
            document.getElementById('fic-inputCP').disabled = "disabled";
            document.getElementById('fic-inputVille').disabled = "disabled";
            document.getElementById('fic-inputNo').disabled = "disabled";
            document.getElementById('fic-inputRue').disabled = "disabled";
            document.getElementById('fic-inputCommune').disabled = "disabled";
            document.getElementById('fic-inputTel1').disabled = "disabled";
            document.getElementById('fic-indicatif').disabled = "disabled";
            document.getElementById('fic-inputTel2').disabled = "disabled";
            document.getElementById('fic-inputEmail').disabled = "disabled";
            document.getElementById('fic-typeLce').disabled = "disabled";
            document.getElementById('fic-inputLicenceM').disabled = "disabled";
            document.getElementById('fic-inputLicenceF').disabled = "disabled";
            document.getElementById('fic-inputLicence').disabled = "disabled";
            document.getElementById('fic-inputNaissance').disabled = "disabled";
            document.getElementById('fic-cboNiveau').disabled = "disabled";
            document.getElementById('fic-dtInscrit').disabled = "disabled";
            //document.getElementById('fic-fifermer').disabled = "disabled";
            document.getElementById('adresse').disabled = "disabled";
            document.getElementById('fic-chkEcole').disabled = "disabled";
            document.getElementById('fic-photo_membre').disabled = "disabled";

        } else {

            document.getElementById('fic-inputNom').removeAttribute("disabled");
            document.getElementById('fic-inputPrenom').removeAttribute("disabled");
            document.getElementById('fic-inputCP').removeAttribute("disabled");
            document.getElementById('fic-inputVille').removeAttribute("disabled");
            document.getElementById('fic-inputNo').removeAttribute("disabled");
            document.getElementById('fic-inputRue').removeAttribute("disabled");
            document.getElementById('fic-inputCommune').removeAttribute("disabled");
            document.getElementById('fic-inputTel1').removeAttribute("disabled");
            document.getElementById('fic-indicatif').removeAttribute("disabled");
            document.getElementById('fic-inputTel2').removeAttribute("disabled");
            document.getElementById('fic-inputEmail').removeAttribute("disabled");
            document.getElementById('fic-typeLce').removeAttribute("disabled");
            document.getElementById('fic-inputLicenceM').removeAttribute("disabled");
            document.getElementById('fic-inputLicenceF').removeAttribute("disabled");
            document.getElementById('fic-inputNaissance').removeAttribute("disabled");
            document.getElementById('fic-inputLicence').removeAttribute("disabled");
            document.getElementById('fic-cboNiveau').removeAttribute("disabled");
            document.getElementById('fic-dtInscrit').removeAttribute("disabled");
            //document.getElementById('fic-fifermer').removeAttribute("disabled");
            document.getElementById('adresse').removeAttribute("disabled");
            document.getElementById('fic-chkEcole').removeAttribute("disabled");
            document.getElementById('fic-photo_membre').removeAttribute("disabled");
        }

    }

    // ------------------------------------------------------------------------------------------
    // appui sur bouton licence et affichage fiche + licence

    function click_licence(id) {

        ouvrirPopup('/includes/licence.php?id=' + id)

    }

    // -----------------------------------------------------------------------------------------------
    // 

    // Rafraîchir uniquement le niveau du membre après fermeture de la fiche élève
    async function actualiserNiveauMembre(id) {
        try {
            const response = await fetch('/apis/apimembres.php?type=fiche', {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-API-KEY': API_KEY
                },
                body: JSON.stringify({ action: 'GET', id: id })
            });

            if (!response.ok) throw new Error('Erreur HTTP ' + response.status);
            const resultat = await response.json();
            if (!resultat?.success || !resultat?.data) {
                throw new Error(resultat?.message || 'Données membre indisponibles');
            }

            const selectNiveau = document.getElementById('fic-cboNiveau');
            if (!selectNiveau) return;

            const niveauMembre = resultat.data.finiveau;
            const option = Array.from(selectNiveau.options).find(opt =>
                opt.textContent.trim() === String(niveauMembre ?? '').trim()
            );
            if (option) selectNiveau.value = option.value;
            else console.warn('Niveau membre non trouvé dans la liste :', niveauMembre);

        } catch (error) {
            console.error('Actualisation du niveau membre :', error);
        }
    }

    function ecoleclick(id) {
        ouvrirPopup('/includes/ficheeleve.php?id=' + id, async () => {
            await actualiserNiveauMembre(id);
        });
    }


    ///////////////////////////////////////////////////////////////////////////////////////////////
    // ------------------------------------------------------------------------------------------//
    //                          Enregistrement d'un nouveau membre                               //
    // ------------------------------------------------------------------------------------------//
    ///////////////////////////////////////////////////////////////////////////////////////////////

    async function fic_record_new() {

        select = document.getElementById('fic-typeLce');
        choice = select.selectedIndex;
        const fitypelicence = select.options[choice].value;

        const finom = document.getElementById('fic-inputNom').value;
        const fiprenom = document.getElementById('fic-inputPrenom').value;

        var figenre = "";
        if (document.getElementById('fic-inputLicenceM').checked != false || document.getElementById('fic-inputLicenceF').checked != false) {
            if (document.getElementById('fic-inputLicenceM').checked == true) {
                figenre = "M";
            } else {
                figenre = "F";
            }
        }
        const cp = document.getElementById('fic-inputCP').value ?? null;
        const ville = document.getElementById('fic-inputVille').value ?? null;
        const no = document.getElementById('fic-inputNo').value ?? null;
        const rue = document.getElementById('fic-inputRue').value ?? null;
        const oldcity = document.getElementById('fic-inputCommune').value ?? null;
        const fitel1 = new_telephone(); //document.getElementById('fic-inputTel1').value;
        const fitel2 = document.getElementById('fic-inputTel2').value ?? null;
        const ficourriel = document.getElementById('fic-inputEmail').value ?? null;
        var split_date = document.getElementById('fic-inputNaissance').value.split("/") ?? null;
        const finaissance = (split_date[2] + "-" + split_date[1] + "-" + split_date[0]);

        const filicence = document.getElementById('fic-inputLicence').value ?? '';

        var chkecole = document.getElementById('fic-chkEcole').checked;
        var ecole = '0';
        if (chkecole) ecole = '1';

        var select = document.getElementById('fic-cboNiveau');
        choice = select.selectedIndex;
        var finiveau = select.options[choice].value;

        const fidebut = document.getElementById('fic-dtInscrit').value;

        const datafiche = {
            fitypelicence: fitypelicence,
            finom: finom,
            fiprenom: fiprenom,
            figenre: figenre,
            cp: cp,
            ville: ville,
            no: no,
            rue: rue,
            oldcity: oldcity,
            fitel1: fitel1,
            fitel2: fitel2,
            ficourriel: ficourriel,
            finaissance: finaissance,
            filicence: filicence,
            fiphoto: '',
            fimembre: 1,
            ficlub: 1,
            ecole: ecole,
            finiveau: finiveau,
            fidebut: fidebut
        };

        // Contrôle des données avant envoi
        if (!datafiche.fitypelicence) {
            alert("Veuillez sélectionner un type de licence !");
            return;
        }

        if (!datafiche.finom.trim() || datafiche.finom === "") {
            alert("Veuillez saisir le nom du membre !");
            return;
        }

        if (!datafiche.fiprenom.trim() || datafiche.fiprenom === "") {
            alert("Veuillez saisir le prénom du membre !");
            return;
        }

        if (!datafiche.figenre) {
            alert("Veuillez sélectionner le genre !");
            return;
        }

        if (!datafiche.cp.trim() || datafiche.cp === "") {
            alert("Veuillez saisir le code postal !");
            return;
        }

        if (!datafiche.ville.trim() || datafiche.ville === "") {
            alert("Veuillez saisir la ville !");
            return;
        }

        if (!datafiche.rue.trim() || datafiche.rue === "") {
            alert("Veuillez saisir l'adresse !");
            return;
        }

        // if (!split_date || split_date.length !== 3 || split_date[0] === "" || split_date[1] === "" || split_date[2] === "") {
        //     alert("Veuillez saisir la date de naissance !");
        //     return;
        // }

        if (!datafiche.finiveau) {
            alert("Veuillez sélectionner le niveau !");
            return;
        }

        if (!datafiche.fidebut) {
            alert("Veuillez saisir la date de début de membre !");
            return;
        }

        // Toutes les vérifications sont OK
        // Envoi à l'API ici

        const myApi = "/apis/apimembres.php?type=fiche";
        try {
            const response = await fetch(myApi, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-API-KEY': API_KEY,
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({
                    'datas': datafiche,
                    'action': 'SET'
                })
            });

            const resultat = await response.json();
            console.log("Réponse API :", resultat);

            if (!response.ok || !resultat.success) {
                alert(resultat.message || "Erreur lors de l'enregistrement du membre.");
                return;
            }

            alert(resultat.message || "Membre enregistré.");
            location.href = "/includes/index.php?menu=1&id=" + resultat.id;

        } catch (error) {
            console.error("Erreur enregistrement membre :", error);
            alert("Impossible d'enregistrer le membre. Vérifiez la connexion et réessayez.");
        }
    }

    async function fic_record_update(id) { // modifier la fiche

        select = document.getElementById('fic-typeLce');
        choice = select.selectedIndex;
        const fitypelicence = select.options[choice].value;

        const finom = document.getElementById('fic-inputNom').value;
        const fiprenom = document.getElementById('fic-inputPrenom').value;

        var figenre = "";
        if (document.getElementById('fic-inputLicenceM').checked != false || document.getElementById('fic-inputLicenceF').checked != false) {
            if (document.getElementById('fic-inputLicenceM').checked == true) {
                figenre = "M";
            } else {
                figenre = "F";
            }
        }
        const cp = document.getElementById('fic-inputCP').value;
        const ville = document.getElementById('fic-inputVille').value;
        const no = document.getElementById('fic-inputNo').value;
        const rue = document.getElementById('fic-inputRue').value;
        const oldcity = document.getElementById('fic-inputCommune').value;
        const fitel1 = new_telephone(); //document.getElementById('fic-inputTel1').value;
        const fitel2 = document.getElementById('fic-inputTel2').value;
        const ficourriel = document.getElementById('fic-inputEmail').value;
        var split_date = document.getElementById('fic-inputNaissance').value.split("/");
        const finaissance = split_date[2] + "-" + split_date[1] + "-" + split_date[0];

        const filicence = document.getElementById('fic-inputLicence').value;

        var chkecole = document.getElementById('fic-chkEcole').checked;
        var ecole = '0';
        if (chkecole) ecole = '1';

        var select = document.getElementById('fic-cboNiveau');
        choice = select.selectedIndex;
        var finiveau = select.options[choice].value;

        const fidebut = document.getElementById('fic-dtInscrit').value;

        const adid = document.getElementById('label_adid').textContent;

        const urlParams = new URLSearchParams(window.location.search);
        const fiid = urlParams.get('id');

        const btnrecupt = document.getElementById('fic-btnRecUpt');
        btnrecupt.value = "Modifier";

        const updatefiche = {
            fitypelicence: fitypelicence,
            finom: finom,
            fiprenom: fiprenom,
            figenre: figenre,
            cp: cp,
            ville: ville,
            no: no,
            rue: rue,
            oldcity: oldcity,
            fitel1: fitel1,
            fitel2: fitel2,
            ficourriel: ficourriel,
            finaissance: finaissance,
            filicence: filicence,
            ecole: ecole,
            finiveau: finiveau,
            fidebut: fidebut,
            fiid: fiid,
            adid: adid
        }

        const mySearch = "/apis/apimembres.php?type=fiche";

        try {
            const response = await fetch(mySearch, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-API-KEY': API_KEY,
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({
                    'action': 'UPDATE',
                    'data': updatefiche
                })
            });

            const resultat = await response.json();
            console.log("Réponse API UPDATE :", resultat);

            if (!response.ok || !resultat.success) {
                alert(resultat.message || "La mise à jour a échoué.");
                return;
            }

            if (confirm(resultat.message || "Fiche mise à jour avec succès. Recharger la fiche ?")) {
                location.reload();
            }

        } catch (error) {
            console.error("Erreur mise à jour fiche :", error);
            alert("Erreur lors de la mise à jour de la fiche.");
        }

    }

    function pageeleve() {

        const contenu = document.getElementById('contenu');

        const cadrediv = document.createElement('div');
        cadrediv.className = "cadreEleve";
        cadrediv.id = "cadreEleve";

        const lbtypeeleve = document.createElement('label');
        lbtypeeleve.id = "fel-typedeleve";
        lbtypeeleve.style = 'display:none';

        //<!-- nom de l'élève -->
        const nomeleve = document.createElement('label');
        nomeleve.id = "fel-nomeleve";
        nomeleve.className = "labelnomeleve";

        //<!-- numéro de licence  -->
        const lblicence = document.createElement('label');
        lblicence.className = "labelnolicence";
        lblicence.textContent = "Numéro de licence";
        const inputlicence = document.createElement('input');
        inputlicence.type = 'text';
        inputlicence.className = "inputnolicence";
        inputlicence.id = "fel-numerodelicence";

        //<!-- date de début de formation -->
        const lbdebut = document.createElement('label');
        lbdebut.className = "labeldatedebut";
        lbdebut.textContent = "Date de début de formation";
        const inputdtdebut = document.createElement('input');
        inputdtdebut.type = 'date';
        inputdtdebut.className = "inputdatedebut";
        inputdtdebut.id = "fel-datedebut";

        //<!-- Qualification  -->
        const lbqualif = document.createElement('label');
        lbqualif.className = "labelniveauactuel";
        lbqualif.textContent = "Qualification";
        const selectq = document.createElement('select');
        selectq.className = "inputniveauactuel";
        selectq.id = "fel-niveauactuel";

        //<!-- niveau visé  -->
        const lbnivv = document.createElement('label');
        lbnivv.className = "labelniveauvise";
        lbnivv.textContent = "Niveau visé";
        const selectnv = document.createElement('select');
        selectnv.className = "inputniveauvise";
        selectnv.id = "fel-niveauvise";

        //<!-- date obtention -->
        const lbdtobt = document.createElement('label');
        lbdtobt.className = "labeldateobtention";
        lbdtobt.textContent = "Date d'obtention";
        lbdtobt.htmlFor = "chkdateobtention";
        const inputchkdtobt = document.createElement('input');
        inputchkdtobt.type = 'checkbox';
        inputchkdtobt.className = "chkdateobtention";
        inputchkdtobt.id = "fel-chkdateobtention";
        const inputdtobt = document.createElement('input');
        inputdtobt.type = 'date';
        inputdtobt.className = "inputdateobtention";
        inputdtobt.id = "fel-dateobtention";

        // <!-- abandon formation -->
        const lbabandon = document.createElement('label');
        lbabandon.className = "labelabandon";
        lbabandon.textContent = "Abandon de la formation";
        lbabandon.htmlFor = "chkabandon";
        const inputchkabandon = document.createElement('input');
        inputchkabandon.type = 'checkbox';
        inputchkabandon.className = "chkabandon";
        inputchkabandon.id = "fel-chkabandon";

        // <!-- nombre de vols -->
        const lbnbvols = document.createElement('label');
        lbnbvols.className = "labelnbvols";
        lbnbvols.textContent = "Nombre de vol : ";
        lbnbvols.id = "fel-labelnbvols";

        contenu.appendChild(cadrediv);
        cadrediv.appendChild(lbtypeeleve);
        cadrediv.appendChild(nomeleve);
        cadrediv.appendChild(lbtypeeleve);
        cadrediv.appendChild(lblicence);
        cadrediv.appendChild(inputlicence);
        cadrediv.appendChild(lbdebut);
        cadrediv.appendChild(inputdtdebut);
        cadrediv.appendChild(lbqualif);
        cadrediv.appendChild(selectq);
        cadrediv.appendChild(lbnivv);
        cadrediv.appendChild(selectnv);
        cadrediv.appendChild(lbdtobt);
        cadrediv.appendChild(inputchkdtobt);
        cadrediv.appendChild(inputdtobt);
        cadrediv.appendChild(lbabandon);
        cadrediv.appendChild(inputchkabandon);
        cadrediv.appendChild(lbnbvols);

        // tableau des vols
        const sp1 = document.createElement('span');
        sp1.className = "Entdatevol";
        sp1.textContent = "Date";
        const sp2 = document.createElement('span');
        sp2.className = "Entnbvols";
        sp2.textContent = "Nb vols";
        const sp3 = document.createElement('span');
        sp3.className = "Enttype";
        sp3.textContent = "";

        cadrediv.appendChild(sp1);
        cadrediv.appendChild(sp2);
        cadrediv.appendChild(sp3);

        //  <!-- Tableau des vols -->
        const divtablo = document.createElement('div');
        divtablo.className = "TabloVolsEleve";
        const tb = document.createElement('table');
        const th = document.createElement('thead');
        const tr = document.createElement('tr');
        const tbody = document.createElement('tbody');
        tbody.id = "fel-TabloVols";

        cadrediv.appendChild(divtablo);
        divtablo.appendChild(tb);
        tb.appendChild(th)
        th.appendChild(tr);
        tb.appendChild(tbody);

        // <!-- boutons de bas de page -->
        const btnetape = document.createElement('button');
        btnetape.id = "fel-btnValiderEtape";
        btnetape.className = "btnValiderEtape button";
        btnetape.textContent = "Valider une étape de formation";
        const btnvalider = document.createElement('button');
        btnvalider.id = "fel-btnValider";
        btnvalider.className = "btnValider button";
        btnvalider.textContent = "Valider";
        const btnclose = document.createElement('button');
        btnclose.id = "fel-btnClose";
        btnclose.className = "btnclose button";
        btnclose.textContent = "Fermer";

        cadrediv.appendChild(btnetape);
        cadrediv.appendChild(btnvalider);
        cadrediv.appendChild(btnclose);

        fel_init_controls();
        fel_init_events();


    }
</script>