<script>
    function ota_init_tarifs() {
        ota_affiche_tarifs();
    }

    function ota_init_events() {
        const btnmodifier = document.getElementById('ota-btnmodifier');
        if (btnmodifier) btnmodifier.onclick = ota_update_tarifs;

        const btnclose = document.getElementById('ota-btnclose');
        if (btnclose) btnclose.onclick = function() {
            location.href = "../../includes/index.php?menu=0";
        };
    }

    async function ota_affiche_tarifs() {
        const champs = [
            ['ota-lmc', 'licence_mc'],
            ['ota-lj', 'licence_j'],
            ['ota-lsv', 'licence_sv'],
            ['ota-li', 'licence_init'],
            ['oti-lt', 'licence_tandem'],
            ['oti-acmc', 'club_cm'],
            ['oti-aca', 'club_autres']
        ];

        try {
            const response = await fetch("/apis/apioutils.php?type=tarifs", {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-API-KEY': API_KEY
                },
                body: JSON.stringify({action: 'GET'})
            });

            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const data = await response.json();
            if (!Array.isArray(data) || data.length === 0) {
                throw new Error('Aucun tarif reçu.');
            }

            champs.forEach(([id, cle]) => {
                const champ = document.getElementById(id);
                if (champ) champ.value = data[0][cle] ?? '';
            });
        } catch (error) {
            console.error('Erreur affichage tarifs :', error);
            alert("Impossible de récupérer les tarifs.");
        }
    }

    async function ota_update_tarifs() {
        const champs = [
            ['ota-lmc', 'licence_mc'],
            ['ota-lj', 'licence_j'],
            ['ota-lsv', 'licence_sv'],
            ['ota-li', 'licence_init'],
            ['oti-lt', 'licence_tandem'],
            ['oti-acmc', 'club_cm'],
            ['oti-aca', 'club_autres']
        ];

        const donnees = {action: 'UPDATE'};
        for (const [id, cle] of champs) {
            const champ = document.getElementById(id);
            if (!champ) {
                alert(`Champ introuvable : ${id}`);
                return;
            }
            const valeur = champ.value.trim();
            if (valeur === '' || !Number.isFinite(Number(valeur)) || Number(valeur) < 0) {
                alert('Tous les tarifs doivent être renseignés avec un montant numérique positif ou nul.');
                champ.focus();
                return;
            }
            donnees[cle] = valeur;
        }

        try {
            const response = await fetch("/apis/apioutils.php?type=tarifs", {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-API-KEY': API_KEY,
                    'X-CSRF-TOKEN': CSRF_TOKEN
                },
                body: JSON.stringify(donnees)
            });

            const resultat = await response.json();
            if (!response.ok || resultat.error || !resultat.success) {
                throw new Error(resultat.message || resultat.error || `HTTP ${response.status}`);
            }

            alert('Tarifs mis à jour.');
            location.reload();
        } catch (error) {
            console.error('Erreur mise à jour tarifs :', error);
            alert('La mise à jour des tarifs a échoué. Consulte la console pour le détail.');
        }
    }
</script>
