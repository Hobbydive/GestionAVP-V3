// =====================================================
// POPUP GLOBAL
// =====================================================

let popupCallbackFermeture = null;

function ouvrirPopup(url, callbackFermeture = null) {

    const overlay = document.getElementById('popupOverlay');
    const frame = document.getElementById('popupFrame');
    const container = document.querySelector('.popup-container');

    // Callback spécifique à l’appelant, facultatif
    popupCallbackFermeture = typeof callbackFermeture === 'function' ? callbackFermeture : null;

    // Réinitialisation
    frame.style.width = '10px';
    frame.style.height = '10px';

    frame.onload = function () {

        try {

            const doc = frame.contentDocument;
            const cadre = doc.querySelector('.form-container');

            if (cadre) {

                const rect = cadre.getBoundingClientRect();

                let largeur = rect.width;
                let hauteur = rect.height;

                // Limites de l'écran
                largeur = Math.min(largeur, window.innerWidth * 0.95);
                hauteur = Math.min(hauteur, window.innerHeight * 0.95);

                frame.style.width = largeur + 'px';
                frame.style.height = hauteur + 'px';

            }

        } catch (e) {

            console.log("Erreur de calcul des dimensions du popup", e);

        }

    };

    frame.src = url;

    overlay.classList.add('active');

    document.body.style.overflow = 'hidden';
}


// =====================================================
// FERMER POPUP
// =====================================================

function fermerPopup() {

    const overlay = document.getElementById('popupOverlay');
    const frame = document.getElementById('popupFrame');

    overlay.classList.remove('active');

    frame.src = 'about:blank';

    document.body.style.overflow = '';

    // Exécuter le callback une seule fois, après la fermeture
    const callback = popupCallbackFermeture;
    popupCallbackFermeture = null;

    if (callback) {
        Promise.resolve().then(() => callback()).catch(error =>
            console.error('Erreur callback fermeture popup :', error)
        );
    }
}


// =====================================================
// CLIC SUR LE FOND
// =====================================================

document.addEventListener('click', function (event) {

    const overlay = document.getElementById('popupOverlay');

    if (event.target === overlay) {
        fermerPopup();
    }

});


// =====================================================
// ESCAPE
// =====================================================

document.addEventListener('keydown', function (event) {

    if (event.key === 'Escape') {
        fermerPopup();
    }

});