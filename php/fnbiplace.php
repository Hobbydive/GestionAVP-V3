<script>
    // --------------------------------------------------------------------------------------------------------
    //
    async function bip_init_controls() {
        await Promise.all([bip_init_meteo(), bip_init_voiles(), bip_init_sites(), bip_init_pilotes()]);
        const tbod = document.getElementById('bip-TabloPassagers');
        if (tbod) tbod.style.display = 'none';
        const id = new URLSearchParams(window.location.search).get('id');
        const isExisting = id !== null && id !== '' && id !== '0';
        if (isExisting) {
            const btnajout = document.getElementById('bip-btnajout');
            if (btnajout) btnajout.disabled = true;
            await bip_affiche_biplace(id);
        } else {
            const btnmodif = document.getElementById('bip-btnmodif');
            const btndelete = document.getElementById('bip-btndelete');
            if (btnmodif) btnmodif.disabled = true;
            if (btndelete) btndelete.disabled = true;
            const madate = document.getElementById('bip-inputDate');
            if (madate) madate.value = (() => { const d = new Date(); return d.getFullYear() + '-' + String(d.getMonth()+1).padStart(2,'0') + '-' + String(d.getDate()).padStart(2,'0'); })();
            const rddecouverte = document.getElementById('bip-decouverte');
            if (rddecouverte) rddecouverte.checked = true;
        }
    }

    function bip_init_events() {

        const prenom = document.getElementById('bip-inputPassager');
        prenom.onkeyup = function() {
            search(prenom);
        }

        const btnclose = document.getElementById('bip-btnclose');
        btnclose.onclick = function() {
            const retour = sessionStorage.getItem('retourBiplace');

            if (retour === '1') {
                sessionStorage.removeItem('retourBiplace');
                history.back();
            } else {
                window.location.href = '/includes/index.php?menu=0';
            }

        }

        const btnajout = document.getElementById('bip-btnajout');
        btnajout.onclick = function() {
            bip_bouton_new();
        }

        const btnmodif = document.getElementById('bip-btnmodif');
        btnmodif.onclick = function() {
            bip_modif_biplace();
        }

        const btndelete = document.getElementById('bip-btndelete');
        btndelete.onclick = function() {
            bip_delete_biplace();
        }
    }

    // --------------------------------------------------------------------------------------------------------
    // 

    async function search(form_element) {
        if (!form_element || !form_element.value.trim()) { remove_item_find(); return; }
        const tofind = { mysearch: form_element.value.trim(), mychamp: 'fiprenom' };
        try {
            const response = await fetch('/../apis/search.php', { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-API-KEY': API_KEY }, body: JSON.stringify(tofind) });
            if (!response.ok) throw new Error(`Erreur HTTP : ${response.status}`);
            const result = await response.json();
            if (!result || !Array.isArray(result.data)) throw new Error('Format de réponse de recherche invalide.');
            remove_item_find();
            if (result.data.length) majTable(result.data);
        } catch (error) { remove_item_find(); console.error('Erreur lors de la recherche :', error); }
    }

    function majTable(data) {

        const tbod = document.getElementById('bip-TabloPassagers');
        if (!tbod || !Array.isArray(data)) return;
        tbod.style.display = 'initial';
        //remove_item_find();


        data.forEach(item => {
            var tr = document.createElement('tr');
            var td = document.createElement('td');

            tr.id = "pas" + `${item.fiid}`;
            td.style = 'color:black';
            tr.onclick = function() {
                selectionne_passagers(item);
            };
            //td.className = "bip-listepassagers";
            td.textContent = `${item.fiprenom}` + " " + `${item.finom}`;
            tbod.appendChild(tr);
            tr.appendChild(td);
        });
    }

    // --------------------------------------------------------------------------------------------------------
    //

    function selectionne_passagers(item) {
        const tbod = document.getElementById('bip-TabloPassagers');
        tbod.style = 'display:none';
        const passager = document.getElementById('bip-inputPassager');
        passager.value = item.fiprenom + " " + item.finom;
        const licence = document.getElementById('bip-inputLicence');
        licence.value = item.filicence;
    }

    // --------------------------------------------------------------------------------------------------------
    //

    function remove_item_find() {
        const tbod = document.getElementById('bip-TabloPassagers');
        if (!tbod) return;
        tbod.querySelectorAll('tr[id^="pas"]').forEach(row => row.remove());
    }

    async function bip_charger_options(url, selectId, champ, prefix) {
        const select = document.getElementById(selectId);
        if (!select) return;
        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-API-KEY': API_KEY },
                body: JSON.stringify({ action: 'GET' })
            });
            if (!response.ok) throw new Error(`Erreur HTTP : ${response.status}`);
            const data = await response.json();
            if (!Array.isArray(data)) throw new Error('Format de liste invalide.');
            data.forEach((item, i) => {
                const valeur = champ === 'nomcomplet'
                    ? `${item.fiprenom ?? ''} ${item.finom ?? ''}`.trim()
                    : item[champ];
                if (valeur === undefined || valeur === null || String(valeur).trim() === '') return;
                const option = document.createElement('option');
                option.id = prefix + i;
                option.textContent = String(valeur);
                select.appendChild(option);
            });
        } catch (error) {
            console.error(`Erreur chargement ${selectId} :`, error);
        }
    }

    async function bip_init_pilotes() { await bip_charger_options('/apis/apiactivites.php?type=biplaceurs', 'bip-pilote', 'nomcomplet', 'pil'); }
    async function bip_init_sites() { await bip_charger_options('/apis/apioutils.php?type=sites', 'bip-lieux', 'sinom', 'sit'); }
    async function bip_init_voiles() { await bip_charger_options('/apis/apioutils.php?type=voiles', 'bip-voile', 'bivoile', 'voi'); }
    async function bip_init_meteo() { await bip_charger_options('/apis/apioutils.php?type=meteo', 'bip-meteo', 'memeteo', 'met'); }

    async function bip_bouton_new() {

        const passager = document.getElementById('bip-inputPassager');
        const licence = document.getElementById('bip-inputLicence');
        const pilote = document.getElementById('bip-pilote');
        const madate = document.getElementById('bip-inputDate');
        const meteo = document.getElementById('bip-meteo');
        const site = document.getElementById('bip-lieux');
        const types = document.getElementsByName('rdbi');
        let bitype = '';

        types.forEach(item => {
            if (item.checked) {
                bitype = item.value;
            }
        });
        const montant = document.getElementById('bip-inputMontant');
        const voile = document.getElementById('bip-voile');

        if (montant.value == '') {
            montant.value = "0";
        }
        if (passager.value == '' || licence.value == '') {
            alert('Entrer le nom du passager avec son numéro de licence !');
        } else {
            const binom = passager.value;
            const bilicence = licence.value;
            const bipilote = pilote.options[pilote.selectedIndex].text;
            const bidate = madate.value;
            const bimeteo = meteo.options[meteo.selectedIndex].text;
            const bisite = site.options[site.selectedIndex].text;
            const biduree = document.getElementById('bip-inputDuree').value;
            const bimontant = montant.value;
            const bivoile = voile.options[voile.selectedIndex].text;
            const datas = {
                binom: binom,
                bilicence: bilicence,
                bipilote: bipilote,
                bidate: bidate,
                bimeteo: bimeteo,
                bisite: bisite,
                bitype: bitype,
                bimontant: bimontant,
                bivoile: bivoile,
                biduree: biduree,
                action: 'SET'
            };

            const myApi = "/apis/apiactivites.php?type=biplace";
            const response = await fetch(myApi, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-API-KEY': API_KEY,
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({
                    action: 'SET',
                    data: datas
                })
            });
            const texte = await response.text();



            let result;

            try {
                result = JSON.parse(texte);
            } catch (e) {
                alert("Erreur de réponse PHP. Voir la console (F12).");
                console.error("JSON invalide :", texte);
                return;
            }

            if (!response.ok || !result.success) {
                alert(result.message || "Erreur lors de l'enregistrement.");
                console.error(result);
                return;
            }

            const idmax = result.id;

            alert('Biplace enregistré.');
            window.location.href = "/includes/index.php?menu=9&id=" + encodeURIComponent(idmax);
        }
    }

    // --------------------------------------------------------------------------------------------
    //



    async function bip_affiche_biplace(id) {

        if (id === null || id === undefined || id === '' || id === 'null') {
            return;
        }

        const passager = document.getElementById('bip-inputPassager');
        const licence = document.getElementById('bip-inputLicence');
        const pilote = document.getElementById('bip-pilote');
        const madate = document.getElementById('bip-inputDate');
        const meteo = document.getElementById('bip-meteo');
        const site = document.getElementById('bip-lieux');
        const types = document.getElementsByName('rdbi');
        const montant = document.getElementById('bip-inputMontant');
        const voile = document.getElementById('bip-voile');
        const biduree = document.getElementById('bip-inputDuree');

        const mySearch = '../apis/apiactivites.php?type=biplace';

        try {

            const response = await fetch(mySearch, {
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

            const result = await response.json();



            if (!response.ok || !result.success) {
                alert("Erreur lors de la récupération du biplace.");
                return;
            }

            const item = result.data;

            if (!item) {
                alert("Aucun biplace trouvé pour cet ID.");
                return;
            }

            // Passager et licence
            passager.value = item.binom ?? '';
            licence.value = item.bilicence ?? '';

            // Pilote
            let options = pilote.querySelectorAll('option');

            options.forEach(opt => {
                if (opt.textContent === item.bipilote) {
                    pilote.selectedIndex = opt.index;
                }
            });

            // Date
            madate.value = item.bidate ?? '';

            // Météo
            options = meteo.querySelectorAll('option');

            options.forEach(opt => {
                if (opt.textContent === item.bimeteo) {
                    meteo.selectedIndex = opt.index;
                }
            });

            // Site
            options = site.querySelectorAll('option');

            options.forEach(opt => {
                if (opt.textContent === item.bisite) {
                    site.selectedIndex = opt.index;
                }
            });

            // Type
            types.forEach(rd => {
                rd.checked = rd.value === item.bitype;
            });

            // Montant et durée
            montant.value = item.bimontant ?? 0;
            biduree.value = item.bidureevol ?? '';

            // Voile
            options = voile.querySelectorAll('option');

            options.forEach(opt => {
                if (opt.textContent === item.bivoile) {
                    voile.selectedIndex = opt.index;
                }
            });



        } catch (e) {

            console.error("Erreur affichage biplace :", e);
            alert("Erreur lors du chargement du biplace.");

        }
    }


    // -----------------------------------------------------------------------------------------------
    //

    async function bip_modif_biplace() {

        const passager = document.getElementById('bip-inputPassager');
        const licence = document.getElementById('bip-inputLicence');
        const pilote = document.getElementById('bip-pilote');
        const madate = document.getElementById('bip-inputDate');
        const meteo = document.getElementById('bip-meteo');
        const site = document.getElementById('bip-lieux');
        const types = document.getElementsByName('rdbi');
        let bitype = '';

        const urlParams = new URLSearchParams(window.location.search);
        const id = urlParams.get('id');

        types.forEach(item => {
            if (item.checked) {
                bitype = item.value;
            }
        });
        const montant = document.getElementById('bip-inputMontant');
        const voile = document.getElementById('bip-voile');

        if (montant.value == '') {
            montant.value = "0";
        }
        if (passager.value == '' || licence.value == '') {
            alert('Entrer le nom du passager avec son numéro de licence !');
        } else {
            const binom = passager.value;
            const bilicence = licence.value;
            const bipilote = pilote.options[pilote.selectedIndex].text;
            const bidate = madate.value;
            if (bidate == '') {
                alert('Saisie de la date oubliée !');
                return;
            }
            const bimeteo = meteo.options[meteo.selectedIndex].text;
            const bisite = site.options[site.selectedIndex].text;
            const biduree = document.getElementById('bip-inputDuree').value;
            const bimontant = montant.value;
            const bivoile = voile.options[voile.selectedIndex].text;

            const bi_modifié = {
                binom: binom,
                bilicence: bilicence,
                bipilote: bipilote,
                bidate: bidate,
                bimeteo: bimeteo,
                bisite: bisite,
                bitype: bitype,
                binbvols: 1,
                bimontant: bimontant,
                bivoile: bivoile,
                biduree: biduree
            };

            const myApi = "/apis/apiactivites.php?type=biplace";
            const response = await fetch(myApi, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-API-KEY': API_KEY,
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({
                    action: 'UPDATE',
                    id: id,
                    data: bi_modifié
                })
            });
            const result = await response.json();
            if (!response.ok || !result || result.success !== true) {
                alert(result?.message || 'Erreur lors de la modification du biplace.');
                return;
            }
            alert('Biplace modifié');
            window.location.href = "/includes/index.php?menu=9&id=" + encodeURIComponent(id);
        }
    }

    // --------------------------------------------------------------------------------------------------
    //


    async function bip_delete_biplace() {
        const id = new URLSearchParams(window.location.search).get('id');
        if (!id) { alert('Identifiant du biplace manquant.'); return; }
        if (!confirm('Confirmer la suppression de ce biplace ?')) return;
        const myApi = "/apis/apiactivites.php?type=biplace";
        try {
            const response = await fetch(myApi, { method: 'POST', headers: { 'Content-Type': 'application/json', 'X-API-KEY': API_KEY, 'X-CSRF-TOKEN': CSRF_TOKEN }, body: JSON.stringify({ action: 'DELETE', id: id }) });
            const result = await response.json();
            if (!response.ok || !result || result.success !== true) { alert(result?.message || 'Erreur lors de la suppression.'); return; }
            alert('Biplace supprimé');
            const retour = sessionStorage.getItem('retourBiplace');
            if (retour === '1') { sessionStorage.removeItem('retourBiplace'); history.back(); }
            else { window.location.href = '/includes/index.php?menu=0'; }
        } catch (error) { console.error('Erreur suppression biplace :', error); alert('Impossible de supprimer le biplace. Vérifiez votre connexion.'); }
    }

</script>
