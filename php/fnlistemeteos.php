<script>
// -------------------------------------------------------------------------------------
function lme_init_meteo() {
    lme_affiche_meteos();
}

// --------------------------------------------------------------------------------------
function lme_init_events() {
    const btnaddmeteo = document.getElementById('lme-btnaddmeteo');
    if (btnaddmeteo) btnaddmeteo.onclick = lme_add_newmeteo;

    const btnclose = document.getElementById('lme-btnclose');
    if (btnclose) btnclose.onclick = function() {
        location.href = "index.php?menu=0";
    };
}

// ---------------------------------------------------------------------------------------
async function lme_affiche_meteos() {
    const mySearch = "/apis/apioutils.php?type=meteo";
    const monTablo = document.getElementById('lme-monTablo');
    if (!monTablo) {
        console.error("Tableau météo lme-monTablo introuvable.");
        return;
    }

    // Évite les doublons si l'initialisation est relancée.
    monTablo.replaceChildren();

    try {
        const response = await fetch(mySearch, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-API-KEY': API_KEY
            },
            body: JSON.stringify({ action: 'GET' })
        });

        const texte = await response.text();
        if (!response.ok) throw new Error(`HTTP ${response.status} : ${texte}`);

        let data;
        try { data = JSON.parse(texte); }
        catch (e) { throw new Error("Réponse JSON invalide : " + texte); }

        if (!Array.isArray(data)) {
            console.error("Format inattendu pour la liste météo :", data);
            return;
        }

        let x = 40, y = 200, i = 0;
        data.forEach(item => {
            const btn = document.createElement('button');
            const btndelete = document.createElement('button');
            const inputmeteo = document.createElement('input');

            btn.textContent = String(item.mepos ?? '');
            btn.style.left = x + 'px';
            btn.style.width = '20px';
            btn.style.height = '20px';
            btn.style.position = 'absolute';
            btn.style.top = (y + 1 + (i * 35)) + 'px';
            btn.disabled = true;

            inputmeteo.type = 'text';
            inputmeteo.value = String(item.memeteo ?? '');
            inputmeteo.style.position = 'absolute';
            inputmeteo.style.left = (x + 30) + 'px';
            inputmeteo.style.width = '150px';
            inputmeteo.style.top = (y + (i * 35)) + 'px';
            inputmeteo.disabled = true;

            btndelete.style.backgroundImage = "url('../images/delete.jpg')";
            btndelete.style.backgroundRepeat = 'no-repeat';
            btndelete.style.backgroundPosition = 'center';
            btndelete.style.left = (x + 200) + 'px';
            btndelete.style.width = '25px';
            btndelete.style.height = '25px';
            btndelete.style.position = 'absolute';
            btndelete.style.top = (y - 1 + (i * 35)) + 'px';
            btndelete.type = 'button';
            btndelete.title = 'Supprimer';
            btndelete.onclick = function() { lme_delete(item.meid); };

            monTablo.appendChild(btn);
            monTablo.appendChild(inputmeteo);
            monTablo.appendChild(btndelete);

            i++;
            if (i > 8) { x = 330; y = 200; i = 0; }
        });
    } catch (error) {
        console.error("Erreur affichage météo :", error);
    }
}

// ---------------------------------------------------------------------------------------
async function lme_delete(id) {
    if (!confirm('Supprimer cette météo ?')) return;

    const delMeteo = { id: id, action: 'DELETE' };
    const myApi = "/apis/apioutils.php?type=meteo";

    try {
        const response = await fetch(myApi, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-API-KEY': API_KEY,
                'X-CSRF-TOKEN': CSRF_TOKEN
            },
            body: JSON.stringify(delMeteo)
        });

        const texte = await response.text();
        console.log("HTTP :", response.status, "Réponse brute API :", texte);
        if (!response.ok) throw new Error(`HTTP ${response.status} : ${texte}`);

        const resultat = JSON.parse(texte);
        if (resultat.success) location.reload();
        else alert(resultat.message || 'La suppression a échoué.');
    } catch (error) {
        console.error("Erreur suppression météo :", error);
        alert("Erreur lors de la suppression de la météo.");
    }
}

// --------------------------------------------------------------------------------------
async function lme_add_newmeteo() {
    const champMeteo = document.getElementById('lme-addmeteo');
    const champPos = document.getElementById('lme-posmeteo');
    if (!champMeteo || !champPos) {
        alert('Champs météo introuvables.');
        return;
    }

    const meteo = champMeteo.value.trim();
    const pos = champPos.value.trim();
    if (!meteo) { alert('Veuillez saisir le nom de la météo.'); champMeteo.focus(); return; }
    if (pos === '' || !Number.isFinite(Number(pos)) || Number(pos) < 0) {
        alert('Veuillez saisir une position numérique positive ou nulle.');
        champPos.focus();
        return;
    }

    const newmeteo = { meteo: meteo, pos: pos, action: 'SET' };
    const myApi = "/apis/apioutils.php?type=meteo&action=SET";

    try {
        const response = await fetch(myApi, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                'X-API-KEY': API_KEY,
                'X-CSRF-TOKEN': CSRF_TOKEN
            },
            body: JSON.stringify(newmeteo)
        });

        const texte = await response.text();
        console.log("HTTP :", response.status, "Réponse brute API :", texte);
        if (!response.ok) throw new Error(`HTTP ${response.status} : ${texte}`);

        const resultat = JSON.parse(texte);
        if (resultat.success) location.reload();
        else alert(resultat.message || 'L’ajout a échoué.');
    } catch (error) {
        console.error("Erreur ajout météo :", error);
        alert("Erreur lors de l'ajout de la météo.");
    }
}
</script>
