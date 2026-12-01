    <script>
function lni_init_niveauxs() {
    lni_affiche_niveauxs();
}

function lni_init_events() {
    const btnaddniveaux = document.getElementById('lni-btnaddniveaux');
    if (btnaddniveaux) btnaddniveaux.onclick = lni_add_newniveaux;
    const btnclose = document.getElementById('lni-btnclose');
    if (btnclose) btnclose.onclick = function() { location.href = "index.php?menu=0"; };
}

async function lni_affiche_niveauxs() {
    const mySearch = "/apis/apioutils.php?type=niveaux";
    const monTablo = document.getElementById('lni-monTablo');
    if (!monTablo) return;
    // Supprime les éléments précédemment générés pour éviter les doublons.
    monTablo.querySelectorAll('[data-lni-generated="1"]').forEach(el => el.remove());
    try {
        const response = await fetch(mySearch, {
            method: 'POST',
            headers: {'Content-Type': 'application/json', 'X-API-KEY': API_KEY},
            credentials: 'same-origin',
            body: JSON.stringify({action: 'GET'})
        });
        if (!response.ok) throw new Error(`Erreur HTTP : ${response.status}`);
        const data = await response.json();
        if (!Array.isArray(data)) throw new Error('Réponse de liste invalide.');
        let x = 40, y = 200, i = 0;
        data.forEach(item => {
            const btn = document.createElement('button');
            const btndelete = document.createElement('button');
            const inputniveaux = document.createElement('input');
            const biplaceur = document.createElement('input');
            const enseignant = document.createElement('input');
            [btn, btndelete, inputniveaux, biplaceur, enseignant].forEach(el => el.dataset.lniGenerated = '1');

            btn.textContent = String(item.niordre ?? '');
            Object.assign(btn.style, {left: x+'px', width:'20px', height:'20px', position:'absolute', top:(y+1+i*35)+'px'});
            btn.disabled = true;

            inputniveaux.type = 'text'; inputniveaux.value = String(item.ninom ?? '');
            Object.assign(inputniveaux.style, {position:'absolute', left:(x+30)+'px', width:'150px', top:(y+i*35)+'px'});

            biplaceur.type = 'checkbox'; biplaceur.checked = Number(item.nibiplaceur) === 1;
            Object.assign(biplaceur.style, {position:'absolute', left:(x+200)+'px', top:(y+i*35)+'px'});
            biplaceur.style.pointerEvents = 'none';
            biplaceur.tabIndex = -1;
            enseignant.type = 'checkbox'; enseignant.checked = Number(item.nienseignant) === 1;
            Object.assign(enseignant.style, {position:'absolute', left:(x+240)+'px', top:(y+i*35)+'px'});
            enseignant.style.pointerEvents = 'none';
            enseignant.tabIndex = -1;

            btndelete.style.backgroundImage = "url('../images/delete.jpg')";
            Object.assign(btndelete.style, {backgroundRepeat:'no-repeat', backgroundPosition:'center', left:(x+280)+'px', width:'25px', height:'25px', position:'absolute', top:(y-1+i*35)+'px'});
            btndelete.onclick = () => lni_delete(item.niid);
            i++;
            if (i > 8) { x = 380; y = 200; i = 0; }
            monTablo.append(btn, inputniveaux, btndelete, biplaceur, enseignant);
        });
    } catch (error) {
        console.error('Erreur affichage niveaux :', error);
        alert('Impossible de charger la liste des niveaux.');
    }
}

async function lni_delete(id) {
    if (!id || !confirm('Confirmer la suppression de ce niveau ?')) return;
    try {
        const response = await fetch('/apis/apioutils.php?type=niveaux', {
            method:'POST', headers:{'Content-Type':'application/json','X-API-KEY':API_KEY,'X-CSRF-TOKEN':CSRF_TOKEN},
            credentials:'same-origin', body:JSON.stringify({id:id, action:'DELETE'})
        });
        const texte = await response.text();
        let resultat;
        try { resultat = JSON.parse(texte); } catch (_) { throw new Error('Réponse JSON invalide : '+texte); }
        if (!response.ok || !resultat || resultat.success !== true) throw new Error(resultat?.message || `Erreur HTTP ${response.status}`);
        location.reload();
    } catch (error) { console.error('Erreur suppression niveau :', error); alert(error.message || 'Erreur lors de la suppression.'); }
}

async function lni_add_newniveaux() {
    const nom = document.getElementById('lni-addniveaux');
    const pos = document.getElementById('lni-posniveaux');
    const chkens = document.getElementById('lni-chkens');
    const chkbip = document.getElementById('lni-chkbip');
    if (!nom || !pos || !chkens || !chkbip) { alert('Formulaire incomplet.'); return; }
    if (!nom.value.trim()) { alert('Saisir le nom du niveau.'); nom.focus(); return; }
    if (pos.value.trim() === '' || !Number.isFinite(Number(pos.value)) || Number(pos.value) < 0) { alert('Saisir une position valide.'); pos.focus(); return; }
    const newniveaux = {niveaux:nom.value.trim(), pos:pos.value, nienseignant:Number(chkens.checked), nibiplaceur:Number(chkbip.checked), action:'SET'};
    try {
        const response = await fetch('/apis/apioutils.php?type=niveaux', {
            method:'POST', headers:{'Content-Type':'application/json','X-API-KEY':API_KEY,'X-CSRF-TOKEN':CSRF_TOKEN},
            credentials:'same-origin', body:JSON.stringify(newniveaux)
        });
        const texte = await response.text();
        let resultat;
        try { resultat = JSON.parse(texte); } catch (_) { throw new Error('Réponse JSON invalide : '+texte); }
        if (!response.ok || !resultat || resultat.success !== true) throw new Error(resultat?.message || `Erreur HTTP ${response.status}`);
        location.reload();
    } catch (error) { console.error('Erreur ajout niveau :', error); alert(error.message || 'Erreur lors de l’ajout.'); }
}
</script>