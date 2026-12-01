<script>
    function lbi_init_controls() {
        const today = new Date();
        const yyyy = today.getFullYear();
        const datedu = document.getElementById('lbi-datedu');
        const dateau = document.getElementById('lbi-dateau');
        if (!datedu || !dateau) return;

        const memorydu = localStorage.getItem('active_biplaces_du');
        const memoryau = localStorage.getItem('active_biplaces_au');
        if (memorydu && memoryau) {
            datedu.value = memorydu;
            dateau.value = memoryau;
        } else {
            datedu.value = yyyy + '-01-01';
            dateau.value = yyyy + '-12-31';
        }
        lbi_maj_datas(datedu.value, dateau.value);
    }

    function lbi_init_events() {
        const datedu = document.getElementById('lbi-datedu');
        const dateau = document.getElementById('lbi-dateau');
        const btnclose = document.getElementById('lbi-btnclose');

        if (datedu && dateau) {
            datedu.addEventListener('change', () => lbi_maj_datas(datedu.value, dateau.value));
            dateau.addEventListener('change', () => lbi_maj_datas(datedu.value, dateau.value));
        }
        if (btnclose) btnclose.addEventListener('click', () => { location.href = 'index.php?menu=0'; });
    }

    async function lbi_maj_datas(du, au) {
        const monTablo = document.getElementById('lbi-monTablo');
        if (!du || !au || du > au) {
            console.error('Dates de recherche invalides.');
            return;
        }
        try {
            const response = await fetch('/apis/apiactivites.php?type=listebiplaces', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-API-KEY': API_KEY },
                body: JSON.stringify({ du, au, action: 'GET' })
            });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
            const data = await response.json();
            if (!data || data.success !== true || !Array.isArray(data.data)) {
                throw new Error(data?.message || 'Réponse API inattendue.');
            }
            lbi_affiche_liste(data.data);
        } catch (error) {
            console.error('Erreur de chargement des biplaces :', error);
            // On conserve la liste déjà affichée en cas d'erreur.
        }
    }

    function lbi_affiche_liste(data) {
        const monTablo = document.getElementById('lbi-monTablo');
        if (!monTablo) return;
        monTablo.querySelectorAll('tr[id^="tr"]').forEach(tr => tr.remove());
        if (!Array.isArray(data)) return;

        data.forEach(item => {
            if (!item || item.biid == null) return;
            const tr = document.createElement('tr');
            const td1 = document.createElement('td');
            const td2 = document.createElement('td');
            tr.className = 'lbi-ligne';
            tr.id = 'tr' + String(item.biid);
            tr.addEventListener('click', () => lbi_save_liste(String(item.biid)));

            td1.id = 'td1' + String(item.biid);
            td1.textContent = typeof glo_jsdateenfrancais === 'function'
                ? glo_jsdateenfrancais(String(item.bidate)).toLowerCase()
                : String(item.bidate ?? '');
            td1.style.width = '300px';
            td2.id = 'td2' + String(item.biid);
            td2.textContent = String(item.bipilote ?? '') + ' / ' + String(item.binom ?? '');

            tr.appendChild(td1);
            tr.appendChild(td2);
            monTablo.appendChild(tr);
        });
    }

    function lbi_save_liste(id) {
        const datedu = document.getElementById('lbi-datedu');
        const dateau = document.getElementById('lbi-dateau');
        if (datedu && dateau) {
            localStorage.setItem('active_biplaces_du', datedu.value);
            localStorage.setItem('active_biplaces_au', dateau.value);
        }
        localStorage.setItem('active_biid', String(id));
        localStorage.setItem('active_page', 'listebiplaces.php');
        lbi_affiche_biplace(id);
    }

    function lbi_affiche_biplace(id) {
        sessionStorage.setItem('retourBiplace', '1');
        window.location.href = '/includes/index.php?menu=9&id=' + encodeURIComponent(id);
    }
</script>
