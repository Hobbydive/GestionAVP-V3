<?php
require_once ROOT . "/php/fnglobales.php";
require_once ROOT . "/admin/config.php";

?>
<script>
    const API_KEY = <?php echo json_encode(API_KEY); ?>;

    let fel_validation_en_cours = false;

    function fel_get_id() {
        return new URLSearchParams(window.location.search).get('id');
    }

    function fel_date_locale() {
        const maintenant = new Date();
        const decalage = maintenant.getTimezoneOffset() * 60000;
        return new Date(maintenant.getTime() - decalage).toISOString().slice(0, 10);
    }

    async function fel_fetch_json(url, options = {}) {
        const response = await fetch(url, options);
        let data;
        try {
            data = await response.json();
        } catch (e) {
            throw new Error(`Réponse serveur non JSON (HTTP ${response.status})`);
        }
        if (!response.ok) {
            throw new Error(data?.message || data?.error || `Erreur HTTP ${response.status}`);
        }
        return data;
    }

    async function fel_init_controls() {
        const id = fel_get_id();
        try {
            await fel_init_niveaux();
            await fel_data_eleve(id);
            await fel_affiche_vols_eleve(id);
        } catch (error) {
            console.error('Initialisation de la fiche élève :', error);
            alert("Impossible de charger complètement la fiche élève. Consulte la console pour le détail.");
        }
    }

    function fel_init_events() {
        const btnclose = document.getElementById('fel-btnClose');
        if (btnclose) btnclose.onclick = function() {
            if (typeof parent.fermerPopup === 'function') parent.fermerPopup();
            const url = new URL(window.location.href);
            url.searchParams.delete('popup');
            window.history.replaceState({}, '', url);
        };

        const btnetape = document.getElementById('fel-btnValiderEtape');
        if (btnetape) btnetape.onclick = () => fel_valider_etape();

        const btnvalid = document.getElementById('fel-btnValider');
        if (btnvalid) btnvalid.onclick = async function(e) {
            e.preventDefault();
            e.stopPropagation();
            await fel_valider_fiche();
        };

        const select = document.getElementById('fel-niveauactuel');
        const niveauafter = document.getElementById('fel-niveauvise');

        if (select && niveauafter) {
            select.onchange = function() {
                if (select.selectedIndex >= 0) {
                    fel_selectionner_niveau(select.options[select.selectedIndex].text, true);
                }
            };
        }
    }

    async function fel_init_niveaux() {
        const url = '/apis/apiactivites.php?type=niveaux';
        const data = await fel_fetch_json(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-API-KEY': API_KEY
            },
            body: JSON.stringify({
                action: 'GET'
            })
        });
        if (!Array.isArray(data)) throw new Error('Format inattendu pour la liste des niveaux');

        const actuel = document.getElementById('fel-niveauactuel');
        const vise = document.getElementById('fel-niveauvise');
        if (!actuel || !vise) throw new Error('Sélecteurs de niveaux introuvables');

        actuel.innerHTML = '';
        vise.innerHTML = '';
        data.forEach((item, i) => {
            const opt1 = document.createElement('option');
            opt1.textContent = item.ninom;
            opt1.value = item.ninom;
            opt1.id = 'optniv' + i;
            actuel.appendChild(opt1);

            const opt2 = document.createElement('option');
            opt2.textContent = item.ninom;
            opt2.value = item.ninom;
            opt2.id = 'optvis' + i;
            vise.appendChild(opt2);
        });
    }

    function disabled_control_fnew() {
        ['fel-chkdateobtention', 'fel-dateobtention', 'fel-chkabandon', 'fel-btnValiderEtape'].forEach(id => {
            const el = document.getElementById(id);
            if (el) el.disabled = true;
        });
    }

    async function fel_data_eleve(id) {
        const typeeleve = document.getElementById('fel-typedeleve');
        if (!typeeleve) throw new Error('Indicateur NEW/OLD introuvable');
        if (!id || id === '0') throw new Error('Identifiant élève manquant');

        const data = await fel_fetch_json('../apis/apiactivites.php?type=ecole', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-API-KEY': API_KEY
            },
            body: JSON.stringify({
                action: 'GET',
                id: id
            })
        });

        if (!Array.isArray(data)) throw new Error('Format inattendu pour la fiche école');
        if (data.length === 0) {
            typeeleve.textContent = 'NEW';
            disabled_control_fnew();
            await new_eleve(id);
        } else {
            typeeleve.textContent = 'OLD';
            fiche_eleve(data);
        }
    }

    async function new_eleve(id) {
        const data = await fel_fetch_json('../apis/apimembres.php?type=fiche', {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-API-KEY': API_KEY
            },
            body: JSON.stringify({
                action: 'GET',
                id: id
            })
        });
        const membre = data?.data;
        if (!data?.success || !membre) throw new Error('Données membre absentes');

        document.getElementById('fel-nomeleve').textContent = `${membre.fiprenom || ''} ${membre.finom || ''} ( fiche à enregistrer )`;
        document.getElementById('fel-numerodelicence').value = membre.filicence || '';
        document.getElementById('fel-datedebut').value = fel_date_locale();
        fel_selectionner_niveau(membre.finiveau, true);
    }

    function fel_selectionner_niveau(nomNiveau, niveauSuivant) {
        const actuel = document.getElementById('fel-niveauactuel');
        const vise = document.getElementById('fel-niveauvise');
        let index = -1;
        for (let i = 0; i < actuel.options.length; i++) {
            if (actuel.options[i].text === nomNiveau) {
                index = i;
                break;
            }
        }
        if (index < 0) return;
        actuel.selectedIndex = index;
        const indexVise = niveauSuivant ? Math.min(index + 1, vise.options.length - 1) : index;
        if (indexVise >= 0) vise.selectedIndex = indexVise;
    }

    function fiche_eleve(data) {
        if (!Array.isArray(data) || !data.length) return;
        const item = data[0];
        document.getElementById('fel-nomeleve').textContent = `${item.fiprenom || ''} ${item.finom || ''}`;
        document.getElementById('fel-numerodelicence').value = item.filicence || '';
        document.getElementById('fel-datedebut').value = item.eldebut || '';
        fel_selectionner_niveau(item.finiveau, true);
    }

    async function fel_affiche_vols_eleve(id) {
        if (!id || id === '0') return;
        const data = await fel_fetch_json('../apis/apiactivites.php?type=volseleve', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-API-KEY': API_KEY
            },
            body: JSON.stringify({
                action: 'GET',
                id: id
            })
        });
        if (!Array.isArray(data)) throw new Error('Format inattendu pour les vols élève');
        listevolseleve(data);
    }

    function listevolseleve(data) {
        document.querySelectorAll('[id^="trfel"]').forEach(row => row.remove());
        let total = 0;
        const tablo = document.getElementById('fel-TabloVols');
        if (!tablo) return;
        data.forEach(item => {
            const tr = document.createElement('tr');
            tr.className = 'lse-ligne';
            tr.id = 'trfel' + item.fiid;
            tr.style.color = 'black';
            const td1 = document.createElement('td');
            td1.textContent = jsdateenfrancais(item.vodate);
            td1.style.width = '250px';
            const td2 = document.createElement('td');
            td2.textContent = item.vonbvols;
            tr.append(td1, td2);
            tablo.appendChild(tr);
            const nombre = parseInt(item.vonbvols, 10);
            if (Number.isFinite(nombre)) total += nombre;
        });
        const label = document.getElementById('fel-labelnbvols');
        if (label) label.textContent = total === 0 ? 'Pas encore de vol école.' : 'Nombre de vols école : ' + total;
    }

    function fel_donnees_formulaire() {
        const id = fel_get_id();
        const nivvise = document.getElementById('fel-niveauvise');
        const nivact = document.getElementById('fel-niveauactuel');
        if (!id || !nivvise?.options.length || !nivact?.options.length) throw new Error('Fiche ou niveaux incomplets');
        return {
            id: id,
            datedebut: document.getElementById('fel-datedebut').value,
            nivvise: nivvise.options[nivvise.selectedIndex].text,
            fini: document.getElementById('fel-chkdateobtention').checked,
            dateobt: document.getElementById('fel-dateobtention').value,
            chkabandon: document.getElementById('fel-chkabandon').checked,
            nivact: nivact.options[nivact.selectedIndex].text
        };
    }

    async function fel_post_action(url, payload) {
        const headers = {
            'Content-Type': 'application/json',
            'X-API-KEY': API_KEY
        };
        if (typeof CSRF_TOKEN !== 'undefined' && CSRF_TOKEN) headers['X-CSRF-TOKEN'] = CSRF_TOKEN;
        return fel_fetch_json(url, {
            method: 'POST',
            headers,
            body: JSON.stringify(payload)
        });
    }

    async function fel_valider_fiche() {
        if (fel_validation_en_cours) return;
        fel_validation_en_cours = true;
        const btn = document.getElementById('fel-btnValider');
        if (btn) btn.disabled = true;
        try {
            const eleve = fel_donnees_formulaire();
            const type = document.getElementById('fel-typedeleve')?.textContent.trim();
            if (type === 'NEW') {
                const resultat = await fel_post_action('/apis/apiactivites.php?type=eleve', {
                    data: eleve,
                    action: 'SET'
                });
                if (resultat?.success === false) throw new Error(resultat.message || 'Enregistrement refusé');
                alert('Nouvel élève enregistré.');
                parent.location.reload();
                return;
            }
            if (type === 'OLD') {
                if (eleve.fini && eleve.dateobt) {
                    const resultat = await fel_post_action('/apis/apiactivites.php?type=brevet', {
                        data: {
                            id: eleve.id,
                            datedebut: eleve.datedebut,
                            nivvise: eleve.nivvise,
                            dateobt: eleve.dateobt
                        },
                        action: 'SET'
                    });
                    if (resultat?.success === false) throw new Error(resultat.message || 'Enregistrement du brevet refusé');
                    alert('Félicitations : nouveau brevet enregistré et bons vols à venir !');
                    parent.location.reload();
                    return;
                }
                if (eleve.chkabandon) {
                    const resultat = await fel_post_action('/apis/apiactivites.php?type=abandon', {
                        data: eleve,
                        action: 'SET'
                    });
                    if (resultat?.success === false) throw new Error(resultat.message || 'Enregistrement de l’abandon refusé');
                    alert("Dommage, c'est noté !");
                    parent.location.reload();
                    return;
                }
                alert('Aucune action à enregistrer. Pour valider un brevet, renseigne la date d’obtention.');
            } else {
                throw new Error('Type de fiche inconnu');
            }
        } catch (error) {
            console.error('Validation fiche élève :', error);
            alert('Erreur lors de la validation : ' + error.message);
        } finally {
            fel_validation_en_cours = false;
            if (btn) btn.disabled = false;
        }
    }

    async function fel_valider_etape() {
        if (fel_validation_en_cours) return;
        fel_validation_en_cours = true;
        const btn = document.getElementById('fel-btnValiderEtape');
        if (btn) btn.disabled = true;
        try {
            const etape = fel_donnees_formulaire();
            if (!etape.fini || !etape.dateobt) {
                alert('Coche la validation du brevet et renseigne la date d’obtention.');
                return;
            }
            const resultat = await fel_post_action('/apis/apiactivites.php?type=newetape', {
                action: 'SET',
                data: etape
            });
            if (resultat?.success === false) throw new Error(resultat.message || 'Validation de l’étape refusée');

            // Actualisation des niveaux
            fel_selectionner_niveau(etape.nivvise, true);

            // Réinitialisation de la validation du brevet
            document.getElementById('fel-chkdateobtention').checked = false;
            document.getElementById('fel-dateobtention').value = '';

            // Réinitialisation éventuelle de l'abandon
            document.getElementById('fel-chkabandon').checked = false;

            alert('Félicitations et tout de bon pour la suite !');
        } catch (error) {
            console.error('Validation nouvelle étape :', error);
            alert('Erreur lors de la validation de l’étape : ' + error.message);
        } finally {
            fel_validation_en_cours = false;
            if (btn) btn.disabled = false;
        }
    }

    function jsdateenfrancais(madate) {
        if (!madate) return '';
        const datebrute = new Date(madate + (String(madate).length === 10 ? 'T12:00:00' : ''));
        if (Number.isNaN(datebrute.getTime())) return String(madate);
        const jour = ['Dimanche', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi'];
        const mois = ['janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];
        return jour[datebrute.getDay()] + ' ' + datebrute.getDate() + ' ' + mois[datebrute.getMonth()] + ' ' + datebrute.getFullYear();
    }
</script>