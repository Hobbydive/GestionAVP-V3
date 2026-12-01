<?php
?>

<link rel="manifest" href="/manifest.php">

<meta name="theme-color" content="#2563eb">

<meta name="mobile-web-app-capable" content="yes">

<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">

<link rel="apple-touch-icon" href="/images/pwa/icon-192.png">

<script>
if ('serviceWorker' in navigator) {

    window.addEventListener('load', () => {

        navigator.serviceWorker.register('/sw.js')
            .then(registration => {
                console.log('PWA enregistrée :', registration.scope);
            })
            .catch(error => {
                console.error('Erreur PWA :', error);
            });

    });

}
</script>