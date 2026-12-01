<script>
    // ---------------------------------------------------------------------------------------------
    // Initialisation des contrôles

    function lbe_init_controls() {

        lbe_maj_datas();

        const entetes = document.getElementById('lbe-entetes');
        const tr = document.createElement('tr');
        const th1 = document.createElement('th');
        const th2 = document.createElement('th');
        const th3 = document.createElement('th');

        th1.className = 'lbe-Entlnom';
        th1.textContent = 'Nom';

        th2.className = 'lbe-Entl2';
        th2.textContent = 'Licence';

        th3.className = 'lbe-Entl3';
        th3.textContent = 'Qualification';

        entetes.appendChild(tr);
        tr.appendChild(th1);
        tr.appendChild(th2);
        tr.appendChild(th3);
    }

    // ---------------------------------------------------------------------------------------------
    //  Initialisation des events

    function lbe_init_events() {

        const btnfermer = document.getElementById('lbe-btnclose');
        btnfermer.onclick = function() {
            closelistes();
        }

    }

    // ---------------------------------------------------------------------------------------------
    //  appel api selon choix avec paramètres 'an' et 'lic' type = listes

    function lbe_maj_datas() {

        var mySearch = '../apis/apiactivites.php?type=listebrevets';

        fetch(mySearch, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    action: 'GET',
                    id: 0
                })
            })
            .then(function(response) {
                console.log(response);
                response.json().then(function(data) {
                    lbe_affiche_liste(data);
                });
            });
    }

    // ---------------------------------------------------------------------------------------------
    //  fermer la fenêtre

    function closelistes() {

        window.location = "/includes/index.php?menu=0";

    }

    // ---------------------------------------------------------------------------------------------
    // Afficher la liste selon requête

    async function lbe_affiche_liste(data) {

        let oldtr = document.querySelectorAll('tr');

        oldtr.forEach(item => {
            if (item.id.substring(0, 2) == "tr")
                item.remove();
        });

        if (data.length > 0) {

            var i = 0;
            var responseJson = data;
            const monTablo = document.getElementById('lbe-monTablo');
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
                    glo_customAlert("Voulez-vous annuler le " + td2.textContent + " ( " + td1.textContent + " ) ?",
                        () => lbe_efface_brevet(`${item.brid}`),
                        () => console.log("Annulé"));
                }

                tr.className = 'lbe-ligne';
                mytop = i + "px";

                tr.id = 'tr' + `${item.fiid}`;

                td1.id = 'td1' + `${item.fiid}`;
                td1.textContent = `${item.finom}` + " " + `${item.fiprenom}`;

                td2.className = 'lbe-licence';
                td2.id = 'td2' + `${item.fiid}`;
                td2.textContent = `${item.brbrevet}`;

                td3.className = 'lbe-qualif';
                td3.id = 'td3' + `${item.fiid}`;
                td3.textContent = `${item.brdatefin}`.split("-").reverse().join("/");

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

    }

    // ---------------------------------------------------------------------------------------------
    //

    async function lbe_efface_brevet(id) { 

        const myApi = "../apis/apiactivites.php?type=listebrevets";
        fetch(myApi, {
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
})
            .then(function(response) {
                console.log(response);
                response.json().then(function(data) {
                    lbe_affiche_liste(data);
                });
            });

        
        lbe_maj_datas();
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
        place.zIndex = 150;
        place.width = '450px';
        place.height = '450px';
        place.appendChild(cadre);
        cadre.appendChild(ligne);

    }
</script>