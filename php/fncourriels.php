<script>
// Gestion de la sélection et de la copie des adresses courriel

const couStoragePrefix = 'cou-mails-';
let couListeCourriels = [];
let couPaquetActuel = 0;
let couNombrePaquets = 0;
let couGeneration = 0;

function cou_init_controls() {
    const tous = document.getElementById('cou-tous');
    const annuel = document.getElementById('cou-annuel');
    const club = document.getElementById('cou-club');
    const sep = document.getElementById('cou-separateur');
    const pack = document.getElementById('cou-paquets');
    const total = document.getElementById('cou-unpaquet');

    if (tous) tous.checked = true;
    if (annuel) annuel.checked = true;
    if (club) club.checked = true;
    if (sep) sep.value = ';';
    if (pack) pack.value = 20;
    if (total && pack) pack.disabled = total.checked;

    affiche_courriels_selection();
}

function cou_init_events() {
    const tous = document.getElementById('cou-tous');
    const annuel = document.getElementById('cou-annuel');
    const club = document.getElementById('cou-club');
    const pack = document.getElementById('cou-paquets');
    const total = document.getElementById('cou-unpaquet');
    const btncopy = document.getElementById('cou-btncopie');
    const btnclos = document.getElementById('cou-btnclose');

    if (tous) tous.onchange = () => { cou_selection_change(tous, annuel, club); affiche_courriels_selection(); };
    if (annuel) annuel.onchange = () => { cou_selection_change(annuel, club, tous); affiche_courriels_selection(); };
    if (club) club.onchange = () => { cou_selection_change(club, tous, annuel); affiche_courriels_selection(); };
    if (pack) {
        pack.onchange = affiche_courriels_selection;
        pack.onkeyup = affiche_courriels_selection;
    }
    if (total && pack) total.onchange = () => { pack.disabled = total.checked; affiche_courriels_selection(); };
    if (btncopy) btncopy.onclick = () => cou_record_mails(btncopy);
    if (btnclos) btnclos.onclick = () => { location.href = '../includes/index.php?menu=0'; };
}

function cou_selection_change(changed, element1, element2) {
    if (!changed) return;

    const tous = document.getElementById('cou-tous');
    const annuel = document.getElementById('cou-annuel');
    const club = document.getElementById('cou-club');

    // Tous correspond exactement à Annuel + Club.
    if (changed.id === 'cou-tous') {
        if (annuel) annuel.checked = changed.checked;
        if (club) club.checked = changed.checked;
    } else if (annuel && club && tous) {
        // La case Tous reflète l'état des deux catégories.
        tous.checked = annuel.checked && club.checked;
    }
}

