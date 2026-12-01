<?php

// =====================================================
// GESTION CSRF
// =====================================================

if (session_status() === PHP_SESSION_ACTIVE) {

    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(64));
    }
}

?>

<script>

// =====================================================
// TOKEN CSRF GLOBAL
// =====================================================

window.glo_csrfToken = <?= json_encode($_SESSION['csrf_token'] ?? '') ?>;



    function glo_getCookie(name) {
        var dc = document.cookie;
        var prefix = name + "=";    
        var begin = dc.indexOf("; " + prefix); 
        if (begin == -1) {
            begin = dc.indexOf(prefix);
            if (begin != 0) return null;
        } else {
            begin += 2;
            var end = document.cookie.indexOf(";", begin);
            if (end == -1) {
                end = dc.length;
            }
        }
        // because unescape has been deprecated, replaced with decodeURI
        //return unescape(dc.substring(begin + prefix.length, end));
        return decodeURI(dc.substring(begin + prefix.length, end));
    }

    function glo_setcookie_level() {
        var myCookie = glo_getCookie("levels");

        if (myCookie === null) {
            var mySearch ='../apis/apidatas.php?type=niveaux';
            var resultat = '';
            fetch(mySearch)
                .then(function(response) {
                    response.json().then(function(data) {
                        //const monSelect = document.getElementById('fel-niveauactuel');
                        if (data.length != 0) {
                            data.forEach(item => {
                                resultat = resultat + "*" + `${item.ninom}`;
                            });
                            document.cookie = 'levels=' + resultat.slice(1) + ';path=/';
                        }
                    });
                });

        }
    }

    // -----------------------------------------------------------------------------------------------
    // affiche la date en français

    function glo_jsdateenfrancais(madate) {

        const jour = [" Dimanche ", "Lundi ", " Mardi ", " Mercredi ", " Jeudi ", " Vendredi ", " Samedi "];
        const mois = ["janvier", "février", "mars", "avril", "mai", "juin", "juillet", "août", "septembre", "octobre", "novembre", "décembre"];

        datebrute = new Date(madate);
        lejour = jour[datebrute.getDay()];

        return lejour + " " + datebrute.getDate() + " " + mois[datebrute.getMonth()] + " " + datebrute.getFullYear();

    }

    // ---------------------------------------------------------------------------------
    //

    function glo_customAlert(message, onConfirm, onCancel) {
    // --- Overlay ---
    const overlay = document.createElement("div");
    overlay.style.position = "fixed";
    overlay.style.top = "0";
    overlay.style.left = "0";
    overlay.style.width = "100%";
    overlay.style.height = "100%";
    overlay.style.background = "rgba(0,0,0,0.4)";
    overlay.style.display = "flex";
    overlay.style.alignItems = "center";
    overlay.style.justifyContent = "center";
    overlay.style.zIndex = "9999";

    // --- Box ---
    const box = document.createElement("div");
    box.style.background = "#fff";
    box.style.padding = "20px";
    box.style.borderRadius = "8px";
    box.style.minWidth = "300px";
    box.style.boxShadow = "0 4px 12px rgba(0,0,0,0.2)";
    box.style.textAlign = "center";

    // --- Label ---
    const label = document.createElement("div");
    label.textContent = message;
    label.style.marginBottom = "20px";
    label.style.fontSize = "16px";
    label.style.color = "black";

    // --- Buttons container ---
    const btnContainer = document.createElement("div");
    btnContainer.style.display = "flex";
    btnContainer.style.justifyContent = "space-between";
    btnContainer.style.gap = "10px";

    // --- Confirm button ---
    const btnOk = document.createElement("button");
    btnOk.textContent = "OK";
    btnOk.style.flex = "1";
    btnOk.style.padding = "10px";
    btnOk.style.cursor = "pointer";
    btnOk.onclick = () => {
        document.body.removeChild(overlay);
        if (onConfirm) onConfirm();
    };

    // --- Cancel button ---
    const btnCancel = document.createElement("button");
    btnCancel.textContent = "Annuler";
    btnCancel.style.flex = "1";
    btnCancel.style.padding = "10px";
    btnCancel.style.cursor = "pointer";
    btnCancel.onclick = () => {
        document.body.removeChild(overlay);
        if (onCancel) onCancel();
    };

    // Assemble
    btnContainer.appendChild(btnOk);
    btnContainer.appendChild(btnCancel);
    box.appendChild(label);
    box.appendChild(btnContainer);
    overlay.appendChild(box);
    document.body.appendChild(overlay);
}


</script>