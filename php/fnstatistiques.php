<script>
    function sta_init_controls() {
        const annee = new Date().getFullYear();
        const Nm2 = document.getElementById('sta-lbN-2');
        const Nm1 = document.getElementById('sta-lbN-1');
        const N = document.getElementById('sta-lbN');
        const Nact = document.getElementById('sta-N');

        if (Nm2) Nm2.textContent = String(annee - 2);
        if (Nm1) Nm1.textContent = String(annee - 1);
        if (N) N.textContent = String(annee);
        if (Nact) Nact.checked = true;

        sta_affiches_statistiques(annee);
    }

    function sta_init_events() {
        const annee = new Date().getFullYear();
        const rdNm2 = document.getElementById('sta-N-2');
        const rdNm1 = document.getElementById('sta-N-1');
        const rdN = document.getElementById('sta-N');
        const btnClose = document.getElementById('sta-close');

        if (rdNm2) rdNm2.onchange = () => sta_affiches_statistiques(annee - 2);
        if (rdNm1) rdNm1.onchange = () => sta_affiches_statistiques(annee - 1);
        if (rdN) rdN.onchange = () => sta_affiches_statistiques(annee);

        if (btnClose) btnClose.onclick = () => {
            location.href = '../includes/index.php?menu=0';
        };
    }

    async function sta_fetchStat(type, annee) {
        const response = await fetch(`../apis/apistatistiques.php?type=${encodeURIComponent(type)}`, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: annee, action: 'GET' })
        });

        if (!response.ok) {
            throw new Error(`Erreur HTTP ${response.status} pour ${type}`);
        }

        const data = await response.json();
        if (data && data.success === false) {
            throw new Error(data.message || `Erreur API pour ${type}`);
        }
        return Array.isArray(data) ? data : (data && Array.isArray(data.data) ? data.data : []);
    }

    function sta_valeur(row, cle, fallback = 0) {
        if (!row || row[cle] === null || row[cle] === undefined || row[cle] === '') return fallback;
        return row[cle];
    }

    async function sta_affiches_statistiques(annee) {
        const panneau = document.getElementById('sta-monTablo');
        if (!panneau) return;

        // Évite d'empiler les anciens tableaux lors du changement d'année.
        panneau.replaceChildren();
        const montxt = document.createElement('textarea');
        montxt.disabled = true;
        montxt.rows = 22;
        montxt.style.width = '100%';
        montxt.value = 'Chargement des statistiques…';
        panneau.appendChild(montxt);

        try {
            const [lic, licNm1, age, ageNm1, bi, tempsBi, brevetsData, seances] = await Promise.all([
                sta_fetchStat('nblicences', annee),
                sta_fetchStat('nblicences', annee - 1),
                sta_fetchStat('licences', annee),
                sta_fetchStat('licences', annee - 1),
                sta_fetchStat('biplaces', annee),
                sta_fetchStat('bitempsvol', annee),
                sta_fetchStat('brevets', annee),
                sta_fetchStat('seances', annee)
            ]);

            const l = lic[0] || {};
            const l1 = licNm1[0] || {};
            const a = age[0] || {};
            const a1 = ageNm1[0] || {};
            const b = bi[0] || {};
            const br = brevetsData[0] || {};
            const s = seances[0] || {};

            let texteUsureBi = '';
            for (const row of tempsBi) {
                if (!row.voile || row.voile === 'TOTAL') continue;
                const heuresAnnee = Math.round(Number(row.minutes_annee || 0) / 60);
                const heuresTotal = Math.round(Number(row.minutes_total || 0) / 60);
                const nbBiplaces = Number(row.total_biplaces || 0);
                texteUsureBi += `\n\t\t${row.voile} : ${heuresAnnee} heures sur l'année, ${heuresTotal} heures au total, ${nbBiplaces} biplaces.`;
            }

            const jourecole = sta_valeur(s, 'total_seance', 0);
            const joursvoles = sta_valeur(s, 'total_seance_avec_vols', 0);
            const vole = Number(sta_valeur(s, 'vols_eleves', 0));
            const volp = Number(sta_valeur(s, 'vols_pilotes', 0));

            const texte = `⚈ Nombre de licenciés sur l'année ${annee} : ${sta_valeur(l, 'total', 0)} dont :\n\t${sta_valeur(l, 'nb_A', 0)} licences annuelles\n\t${sta_valeur(l, 'nb_CC', 0)} licences club seul\n\t${sta_valeur(l, 'nb_L', 0)} licences loisir.\n
⚈ Nombre de licenciés sur l'année ${annee - 1} : ${sta_valeur(l1, 'total', 0)} dont :\n\t${sta_valeur(l1, 'nb_A', 0)} licences annuelles\n\t${sta_valeur(l1, 'nb_CC', 0)} licences club seul\n\t${sta_valeur(l1, 'nb_L', 0)} licences loisir.\n
⚈ Répartition des licenciés selon leur âge (${annee}) : ${sta_valeur(a, 'nb_veterans', 0)} vétérans, ${sta_valeur(a, 'nb_seniors', 0)} séniors, ${sta_valeur(a, 'nb_juniors', 0)} juniors, ${sta_valeur(a, 'nb_cadets', 0)} cadets et ${sta_valeur(a, 'nb_minimes', 0)} minimes.\n
⚈ Répartition des licenciés selon leur âge (${annee - 1}) : ${sta_valeur(a1, 'nb_veterans', 0)} vétérans, ${sta_valeur(a1, 'nb_seniors', 0)} séniors, ${sta_valeur(a1, 'nb_juniors', 0)} juniors, ${sta_valeur(a1, 'nb_cadets', 0)} cadets et ${sta_valeur(a1, 'nb_minimes', 0)} minimes.\n
⚈ Nombre de biplaces sur la période : ${sta_valeur(b, 'total', 0)} dont ${sta_valeur(b, 'nb_Decouverte', 0)} découverte, ${sta_valeur(b, 'nb_Pedagogique', 0)} pédagogiques et ${sta_valeur(b, 'nb_QBI', 0)} qualifications biplaces.\n
⚈ Nombre de brevets délivrés sur la période : ${sta_valeur(br, 'total', 0)} dont ${sta_valeur(br, 'nb_A1', 0)} brevets A1, ${sta_valeur(br, 'nb_A2', 0)} brevets A2, ${sta_valeur(br, 'nb_B', 0)} brevets B, ${sta_valeur(br, 'nb_C', 0)} brevets C, ${sta_valeur(br, 'nb_QBI', 0)} brevets Q-Bi et ${sta_valeur(br, 'nb_MF', 0)} moniteurs fédéraux.\n
⚈ Nombre de jours école : ${jourecole}, avec vols élèves : ${joursvoles}. Nombre de dimanches possibles : ${nombreDimanches(annee)}.\n
⚈ Vols pendant les jours d'école : ${vole} pour les élèves et ${volp} pour les pilotes présents, soit ${vole + volp} au total.\n
⚈ Usure des biplaces : ${texteUsureBi}\n`;

            montxt.value = texte;
        } catch (error) {
            console.error('Erreur statistiques :', error);
            montxt.value = 'Impossible de charger les statistiques.\n' + (error.message || 'Erreur inconnue');
        }
    }

    function nombreDimanches(annee) {
        let nb = 0;
        const date = new Date(annee, 0, 1);
        while (date.getDay() !== 0) date.setDate(date.getDate() + 1);
        while (date.getFullYear() === annee) {
            nb++;
            date.setDate(date.getDate() + 7);
        }
        if (annee === new Date().getFullYear()) return `${nombreDeDimanchesDepuisJanvier()} / ${nb}`;
        return nb;
    }

    function nombreDeDimanchesDepuisJanvier() {
        const aujourdHui = new Date();
        const date = new Date(aujourdHui.getFullYear(), 0, 1);
        while (date.getDay() !== 0) date.setDate(date.getDate() + 1);
        let nbDimanches = 0;
        while (date <= aujourdHui) {
            nbDimanches++;
            date.setDate(date.getDate() + 7);
        }
        return nbDimanches;
    }
</script>
