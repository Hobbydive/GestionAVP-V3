<?php
if (session_id() === "") { session_start(); }

if (!defined('APP_ACCESS')) {
    header('Location: /includes/logout.php');
    exit;
}
?>
<script>

// --------------------------------------------------------------------------------------------
// initialisation des events depuis find_init.php

    function fin_init_events() { 

        const prenom = document.getElementById('fin-inputPrenom');
        if (prenom) prenom.onkeyup = () => search(prenom);

        const nom = document.getElementById('fin-inputNom');
        if (nom) nom.onkeyup = () => search(nom);

        const tel = document.getElementById('fin-inputTelephone');
        if (tel) tel.onkeyup = () => search(tel);

        const licence = document.getElementById('fin-inputLicence');
        if (licence) licence.onkeyup = () => search(licence);

        const btnfermer = document.getElementById('fin-fdfermer');
        if (btnfermer) btnfermer.onclick = () => {
            location.href = '../index.php?menu=0';
        }
       
    }

// --------------------------------------------------------------------------------------------
// recherche des fiches selon requête


let finRechercheSequence = 0;

async function search(form_element) {

    const myInput = form_element;
    if (!myInput) return;

    const valeur = myInput.value.trim();
    const sequence = ++finRechercheSequence;

    if (valeur.length <= 1) {
        remove_item_find();
        return;
    }

    let mySearch = valeur;
    let mychamp = '';

    switch (myInput.id) {

        case 'fin-inputPrenom':
            mychamp = 'fiprenom';
            break;

        case 'fin-inputNom':
            mychamp = 'finom';
            break;

        case 'fin-inputTelephone':
            mychamp = 'fitel1';
            break;

        case 'fin-inputLicence':
            mychamp = 'filicence';
            break;

        default:
            console.error("Champ de recherche inconnu :", myInput.id);
            return;
    }

    // Effacement des autres champs
    effaces_inputs(myInput.id);

    const tofind = {
        mysearch: mySearch,
        mychamp: mychamp
    };

    try {

        const response = await fetch('/apis/search.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-API-KEY': API_KEY
            },
            body: JSON.stringify(tofind)
        });

        if (!response.ok) {
            throw new Error(`Erreur HTTP : ${response.status}`);
        }

        const resultat = await response.json();

        console.log("Résultat recherche :", resultat);

        if (sequence !== finRechercheSequence) return;

        if (resultat.success === false) throw new Error(resultat.message || 'Recherche impossible.');

        if (Array.isArray(resultat.data) && resultat.data.length > 0) {
            majTable(resultat.data);
        } else {
            remove_item_find();
        }

    } catch (error) {
        if (sequence === finRechercheSequence) {
            remove_item_find();
            console.error("Erreur recherche :", error);
        }
    }
}


// --------------------------------------------------------------------------------------------
// vider la liste de fiches trouvées

    function remove_item_find() {
        
        var list = document.querySelectorAll("div");

        list.forEach(item => { 
            if (item.id.substring(0, 4) == "fiid")
                item.remove();
        });

    }

// --------------------------------------------------------------------------------------------
// remplir la liste des fiches trouvées

    function majTable(data) {

        if (!Array.isArray(data)) return;
        remove_item_find();

        const monTablo = document.getElementById("fin-monTablo");
        if (!monTablo) return;

        let topPosition = 10;
        data.forEach(item => {
            if (item.fiid === undefined || item.fiid === null) return;

            const ligne = document.createElement("div");
            ligne.className = "chklignesearch";
            ligne.id = "fiid" + String(item.fiid);
            ligne.style.position = "absolute";
            ligne.style.top = topPosition + "px";
            topPosition += 30;

            ligne.textContent = `${item.fiprenom ?? ''} ${item.finom ?? ''}`.trim();
            ligne.onclick = () => {
                location.href = "index.php?menu=1&id=" + encodeURIComponent(item.fiid);
            };
            monTablo.appendChild(ligne);
        });
    }

// --------------------------------------------------------------------------------------------
// 

    function effaces_inputs(input_actif) {
        document.querySelectorAll('input').forEach(inp => {
            if (inp.id !== input_actif) inp.value = '';
        });
    }

</script>