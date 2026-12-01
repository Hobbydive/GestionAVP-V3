<script>
    // Initialisation
    function lvo_init_voiles() {
        lvo_affiche_voiles();
    }

    function lvo_init_events() {
        const btnaddvoile = document.getElementById('lvo-btnaddvoile');
        if (btnaddvoile) btnaddvoile.onclick = lvo_add_newvoile;

        const btnclose = document.getElementById('lvo-btnclose');
        if (btnclose) btnclose.onclick = function() {
            location.href = "index.php?menu=0";
        };
    }

    // Affichage des voiles
    async function lvo_affiche_voiles() {
        const mySearch = "/apis/apioutils.php?type=voiles";
        const monTablo = document.getElementById('lvo-monTablo');
        if (!monTablo) return;

        // Évite les doublons lors d'une réinitialisation
        monTablo.replaceChildren();

        try {
            const response = await fetch(mySearch, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-API-KEY': API_KEY
                },
                body: JSON.stringify({ action: 'GET' })
            });

            if (!response.ok) throw new Error(`Erreur HTTP : ${response.status}`);
            const data = await response.json();
            if (!Array.isArray(data)) throw new Error('Réponse API invalide : liste attendue.');

            data.forEach((item, i) => {
                const btn = document.createElement('button');
                const btndelete = document.createElement('button');
                const inputvoile = document.createElement('input');

                btn.textContent = item.bipos;
                btn.style.cssText = `left:40px;width:20px;height:20px;position:absolute;top:${221 + i * 35}px`;
                btn.disabled = true;

                inputvoile.type = 'text';
                inputvoile.value = item.bivoile ?? '';
                inputvoile.style.cssText = `position:absolute;left:70px;width:150px;top:${220 + i * 35}px`;
                inputvoile.readOnly = true;

                btndelete.style.cssText = `background-image:url("../images/delete.jpg");background-repeat:no-repeat;background-position:center;left:240px;width:25px;height:25px;position:absolute;top:${219 + i * 35}px`;
                btndelete.type = 'button';
                btndelete.title = 'Supprimer cette voile';
                btndelete.onclick = () => lvo_delete(item.biid);

                monTablo.append(btn, inputvoile, btndelete);
            });
        } catch (error) {
            console.error('Erreur affichage voiles :', error);
            if (typeof glo_customAlert === 'function') glo_customAlert("Impossible de charger la liste des voiles.");
        }
    }

    // Suppression
    async function lvo_delete(id) {
        if (!id) return;
        if (!confirm('Supprimer cette voile ?')) return;

        try {
            const response = await fetch("/apis/apioutils.php?type=voiles", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-API-KEY': API_KEY,
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({ id: id, action: 'DELETE' })
            });

            const resultat = await response.json();
            if (!response.ok || resultat.success === false) {
                throw new Error(resultat.message || `Erreur HTTP : ${response.status}`);
            }
            location.reload();
        } catch (error) {
            console.error('Erreur suppression voile :', error);
            alert('La suppression de la voile a échoué.');
        }
    }

    // Ajout
    async function lvo_add_newvoile() {
        const input = document.getElementById('lvo-addvoile');
        const position = document.getElementById('lvo-posvoile');
        if (!input || !position) return;

        const voile = input.value.trim();
        const pos = position.value;

        if (!voile) {
            alert('Veuillez saisir le nom de la voile.');
            input.focus();
            return;
        }
        if (pos === '' || !Number.isFinite(Number(pos)) || Number(pos) < 0) {
            alert('Veuillez saisir une position valide.');
            position.focus();
            return;
        }

        try {
            const response = await fetch("/apis/apioutils.php?type=voiles", {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-API-KEY': API_KEY,
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify({ voile: voile, pos: pos, action: 'SET' })
            });

            const resultat = await response.json();
            if (!response.ok || resultat.success === false) {
                throw new Error(resultat.message || `Erreur HTTP : ${response.status}`);
            }
            location.reload();
        } catch (error) {
            console.error('Erreur ajout voile :', error);
            alert('L’ajout de la voile a échoué.');
        }
    }
</script>