async function affiche_courriels_selection() {
    const generation = ++couGeneration; // Évite qu'une réponse API ancienne remplace une sélection récente
    const tous = document.getElementById('cou-tous');
    const annuel = document.getElementById('cou-annuel');
    const club = document.getElementById('cou-club');
    const btncopy = document.getElementById('cou-btncopie');
    const nbcourriels = document.getElementById('cou-nb-courriels');
    const sepElement = document.getElementById('cou-separateur');
    const packElement = document.getElementById('cou-paquets');
    const total = document.getElementById('cou-unpaquet');

    if (!tous || !annuel || !club || !btncopy) return;

    btncopy.disabled = true;
    btncopy.textContent = 'Chargement…';
    couListeCourriels = [];
    couPaquetActuel = 0;
    couNombrePaquets = 0;

    // N'efface que les clés utilisées par cette page, pas tout le localStorage du site.
    try {
        for (let i = localStorage.length - 1; i >= 0; i--) {
            const key = localStorage.key(i);
            if (key && key.startsWith(couStoragePrefix)) localStorage.removeItem(key);
        }
    } catch (_) { /* localStorage peut être indisponible */ }

    const mySearch = `/apis/apimembres.php?type=email`;
    const payload = {
        action: 'GET',
        tous: tous.checked,
        annuel: annuel.checked,
        club: club.checked
    };

    try {
        const response = await fetch(mySearch, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
            body: JSON.stringify(payload)
        });
        if (!response.ok) throw new Error(`Erreur HTTP ${response.status}`);
        const data = await response.json();
        if (generation !== couGeneration) return;
        if (!Array.isArray(data)) throw new Error('La réponse de l’API n’est pas une liste.');

        couListeCourriels = data.filter(item => item && typeof item.ficourriel === 'string' && item.ficourriel.trim());
        if (nbcourriels) nbcourriels.textContent = `Nombre de courriels selon la sélection : ${couListeCourriels.length}`;

        const separator = sepElement ? sepElement.value : ';';
        const maxParPaquet = parseInt(packElement?.value, 10);
        const faireUnSeulPaquet = total?.checked || !Number.isFinite(maxParPaquet) || maxParPaquet <= 0;

        if (faireUnSeulPaquet) {
            const liste = couListeCourriels.map(item => item.ficourriel.trim()).join(separator);
            try { localStorage.setItem(couStoragePrefix + 'all', liste); } catch (_) {}
            btncopy.textContent = 'Copier toutes les adresses';
            btncopy.disabled = couListeCourriels.length === 0;
        } else {
            couNombrePaquets = Math.ceil(couListeCourriels.length / maxParPaquet);
            for (let p = 0; p < couNombrePaquets; p++) {
                const tranche = couListeCourriels.slice(p * maxParPaquet, (p + 1) * maxParPaquet);
                const liste = tranche.map(item => item.ficourriel.trim()).join(separator);
                try { localStorage.setItem(couStoragePrefix + 'pack' + p, liste); } catch (_) {}
            }
            couPaquetActuel = 0;
            btncopy.textContent = couNombrePaquets ? `Copie du paquet 1 / ${couNombrePaquets}` : 'Aucune adresse';
            btncopy.disabled = couNombrePaquets === 0;
        }
    } catch (error) {
        if (generation !== couGeneration) return;
        if (nbcourriels) nbcourriels.textContent = `Erreur lors de la récupération des courriels : ${error.message}`;
        btncopy.textContent = 'Erreur API';
        btncopy.disabled = true;
        console.error('API courriels :', error);
    }
}

async function cou_copie_texte(texte) {
    if (!texte) return false;
    try {
        if (navigator.clipboard && window.isSecureContext) {
            await navigator.clipboard.writeText(texte);
            return true;
        }
    } catch (_) { /* méthode de secours ci-dessous */ }

    const element = document.createElement('textarea');
    element.value = texte;
    element.style.position = 'fixed';
    element.style.opacity = '0';
    element.setAttribute('readonly', '');
    document.body.appendChild(element);
    element.select();
    let ok = false;
    try { ok = document.execCommand('copy'); } catch (_) {}
    document.body.removeChild(element);
    return ok;
}

async function cou_record_mails(btncopy) {
    if (!btncopy || btncopy.disabled) return;
    if (btncopy.textContent.startsWith('Copier toutes')) {
        let liste = '';
        try { liste = localStorage.getItem(couStoragePrefix + 'all') || ''; } catch (_) {}
        const ok = await cou_copie_texte(liste);
        if (ok) btncopy.textContent = 'Adresses copiées !';
        else alert('La copie a échoué.');
        return;
    }

    if (btncopy.textContent.startsWith('Copie du paquet')) {
        if (couPaquetActuel >= couNombrePaquets) return;
        let liste = '';
        try { liste = localStorage.getItem(couStoragePrefix + 'pack' + couPaquetActuel) || ''; } catch (_) {}
        const ok = await cou_copie_texte(liste);
        if (!ok) { alert('La copie a échoué.'); return; }
        couPaquetActuel++;
        if (couPaquetActuel >= couNombrePaquets) {
            btncopy.textContent = 'Copie finie !';
            btncopy.disabled = true;
        } else {
            btncopy.textContent = `Copie du paquet ${couPaquetActuel + 1} / ${couNombrePaquets}`;
        }
    }
}
</script>
