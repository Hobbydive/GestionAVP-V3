<header class="app-header">

    <div class="app-brand">
        <div class="logo-icon">
            <img src="/images/logo.png" alt="Logo">
        </div>

        <span class="app-title"><?= NOM_APPLICATION ?></span>
    </div>

    <button class="menu-toggle"
            id="menuToggle"
            aria-label="Ouvrir le menu"
            aria-expanded="false">
        <span></span>
        <span></span>
        <span></span>
    </button>

    <nav class="app-nav" id="appNav">

        <!-- <a href="/includes/index.php" class="nav-link active">
            <i class="fa-solid fa-house"></i>
            Accueil
        </a> -->

        <div class="nav-dropdown">
            <button class="nav-link dropdown-toggle">
                <i class="fa-solid fa-folder"></i>
                Membres
                <i class="fa-solid fa-chevron-down arrow"></i>
            </button>

            <div class="dropdown-menu">
                <a href="index.php?menu=1&id=0">Nouveau</a>
                <a href="index.php?menu=2">Rechercher</a>
                <a href="index.php?menu=3">Listes</a>
            </div>
        </div>

        <div class="nav-dropdown">
            <button class="nav-link dropdown-toggle">
                <i class="fa-solid fa-folder"></i>
                École
                <i class="fa-solid fa-chevron-down arrow"></i>
            </button>

            <div class="dropdown-menu">
                <a href="index.php?menu=5">Nouvelle séance </a>
                <a href="index.php?menu=7">Liste des séances</a>
                <a href="index.php?menu=8">Liste des élèves</a>
                <a href="index.php?menu=18">Liste des brevets</a>
            </div>
        </div>

        <div class="nav-dropdown">
            <button class="nav-link dropdown-toggle">
                <i class="fa-solid fa-folder"></i>
                Biplaces
                <i class="fa-solid fa-chevron-down arrow"></i>
            </button>

            <div class="dropdown-menu">
                <a href="index.php?menu=9">Nouveau</a>
                <a href="index.php?menu=10">Liste des biplaces</a>
            </div>
        </div>

        
            <!-- <i class="fa-solid fa-folder"></i>
            Statistiques
        </a> -->

        <div class="nav-dropdown">
            <button class="nav-link dropdown-toggle">
                <i class="fa-solid fa-folder"></i>
                Paramètres
                <i class="fa-solid fa-chevron-down arrow"></i>
            </button>

            <div class="dropdown-menu">
                <a href="index.php?menu=21">Liste des niveaux</a>
                <a href="index.php?menu=13">Liste des voiles biplaces</a>
                <a href="index.php?menu=14">Liste des types de météo</a>
                <a href="index.php?menu=15">Liste des sites</a>
                <a href="index.php?menu=16">Liste des catégories d'âges</a>
                <a href="index.php?menu=17">Liste des tarifs</a>
            </div>
        </div>

        <div class="nav-dropdown">
            <button class="nav-link dropdown-toggle">
                <i class="fa-solid fa-folder"></i>
                Outils
                <i class="fa-solid fa-chevron-down arrow"></i>
            </button>

            <div class="dropdown-menu">
                <a href="index.php?menu=11" class="nav-link">Statistiques</a>
                <a href="index.php?menu=12">Liste des courriels</a>
            </div>
        </div>

        <div class="nav-dropdown">
            <button class="nav-link dropdown-toggle">
                <i class="fa-solid fa-user"></i>
                Profil
                <i class="fa-solid fa-chevron-down arrow"></i>
            </button>

            <div class="dropdown-menu">
                <a href="index.php?menu=22">Modifier mon profil</a>
                <a href="index.php?menu=19">Changement de mot de passe</a>
                <a href="index.php?menu=20">Ajout d'utilisateur</a>
            </div>
        </div>

        <a href="logout.php" class="nav-link nav-logout">
            <i class="fa-solid fa-right-from-bracket"></i>
            Déconnexion
        </a>

    </nav>

</header>
