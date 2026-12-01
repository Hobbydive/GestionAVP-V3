<script>
// -------------------------------------------------------------------------------------
// Initialisation

function lsi_init_sites() {
    lsi_affiche_sites();
}

// -------------------------------------------------------------------------------------
// Événements

function lsi_init_events() {
    const btnaddsite = document.getElementById('lsi-btnaddsite');
    if (btnaddsite) btnaddsite.onclick = lsi_add_newsite;

    const btnclose = document.getElementById('lsi-btnclose');
    if (btnclose) btnclose.onclick = function () {
        location.href = "index.php?menu=0";
    };
}

// -------------------------------------------------------------------------------------
// Affichage des sites

async function lsi_affiche_sites() {
    const myApi = "/apis/apioutils.php?type=sites";
    const monTablo = document.getElementById('lsi-monTablo');
    if (!monTablo) return;

    // Évite les doublons si l'affichage est relancé
    monTablo.replaceChildren();

    try {
        const response = await fetch(myApi, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-API-KEY': API_KEY
            },
            body: JSON.stringify({ action: 'GET' })
        });

        if (!response.ok) throw new Error(`HTTP ${response.status}`);
        const data = await response.json();
        if (!Array.isArray(data)) throw new Error('Réponse API inattendue');

        let x = 40;
        let y = 200;
        let i = 0;

        data.forEach(item => {
            const btn = document.createElement('button');
            const btndelete = document.createElement('button');
            const inputsite = document.createElement('input');

            btn.textContent = String(item.sipos ?? '');
            btn.style.left = x + 'px';
            btn.style.width = '20px';
            btn.style.height = '20px';
            btn.style.position = 'absolute';
            btn.style.top = (y + 1 + (i * 35)) + 'px';
            btn.disabled = true;

            inputsite.type = 'text';
            inputsite.value = String(item.sinom ?? '');
            inputsite.readOnly = true;
            inputsite.style.position = 'absolute';
            inputsite.style.left = (x + 30) + 'px';
            inputsite.style.width = '150px';
            inputsite.style.top = (y + (i * 35)) + 'px';

            btndelete.style.backgroundImage = "url('../images/delete.jpg')";
            btndelete.style.backgroundRepeat = 'no-repeat';
            btndelete.style.backgroundPosition = 'center';
            btndelete.style.left = (x + 200) + 'px';
            btndelete.style.width = '25px';
            btndelete.style.height = '25px';
            btndelete.style.position = 'absolute';
            btndelete.style.top = (y - 1 + (i * 35)) + 'px';
            btndelete.title = 'Supprimer ce site';
            btndelete.onclick = function () {
                lsi_delete(item.siid);
            };

            monTablo.appendChild(btn);
            monTablo.appendChild(inputsite);
            monTablo.appendChild(btndelete);

            i++;
            if (i > 8) {
                x = 330;
                y = 200;
                i = 0;
            }
        });
    } catch (error) {
        console.error('Erreur affichage sites :', error);
        alert("Impossible de charger la liste des sites.");
    }
}

// -------------------------------------------------------------------------------------
// Suppression d'un site

async function lsi_delete(id) {
    if (!confirm('Supprimer ce site ?')) return;

    const myApi = "/apis/apioutils.php?type=sites";
    try {
        const response = await fetch(myApi, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-API-KEY': API_KEY,
                'X-CSRF-TOKEN': CSRF_TOKEN
            },
            body: JSON.stringify({ id: id, action: 'DELETE', csrf_token: CSRF_TOKEN })
        });

        const texte = await response.text();
        console.log('HTTP :', response.status);
        console.log('Réponse brute API :', texte);

        let resultat;
        try { resultat = JSON.parse(texte); }
        catch (_) { throw new Error('Réponse JSON invalide'); }

        if (!response.ok || !resultat.success) {
            throw new Error(resultat.message || `HTTP ${response.status}`);
        }
        location.reload();
    } catch (error) {
        console.error('Erreur suppression site :', error);
        alert('La suppression a échoué : ' + error.message);
    }
}

// -------------------------------------------------------------------------------------
// Ajout d'un site

async function lsi_add_newsite() {
    const siteInput = document.getElementById('lsi-addsite');
    const posInput = document.getElementById('lsi-possite');

    const site = siteInput ? siteInput.value.trim() : '';
    const pos = posInput ? posInput.value : '';

    if (!site) {
        alert('Veuillez saisir le nom du site.');
        if (siteInput) siteInput.focus();
        return;
    }
    if (pos === '' || !Number.isInteger(Number(pos)) || Number(pos) < 0) {
        alert('Veuillez saisir une position valide.');
        if (posInput) posInput.focus();
        return;
    }

    const myApi = "/apis/apioutils.php?type=sites";
    try {
        const response = await fetch(myApi, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-API-KEY': API_KEY,
                'X-CSRF-TOKEN': CSRF_TOKEN
            },
            body: JSON.stringify({
                site: site,
                pos: Number(pos),
                action: 'SET',
                csrf_token: CSRF_TOKEN
            })
        });

        const texte = await response.text();
        console.log('HTTP :', response.status);
        console.log('Réponse brute API :', texte);

        let resultat;
        try { resultat = JSON.parse(texte); }
        catch (_) { throw new Error('Réponse JSON invalide'); }

        if (!response.ok || !resultat.success) {
            throw new Error(resultat.message || `HTTP ${response.status}`);
        }
        location.reload();
    } catch (error) {
        console.error('Erreur ajout site :', error);
        alert("L'ajout a échoué : " + error.message);
    }
}
</script>
