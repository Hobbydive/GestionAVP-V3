<script defer>
    // -----------------------------------------------------------------------------------------------
    // initialisation de la page 'NEW' ou 'OLD'

    async function sea_init_seance(type) {

        await affiche_lieux();
        await affiche_monos();
        await affiche_meteo();

        await affiche_eleves();

        const btndelete = document.getElementById('sea-deleteseance');
        if (type === 'NEW') {
            btndelete.disabled = 'disabled';
        }




        const btnsave = document.getElementById('sea-saveseance');

        switch (type) {
            case 'NEW':

                btnsave.value = 'Enregistrer';

                const dateactuelle = document.getElementById('sea-dateactuelle');

                if (dateactuelle) {
                    dateactuelle.textContent = date_now();
                }

                const mondimanche = document.getElementById('sea-labeldate');
                const today = new Date();

                if (mondimanche && today.getDay() !== 0) {
                    mondimanche.textContent = dimanche_avant();
                } else {
                    dateactuelle.textContent = date_plus_un_jour();
                    mondimanche.textContent = dimanche_avant();
                }

                break;

                //************************************************************ */

            case 'OLD':
                const urlParams = new URLSearchParams(window.location.search);
                const id = urlParams.get('id');
                btnsave.value = "Modifier";
                rempli_fiche_seance(id);
                break;

        }

    }


    function date_plus_un_jour() {

        const date = new Date(date_now());
        date.setDate(date.getDate() + 1);

        return date.toISOString().split('T')[0];
    }

    // -----------------------------------------------------------------------------------------------
    // initialisation des évènements de la page 'NEW' ou 'OLD'

    function sea_init_events(type) {

        const dateactuelle = document.getElementById('sea-dateactuelle');
        const btndimanche_avant = document.getElementById('sea-btndimavant');
        btndimanche_avant.onclick = function() {
            const mondimanche = document.getElementById('sea-labeldate');
            mondimanche.textContent = dimanche_avant();
        }

        const autredate = document.getElementById('sea-autredate');
        autredate.onchange = function() {
            validautredate();
        }

        const lieux = document.getElementById('sea-typeLieux');
        lieux.onchange = function() {
            addLieux();
        }

        const monos = document.getElementById('Moniteurs');
        monos.onchange = function() {
            addMonos();
        }

        const meteo = document.getElementById('Meteo');
        meteo.onchange = function() {
            addMeteo();
        }

        const addeleve = document.getElementById('addeleve');
        addeleve.onclick = function() {
            addEleve();
        }

        const prenompilote = document.getElementById('prenompilote');
        prenompilote.onkeyup = function() {
            getPrenom(prenompilote);
        }

        const btnvolpilotes = document.getElementById('sea-addeleve');
        btnvolpilotes.onclick = function() {
            addvolsPilote();
        }

        const btnsave = document.getElementById('sea-saveseance');
        const btnclose = document.getElementById('sea-btnclose');
        const btndelete = document.getElementById('sea-deleteseance');

        switch (type) {
            case 'NEW':
                btnsave.onclick = function() {
                    saveseance(0);
                }
                btnclose.onclick = function() {
                    closeseance(0);
                }
                break;

            case 'OLD':
                const urlParams = new URLSearchParams(window.location.search);
                const id = urlParams.get('id');
                btnsave.onclick = function() {
                    saveseance(id);
                }
                btnclose.onclick = function() {
                    closeseance(id);
                }
                btndelete.onclick = function() {
                    deleteSeance(id);
                }
                break;
        }

    }

    // -----------------------------------------------------------------------------------------------
    // affiche date du dimanche d'avant la date du jour

    function dimanche_avant() {

        const el = document.getElementById("sea-dateactuelle");

        var madate = el.textContent;
        var madateav = new Date(dateAddDays(-7, madate)).toDateString();

        var joursemaine = new Date(madate).getDay();
        var i = 0;
        switch (joursemaine) {
            case 0:
                i = -7;
                break;
            case 1:
                i = -1;
                break;
            case 2:
                i = -2;
                break;
            case 3:
                i = -3;
                break;
            case 4:
                i = -4;
                break;
            case 5:
                i = -5;
                break;
            case 6:
                i = -6;
                break;
        }


        var dweek = (new Date(dateAddDays(i, madate))).getDay();
        var day = (new Date(dateAddDays(i, madate))).getDate();
        var month = (new Date(dateAddDays(i, madate))).getMonth() + 1;
        var year = (new Date(dateAddDays(i, madate))).getFullYear();

        const dateactuelle = document.getElementById('sea-dateactuelle');
        dateactuelle.textContent = year + "-" + month + "-" + day;

        var mydate = "École du " + dateFR(year + "-" + month + "-" + day);

        return mydate;

    }

    // -----------------------------------------------------------------------------------------------
    // premier affichage du dimanche

    function first_dimanche_avant() {

        var madate = new Date();

        var joursemaine = new Date(madate).getDay();
        var i = 0;
        if (joursemaine === 0) i = 0;
        if (joursemaine === 1) i = -1;
        if (joursemaine === 2) i = -2;
        if (joursemaine === 3) i = -3;
        if (joursemaine === 4) i = -4;
        if (joursemaine === 5) i = -5;
        if (joursemaine === 6) i = -6;

        var dweek = (new Date(dateAddDays(i, madate))).getDay();
        var day = (new Date(dateAddDays(i, madate))).getDate();
        var month = (new Date(dateAddDays(i, madate))).getMonth() + 1;
        var year = (new Date(dateAddDays(i, madate))).getFullYear();

        const dateactuelle = document.getElementById('sea-dateactuelle');
        dateactuelle.textContent = year + "-" + month + "-" + day;

        var mydate = "École du " + dateFR(year + "-" + month + "-" + day);

        return mydate;

    }

    // -----------------------------------------------------------------------------------------------
    // affiche la date en français

    function jsdateenfrancais(madate) {

        const jour = [" Dimanche ", "Lundi ", " Mardi ", " Mercredi ", " Jeudi ", " Vendredi ", " Samedi "];
        const mois = ["janvier", "février", "mars", "avril", "mai", "juin", "juillet", "août", "septembre", "octobre", "novembre", "décembre"];

        datebrute = new Date(madate);
        lejour = jour[datebrute.getDay()];

        return lejour + " " + datebrute.getDate() + " " + mois[datebrute.getMonth()] + " " + datebrute.getFullYear();

    }

    // -----------------------------------------------------------------------------------------------
    // ajout sur date

    function dateAddDays(a, b) {
        var d = new Date(b || new Date());
        d.setDate(d.getDate() + a);
        return d;
    }

    // -----------------------------------------------------------------------------------------------
    //
    function dateFR(madate) {
        var madateav = new Date(madate).toDateString();

        var dweek = new Date(madate).getDay();
        var day = new Date(madate).getDate();
        var month = new Date(madate).getMonth();
        var year = new Date(madate).getFullYear();

        var months = ["Janvier", "Février", "Mars", "Avril", "Mai", "Juin", "Juillet", "Août", "Septembre", "Octobre", "Novembre", "Décembre"];
        var jour = ["Dimanche", "Lundi", "Mardi", "Mercredi", "Jeudi", "Vendredi", "Samedi"];

        var mydate = jour[dweek] + " " + day + " " + months[month] + " " + year;
        mypos = 0;
        return mydate;

    }

    // -----------------------------------------------------------------------------------------------
    // return date du jour YYYY-mm-dd

    function date_now() {
        const today = new Date();
        const yyyy = today.getFullYear();
        const mm = String(today.getMonth() + 1).padStart(2, '0'); // mois
        const dd = String(today.getDate()).padStart(2, '0'); // jour

        return `${yyyy}-${mm}-${dd}`;
    }

    // -----------------------------------------------------------------------------------------------
    // dimanche d'avant

    function semaine_avant() {

        let madateav = new Date((dateactuelle.textContent));
        let madatedimavant = new Date(dateAddDays(-7, madateav)).toDateString();
        const labeldate = document.getElementById('sea-labeldate');
        labeldate.textContent = jsdateenfrancais(madatedimavant);
        const dateactuelle = document.getElementById('sea-dateactuelle');
        dateactuelle.textContent = madatedimavant;

    }

    // -----------------------------------------------------------------------------------------------
    // 
    function validautredate() {

        var dateselect = document.getElementById('sea-autredate').value;

        var mydate = "École du " + dateFR(dateselect);

        document.getElementById('sea-dateactuelle').textContent = dateselect;
        document.getElementById('sea-labeldate').textContent = mydate;
    }

    // -------------------------------------------------------------------------------------------------------------------------//
    function strfrtodate(datefr) {
        const months = ["janvier", "février", "mars", "avril", "mai", "juin", "juillet", "août", "septembre", "octobre", "novembre", "décembre"];
        let texte = String(datefr || "").trim().toLowerCase();
        texte = texte.replace(/^(dimanche|lundi|mardi|mercredi|jeudi|vendredi|samedi)\s+/i, "").trim();
        const match = texte.match(/(\d{1,2})\s+([a-zéû]+)\s+(\d{4})/i);
        if (!match) throw new Error("Date de séance invalide : " + datefr);
        const jour = parseInt(match[1], 10);
        const mois = months.indexOf(match[2].toLowerCase()) + 1;
        const annee = parseInt(match[3], 10);
        if (mois < 1 || jour < 1 || jour > 31) throw new Error("Date de séance invalide : " + datefr);
        return `${annee}-${String(mois).padStart(2, '0')}-${String(jour).padStart(2, '0')}`;
    }

    // -----------------------------------------------------------------------------------------------
    // 

    async function affiche_lieux() {

        const mySearch = "/apis/apioutils.php?type=sites";
        const monSelect = document.getElementById('sea-typeLieux');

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
                    option.id = 'lie' + item.sipos;
                    option.textContent = item.sinom;

                    monSelect.appendChild(option);

                });

            }

        } catch (error) {
            console.error("Erreur affichage lieux :", error);
        }
    }


    // -----------------------------------------------------------------------------------------------
    // 

    async function affiche_monos() {

        const mySearch = "/apis/apiactivites.php?type=moniteurs";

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

            const monSelect = document.getElementById('Moniteurs');

            if (Array.isArray(data)) {

                data.forEach(item => {

                    const option = document.createElement('option');
                    option.id = 'mon' + item.fiid;
                    option.textContent = item.fiprenom + " " + item.finom;

                    monSelect.appendChild(option);

                });

            }

        } catch (error) {
            console.error("Erreur affichage moniteurs :", error);
        }
    }





    // -----------------------------------------------------------------------------------------------
    // 

    async function affiche_meteo() {

        const mySearch = "/apis/apioutils.php?type=meteo";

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

            const monSelect = document.getElementById('Meteo');

            if (Array.isArray(data)) {

                data.forEach(item => {

                    const option = document.createElement('option');
                    option.id = 'met' + item.meid;
                    option.textContent = item.memeteo;

                    monSelect.appendChild(option);

                });

            }

        } catch (error) {
            console.error("Erreur affichage météo :", error);
        }
    }
    // -------------------------------------------------------------------------------------------------------------------------//
    function addLieux() {

        var e = document.getElementById("sea-typeLieux");
        var value = e.options[e.selectedIndex].textContent;

        const monTablo = document.getElementById('lxoptafter');
        var tr = document.createElement('tr');

        var td1 = document.createElement('td');

        td1.id = "lie" + e.selectedIndex;
        td1.className = "tdlieux";
        td1.textContent = value;
        td1.ondblclick = function() {
            delLignelieux(this);
        };
        td1.title = "Double click pour enlever";

        monTablo.appendChild(tr);
        tr.appendChild(td1);
    }


    // -------------------------------------------------------------------------------------------------------------------------//
    function addMonos() {

        var e = document.getElementById("Moniteurs");
        var value = e.options[e.selectedIndex].textContent;

        const monTablo = document.getElementById('mooptafter');
        var tr = document.createElement('tr');

        var td1 = document.createElement('td');

        td1.id = "mon" + e.selectedIndex;
        td1.className = "tdlieux";
        td1.textContent = value;
        td1.ondblclick = function() {
            delLignelieux(this);
        };
        td1.title = "Double click pour enlever";

        monTablo.appendChild(tr);
        tr.appendChild(td1);
    }

    // -------------------------------------------------------------------------------------------------------------------------//
    function addMeteo() {

        var e = document.getElementById("Meteo");
        var value = e.options[e.selectedIndex].textContent;

        const monTablo = document.getElementById('meoptafter');
        var tr = document.createElement('tr');

        var td1 = document.createElement('td');

        td1.id = "met" + e.selectedIndex;
        td1.className = "tdlieux";
        td1.textContent = value;
        td1.ondblclick = function() {
            delLignelieux(this);
        };
        td1.title = "Double click pour enlever";

        monTablo.appendChild(tr);
        tr.appendChild(td1);
    }


    // -------------------------------------------------------------------------------------------------------------------------//
    function delLignelieux(felement) {

        felement.remove();

        switch (felement.id.substring(0, 3)) {
            case "lie":
                document.getElementById('typeLieux').selectedIndex = -1;
                break;
            case "mon":
                document.getElementById('Moniteurs').selectedIndex = -1;
                break;
            case "met":
                document.getElementById('Meteo').selectedIndex = -1;
                break;
        }

    }

    // -------------------------------------------------------------------------------------------------------------------------//
    function delLignemonos(felement) {

        felement.remove();
        posmonos--;
        savedatas('posmonos', posmonos);
        listmonos = listmonos.replace(felement.textContent, "");

        listoptions = document.getElementsByTagName('td');
        let listdepart = new Array();

        posmonos = 0;
        savedatas('posmonos', posmonos);

        for (let i = 0; i < listoptions.length; i++) {
            let lxid = listoptions[i].id;
            if (lxid.substring(0, 14) == "listemoniteurs") {
                listdepart.push(listoptions[i].textContent);
            }
        }

        const exliste = document.querySelectorAll("td"); //vider la liste des noms trouvés
        exliste.forEach((ex) => {
            if (ex.id.substring(0, 14) == "listemoniteurs") {
                ex.remove();
            }
        });

        for (let valeurs of listdepart) {
            if (valeurs.length > 0) {

                if (valeurs.length > 0) {
                    var td = document.createElement('td');
                    td.className = "listemoniteurs";
                    td.id = "listemoniteurs";
                    td.style.top = (posmonos * 20) + "px";
                    td.ondblclick = function() {
                        delLignemonos(this);
                    }; //.addEventListener("dblclick", delLignelieux(this));
                    td.appendChild(document.createTextNode(valeurs));

                    var currentDiv = document.getElementById("mooptafter");
                    currentDiv.appendChild(td);
                    posmonos++;
                    savedatas('posmonos', posmonos);
                }
            }
        }
    }

    // -------------------------------------------------------------------------------------------------------------------------//
    function delLignemeteo(felement) {

        felement.remove();
        posmeteo--;
        savedatas('posmonos', posmeteo);
        listmeteo = listmeteo.replace(felement.textContent, "");

        listoptions = document.getElementsByTagName('td');
        let listdepart = new Array();

        posmeteo = 0;
        savedatas('posmonos', posmeteo);

        for (let i = 0; i < listoptions.length; i++) {
            let lxid = listoptions[i].id;
            if (lxid.substring(0, 9) == "jourmeteo") {
                listdepart.push(listoptions[i].textContent);
            }
        }

        const exliste = document.querySelectorAll("td"); //vider la liste des noms trouvés
        exliste.forEach((ex) => {
            if (ex.id.substring(0, 9) == "jourmeteo") {
                ex.remove();
            }
        });

        for (let valeurs of listdepart) {
            if (valeurs.length > 0) {

                if (valeurs.length > 0) {
                    var td = document.createElement('td');
                    td.className = "jourmeteo";
                    td.id = "jourmeteo";
                    td.style.top = (posmeteo * 20) + "px";
                    td.ondblclick = function() {
                        delLignemeteo(this);
                    }; //.addEventListener("dblclick", delLignelieux(this));
                    td.appendChild(document.createTextNode(valeurs));

                    var currentDiv = document.getElementById("meoptafter");
                    currentDiv.appendChild(td);
                    posmeteo++;
                    savedatas('posmonos', posmeteo);
                }
            }
        }
    }


    async function affiche_eleves() {

        const mySearch = "/apis/apiactivites.php?type=listeeleves";
        const monSelect = document.getElementById('eleves');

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
                    option.id = 'ele' + item.fiid;
                    option.myVar = item.elniveauvise;
                    option.textContent = item.fiprenom + " " + item.finom;

                    monSelect.appendChild(option);

                });

            }

        } catch (error) {
            console.error("Erreur affichage élèves :", error);
        }
    }

    function addEleve() {

        var e = document.getElementById("eleves");
        if (!e || e.selectedIndex < 0 || !e.options[e.selectedIndex]) return;
        var value = e.options[e.selectedIndex].textContent.trim();
        if (value === "") return; // pas de nom sélectionné

        var nbvol = document.getElementById('nbvoleleve').value;
        if (nbvol == "") {
            nbvol = "0";
        }

        const monTablo = document.getElementById('eloptafter');
        var tr = document.createElement('tr');
        tr.id = "el" + e.selectedIndex;
        tr.ondblclick = function() {
            delLigneeleve(this);
        };

        // Empêcher l'ajout en double d'un élève déjà présent dans la séance.
        if (document.getElementById(tr.id)) return;

        var td1 = document.createElement('td');
        var td2 = document.createElement('td');
        var td3 = document.createElement('td');

        td1.id = "eleve" + e.selectedIndex;
        td1.className = "tdlieux";
        td1.textContent = value;

        td1.title = "Double click pour enlever";

        td2.textContent = e.options[e.selectedIndex].myVar;
        td2.className = "nivvise";
        td2.id = "nivea" + e.selectedIndex;

        td3.textContent = nbvol;
        td3.id = "nbvol" + e.selectedIndex;
        td3.className = "listenbvoleleve";


        monTablo.appendChild(tr);
        tr.appendChild(td1);
        tr.appendChild(td2);
        tr.appendChild(td3);

        e.selectedIndex = -1;
        document.getElementById('nbvoleleve').value = "";
        maj_vols();

    }

    // -------------------------------------------------------------------------------------------------------------------------//
    function delLigneeleve(felement) {

        felement.remove();
        maj_vols();

    }

    // -------------------------------------------------------------------------------------------------------------------------//
    function maj_vols() {

        var s = document.getElementById("synthese_vols");
        var ve = document.getElementById('volE');
        var vp = document.getElementById('volP');

        let vols_eleves = 0;
        let vols_pilotes = 0;
        let txt_eleves = "";
        let txt_pilotes = "";

        const lab = document.querySelectorAll("td");
        lab.forEach((tb) => {

            if (tb.id.substring(0, 5) == 'pvols') {
                if (tb.textContent != "") vols_pilotes = vols_pilotes + parseInt(tb.textContent);
            }

            if (tb.id.substring(0, 5) == 'nbvol') {
                if (tb.textContent != "") vols_eleves = vols_eleves + parseInt(tb.textContent);
            }

            if (vols_pilotes == 0) {
                txt_pilotes = "0 vol pilotes";
            } else {
                txt_pilotes = vols_pilotes + " vols pilotes";
            }

            if (vols_eleves == 0) {
                txt_eleves = "0 vol élèves";
            } else {
                txt_eleves = vols_eleves + " vols élèves";
            }

        });

        ve.textContent = txt_eleves;
        vp.textContent = txt_pilotes;

    }

    // -------------------------------------------------------------------------------------------------------------------------//
    function remove_pilotes_search() {

        var list = document.querySelectorAll("td");

        list.forEach(item => {
            if (item.id.substring(0, 5) == "listp")
                item.remove();
        });

    }

    // ------------------------------------------------------------------------------------------------------------------

    function getPrenom(form_element) {

        remove_pilotes_search();

        var mySearch = "/apis/apimembres.php?type=pilotes";

        const s = document.getElementById("piloptafter");

        let i = 0;

        fetch(mySearch, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-API-KEY': API_KEY
                },
                body: JSON.stringify({
                    action: 'GET',
                    prenom: form_element.value
                })
            })
            .then(function(response) {
                return response.json();
            })
            .then(function(data) {

                // Debug
                // alert(JSON.stringify(data));

                if (!data.success || !Array.isArray(data.data)) {
                    console.error("Réponse API incorrecte :", data);
                    return;
                }

                data.data.forEach(item => {

                    var tr = document.createElement('tr');
                    var td = document.createElement('td');

                    td.ondblclick = function() {
                        selectionne_pilote(this);
                    };
                    td.id = "listp" + i;
                    td.style.position = 'absolute';
                    td.style.top = (i * 22) + "px";
                    i++;
                    td.innerHTML = `${item.fiprenom}` + " " + `${item.finom}`;

                    tr.appendChild(td);
                    s.appendChild(tr);

                });
            })

    }

    // -------------------------------------------------------------------------------------------------------------------------//
    function delLignepilote(felement) {

        felement.remove();
        maj_vols();

    }

    // -------------------------------------------------------------------------------------------------------------------------//
    function itemfocused() {
        var item = document.getElementById('prenompilote')

        item.focus();
        item.selectionStart = item.selectionEnd = item.value.length;
        item.selectionStart = item.selectionEnd;

    }

    // -------------------------------------------------------------------------------------------------------------------------//
    function selectionne_pilote(form_element) {

        var mypilote = form_element.innerHTML;
        var p = document.getElementById('prenompilote');
        p.value = mypilote;
        remove_pilotes_search();

    }

    // -------------------------------------------------------------------------------------------------------------------------//
    function addvolsPilote() {

        var mypos = 0;
        var listtr = document.querySelectorAll('tr');
        listtr.forEach((item) => {
            if (item.id.substring(0, 16) == 'listevolspilotes') {
                mypos++;
            }
        });

        var pilote = document.getElementById('prenompilote');
        var pilotVols = document.getElementById('volspilote');
        var monTablo = document.getElementById('selpioptafter');

        var tr = document.createElement('tr');
        tr.id = "pil" + mypos; //+ e.selectedIndex;
        tr.ondblclick = function() {
            delLignepilote(this);
        };

        var td1 = document.createElement('td');
        var td2 = document.createElement('td');

        td1.className = "tdlieux";
        td1.textContent = pilote.value;
        td1.id = 'pilot' + mypos;
        td1.title = "Double click pour enlever";

        if (pilotVols.value == "") pilotVols.value = "0";
        td2.textContent = pilotVols.value;
        td2.id = 'pvols' + mypos;
        td2.className = "nbvolspilotes";
        //td2.id = "listevolspilotes" + mypos;

        monTablo.appendChild(tr);
        tr.appendChild(td1);
        tr.appendChild(td2);

        pilote.value = "";
        pilotVols.value = "";
        itemfocused();

        maj_vols();

    }

    // -------------------------------------------------------------------------------------------
    // afficher les données d'une seance enregistrée

    function rempli_fiche_seance(id) {

        var mySearch = "/apis/apiactivites.php?type=seance";

        fetch(mySearch, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-API-KEY': API_KEY
                },
                body: JSON.stringify({
                    action: 'GET',
                    id: id
                })
            })
            .then(function(response) {
                return response.json();
            })
            .then(function(data) {

                if (!data.success || !data.data) {
                    console.error("Réponse API incorrecte :", data);
                    return;
                } else {
                    seance_load(data.data);
                }


            })
            .catch(function(error) {
                console.error("Erreur fetch :", error);
            });

    }

    // ----------------------------------------------------------------------------------------------------

    function affiche_lieux_seance(lieux) {
        var lieu = lieux.split('/');
        const monTablo = document.getElementById('lxoptafter');
        var i = 0;
        lieu.forEach(item => {
            var tr = document.createElement('tr');
            var td1 = document.createElement('td');

            td1.id = "lie" + i;
            i++;
            td1.className = "tdlieux";
            td1.textContent = item;
            td1.ondblclick = function() {
                delLignelieux(this);
            };
            td1.title = "Double click pour enlever";

            monTablo.appendChild(tr);
            tr.appendChild(td1);
        });
    }

    function affiche_monos_seance(monos) {

        var mono = monos.split('/');
        const monTablo = document.getElementById('mooptafter');
        var i = 0;
        mono.forEach(item => {
            var tr = document.createElement('tr');
            var td1 = document.createElement('td');

            td1.id = "mon" + i;
            i++;
            td1.className = "tdlieux";
            td1.textContent = item;
            td1.ondblclick = function() {
                delLignelieux(this);
            };
            td1.title = "Double click pour enlever";

            monTablo.appendChild(tr);
            tr.appendChild(td1);
        });

    }

    function affiche_meteos_seance(meteos) {

        var meteo = meteos.split('/');
        const monTablo = document.getElementById('meoptafter');
        var i = 0;
        meteo.forEach(item => {
            var tr = document.createElement('tr');
            var td1 = document.createElement('td');

            td1.id = "met" + i;
            i++;
            td1.className = "tdlieux";
            td1.textContent = item;
            td1.ondblclick = function() {
                delLignelieux(this);
            };
            td1.title = "Double click pour enlever";

            monTablo.appendChild(tr);
            tr.appendChild(td1);
        });

    }

    function affiche_programme_seance(meteos) {

        var meteo = meteos.split('/');
        const monTablo = document.getElementById('meoptafter');
        var i = 0;
        meteo.forEach(item => {
            var tr = document.createElement('tr');
            var td1 = document.createElement('td');

            td1.id = "pro" + i;
            i++;
            td1.className = "tdlieux";
            td1.textContent = item;
            td1.ondblclick = function() {
                delLignelieux(this);
            };
            td1.title = "Double click pour enlever";

            monTablo.appendChild(tr);
            tr.appendChild(td1);
        });

    }

    function affiche_eleves_seance(eleves, niveaux, vols) {

        var eleve = eleves.split('/');
        var niveau = niveaux.split('/');
        var vol = vols.split('/');
        const monTablo = document.getElementById('eloptafter');
        var i = 0;
        eleve.forEach(item => {
            var tr = document.createElement('tr');
            var td1 = document.createElement('td');
            var td2 = document.createElement('td');
            var td3 = document.createElement('td');

            tr.ondblclick = function() {
                delLignepilote(this);
            };

            tr.title = "Double click pour enlever";

            td1.id = "eleve" + i;
            td1.className = "tdlieux";
            td1.textContent = item;

            td1.title = "Double click pour enlever";

            td2.textContent = niveau[i];
            td2.className = "nivvise";
            td2.id = "nivea" + i;

            td3.textContent = vol[i];
            td3.id = "nbvol" + i;
            td3.className = "listenbvoleleve";

            i++;
            monTablo.appendChild(tr);
            tr.appendChild(td1);
            tr.appendChild(td2);
            tr.appendChild(td3);

            maj_vols();
        });
    }

    function affiche_pilotes_seance(pilotes, vols) {

        var pilote = pilotes.split('/');
        var vol = vols.split('/');
        const monTablo = document.getElementById('selpioptafter');
        var i = 0;
        pilote.forEach(item => {
            var tr = document.createElement('tr');
            var td1 = document.createElement('td');
            var td2 = document.createElement('td');

            tr.ondblclick = function() {
                delLignepilote(this);
            };

            tr.title = "Double click pour enlever";

            td1.id = "pilot" + i;
            td1.className = "tdlieux";
            td1.textContent = item;

            td1.title = "Double click pour enlever";

            td2.textContent = vol[i];
            td2.className = "nbvolspilotes";
            td2.id = "pvols" + i;

            i++;
            monTablo.appendChild(tr);
            tr.appendChild(td1);
            tr.appendChild(td2);

            maj_vols();
        });
    }

    // -------------------------------------------------------------------------------------------------------------------------//
    function seance_load(data) {

        const madate = document.getElementById("sea-labeldate");

        // data.forEach(item => {
        madate.textContent = "École du " + jsdateenfrancais(`${data.sedate}`);
        affiche_lieux_seance(`${data.selieux}`);
        affiche_monos_seance(`${data.semoniteurs}`);
        affiche_meteos_seance(`${data.semeteo}`);
        document.getElementById("pgm").value = `${data.seinfos}`;
        affiche_eleves_seance(`${data.seeleves}`, `${data.seniveaux}`, `${data.sevols}`);
        affiche_pilotes_seance(`${data.sepilotes}`, `${data.sefly}`);
        maj_vols();
        // });

    }

    // --------------------------------------------------------------------------------------------
    //                      sauvegarde les infos de la fiche
    //
    // --------------------------------------------------------------------------------------------

    // -------------------------------------------------------------------------------------------------------------------------//
    async function saveseance(id) {

        try {
            const nouvelleSeance = getDataSeance();
            const isNew = (id == null || id == 0);
            const params = new URLSearchParams(window.location.search);
            const seid = isNew ? null : (params.get("id") || id);

            const payload = isNew ? {
                action: 'SET',
                data: nouvelleSeance
            } : {
                action: 'UPDATE',
                data: nouvelleSeance,
                seid: seid
            };

            const response = await fetch("/apis/apiactivites.php?type=seance", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-API-KEY': API_KEY,
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify(payload)
            });

            let result;
            try {
                result = await response.json();
            } catch (jsonError) {
                throw new Error("La réponse de l'API séance n'est pas un JSON valide.");
            }

            if (!response.ok || !result || !result.success) {
                throw new Error((result && result.message) || "Erreur lors de l'enregistrement de la séance.");
            }

            if (!result.seid) {
                throw new Error("L'API n'a pas retourné l'identifiant de la séance.");
            }

            location.href = "index.php?menu=5&id=" + encodeURIComponent(result.seid);

        } catch (error) {
            console.error('Erreur sauvegarde séance :', error);
            alert(error.message || "Une erreur est survenue lors de la sauvegarde de la séance.");
        }
    }

    // --------------------------------------------------------------------------------------------
    //                      fermer la fiche séance et retour à la position avant

    function closeseance(id) {
        if (id == '0') {
            location.href = "index.php?menu=0";
        } else {
            if (localStorage.getItem('active_page') == 'listeseance.php') {
                location.href = "index.php?menu=7";
            } else {
                location.href = 'index.php?menu=0';
            }
        }
    }


    // async function updateSeance(seid, data) {

    //     try {

    //         const response = await fetch('/apis/apiactivites.php?type=seance', {
    //             method: 'POST',
    //             headers: {
    //                 'Content-Type': 'application/json'
    //             },
    //             body: JSON.stringify({
    //                 action: 'UPDATE',
    //                 seid: seid,
    //                 data: data
    //             })
    //         });

    //         const retour = await response.json();

    //         if (!response.ok || !retour.success) {
    //             throw new Error(retour.message || 'Erreur UPDATE séance');
    //         }

    //         return retour;

    //     } catch (error) {

    //         console.error('Erreur UPDATE séance :', error);
    //         throw error;
    //     }
    // }



    async function deleteSeance(seid) {

        try {

            const response = await fetch('/apis/apiactivites.php?type=seance', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-API-KEY': API_KEY,
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({
                    action: 'DELETE',
                    seid: seid
                })
            });

            const retour = await response.json();

            if (!response.ok || !retour.success) {
                throw new Error(retour.message || 'Erreur DELETE séance');
            } else {
                alert('Séance supprimée ...');
                closeseance();
            }

            return retour;

        } catch (error) {

            console.error('Erreur DELETE séance :', error);
            throw error;
        }
    }

    function getDataSeance() {

        // date séance
        let result = "";
        let madate = document.getElementById("sea-labeldate").textContent.replace("École du ", "");
        let sedate = strfrtodate(madate);

        // lieux séance
        let lieux = new Array();
        const lab = document.querySelectorAll("td");
        lab.forEach((tb) => {
            if (tb.id.substring(0, 3) == 'lie') {
                if (tb.textContent != "") lieux.push(tb.textContent);
            }
        });
        selieux = "";
        for (i = 0; i < lieux.length; i++) {
            if (i == lieux.length - 1) {
                selieux += lieux[i];
            } else {
                selieux = selieux + lieux[i] + "/";
            }
        }

        // moniteurs séance
        let monos = new Array();
        const mab = document.querySelectorAll("td");
        mab.forEach((tb) => {
            if (tb.id.substring(0, 3) == 'mon') {
                if (tb.textContent != "") monos.push(tb.textContent);
            }
        });
        semoniteurs = "";
        for (i = 0; i < monos.length; i++) {
            if (i == monos.length - 1) {
                semoniteurs += monos[i];
            } else {
                semoniteurs += monos[i] + "/";
            }
        }

        // météos séance
        let meteos = new Array();
        const meb = document.querySelectorAll("td");
        meb.forEach((tb) => {
            if (tb.id.substring(0, 3) == 'met') {
                if (tb.textContent != "") meteos.push(tb.textContent);
            }
        });
        semeteo = "";
        for (i = 0; i < meteos.length; i++) {
            if (i == meteos.length - 1) {
                semeteo += meteos[i];
            } else {
                semeteo += meteos[i] + "/";
            }
        }

        // liste élève + vols + niveaux
        const listoptions = document.getElementsByTagName('td');
        let listdepart_nom = new Array();
        let listdepart_niv = new Array();
        let listdepart_vol = new Array();
        let seeleves = "";
        let seniveaux = "";
        let sevols = "";
        let nbrecords = 0;

        for (let i = 0; i < listoptions.length; i++) { //nb élèves nbrecords
            let lxid = listoptions[i].id;

            if (lxid.substring(0, 5) == "eleve") {
                nbrecords++;
                listdepart_nom.push(listoptions[i].textContent);
            }

            if (lxid.substring(0, 5) == 'nivea') {
                listdepart_niv.push(listoptions[i].textContent);
            }

            if (lxid.substring(0, 5) == 'nbvol') {
                listdepart_vol.push(listoptions[i].textContent);
            }
        }

        for (let n = 0; n < listdepart_nom.length; n++) {
            if (n == nbrecords - 1) {
                seeleves += listdepart_nom[n];
            } else {
                seeleves += listdepart_nom[n] + "/";
            }
        }

        for (let n = 0; n < listdepart_niv.length; n++) {
            if (n == nbrecords - 1) {
                seniveaux += listdepart_niv[n];
            } else {
                seniveaux += listdepart_niv[n] + "/";
            }
        }

        for (let n = 0; n < listdepart_vol.length; n++) {
            if (n == nbrecords - 1) {
                sevols += listdepart_vol[n];
            } else {
                sevols += listdepart_vol[n] + "/";
            }
        }

        let listdepart_nompil = new Array();
        let listdepart_volpil = new Array();
        let sepilotes = "";
        let sefly = "";
        nbrecords = 0;

        for (let i = 0; i < listoptions.length; i++) { //nb pilotes nbrecords
            let lxid = listoptions[i].id;

            if (lxid.substring(0, 5) == "pilot") {
                nbrecords++;
                listdepart_nompil.push(listoptions[i].textContent);
            }

            if (lxid.substring(0, 5) == 'pvols') {
                listdepart_volpil.push(listoptions[i].textContent);
            }
        }


        for (let n = 0; n < listdepart_nompil.length; n++) {
            if (n == nbrecords - 1) {
                sepilotes += listdepart_nompil[n];
            } else {
                sepilotes += listdepart_nompil[n] + "/";
            }
        }

        for (let n = 0; n < listdepart_volpil.length; n++) {
            if (n == nbrecords - 1) {
                sefly += listdepart_volpil[n];
            } else {
                sefly += listdepart_volpil[n] + "/";
            }
        }

        // programme    pgm                - seinfos 
        let seinfos = document.getElementById("pgm").value;

        // enlever premier / si existe
        if (seeleves.substring(0, 1) == "/") {
            seeleves = seeleves.substring(1, seeleves.length);
        }
        if (seniveaux.substring(0, 1) == "/") {
            seniveaux = seniveaux.substring(1, seniveaux.length);
        }
        if (sevols.substring(0, 1) == "/") {
            sevols = sevols.substring(1, sevols.length);
        }
        if (sepilotes.substring(0, 1) == "/") {
            sepilotes = sepilotes.substring(1, sepilotes.length);
        }
        if (sefly.substring(0, 1) == "/") {
            sefly = sefly.substring(1, sefly.length);
        }

        const urlParams = new URLSearchParams(window.location.search);
        const id = urlParams.get('id') ?? 0;

        const nouvelleSeance = {
            sedate: sedate,
            selieux: selieux,
            semoniteurs: semoniteurs,
            semeteo: semeteo,
            seeleves: seeleves,
            seniveaux: seniveaux,
            sevols: sevols,
            sepilotes: sepilotes,
            sefly: sefly,
            seinfos: seinfos,
            seid: id
        }

        return nouvelleSeance;
    }
</script>