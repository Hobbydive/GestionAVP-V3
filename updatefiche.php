
<?php
if (session_id() === "") { session_start(); }
if (!isset($_SESSION['username'])) {
    header("location:" . "/login.php");
    exit();
}

    require_once  ROOT . "/admin/bdd.php";

    if (isset($_COOKIE['updatefiche']))  {   //cookie présent : modifie la fiche

     $val = $_COOKIE['updatefiche'];
     
     $mesvaleurs = explode("*", $val);   

     for ($i = 0; $i < count($mesvaleurs); $i++) 
     {
                if ($mesvaleurs[$i] == "none")
                $mesvaleurs[$i] = "";
            else
                $mesvaleurs[$i] = str_replace("'", "''", $mesvaleurs[$i]);
     }

     if ($mesvaleurs[14] == '0') $ecole = '0'; 
     else $ecole = '1';

// annuelle*Eckerlen--Vouin*Lucie*F*74540*Chainaz-les-Frasses*387*Chemin des Nants**+33/06 09 46 32 45**lucieev@icloud.com*2002-07-14*1045710*1*Aucun*2026-01-04"

    //  const requete = fitypelicence + "*" + finom + "*" + fiprenom + "*" + figenre + "*" + cp + "*" + ville + "*" +
    //         no + "*" + rue + "*" + oldcity + "*" + fitel1 + "*" + fitel2 + "*" + ficourriel + "*" +
    //         finaissance + "*" + filicence + "*" + ecole + "*" + finiveau + "*" + fidebut + "*" + fiid + "*" + adid;

     $fitypelicence = $mesvaleurs[0];
     $finom = $mesvaleurs[1];
     $fiprenom = $mesvaleurs[2];
     $figenre = $mesvaleurs[3];
     $cp= $mesvaleurs[4];
     $ville = $mesvaleurs[5];
     $no= $mesvaleurs[6];
     $rue= $mesvaleurs[7];
     $oldcity= $mesvaleurs[8];
     $fitel1= $mesvaleurs[9];
     $fitel2= $mesvaleurs[10];
     $ficourriel= $mesvaleurs[11];
     $finaissance= $mesvaleurs[12];
     $filicence= $mesvaleurs[13]; 
     $ecole= $mesvaleurs[14];
     $finiveau= $mesvaleurs[15];
     $fidebut= $mesvaleurs[16];
     $fiid= $mesvaleurs[17];
     $adid= $mesvaleurs[18];

     // Vérifier si l'adresse a été modifiée
     $requete = "SELECT * FROM adresses WHERE adid = " .$adid; 
     $res = $bdd->prepare($requete);
     $res->execute();
     //$result = 'false'; 

     // Vérifier si l'adresse a été modifiée : oui => $result = true, n'a pas été modifiée => $result = false
 
$result = false;

foreach ($res as $row) {
    if ( $ville != $row[0] || $cp != $row[1] || $no != $row[2] || $rue != $row[3] ) {
        $result = true;
        
        break; // différence trouvée → inutile de continuer
    }
}

             if ($result)   // nouvelle adresse
            {
                $requete = "SELECT MAX(adid) FROM adresses";
                
                $adid = $bdd->query($requete)->fetchColumn();
                $adid++; 
            
                $requete = "INSERT INTO adresses VALUES ('" . $ville . "', '" . $cp . "', '" .
                $no . "', '" . $rue . "', '" . $oldcity . "', '" .$adid ."')"; 
                
                $bdd->query($requete);  // insertion de la nouvelle adresse 
            }

$dbirth = explode("-", $mesvaleurs[12]);
if (count($dbirth) != 3)  $dbirth = explode("/", $mesvaleurs[12]);

$requete = "UPDATE fiches SET   finom = '" .$finom ."', 
                                fiprenom = '" .$fiprenom ."',
                                figenre = '" .$figenre ."',
                                adid = " .$adid . ",
                                fitel1 = '" .$fitel1 ."',
                                fitel2 = '" .$fitel2 ."',
                                ficourriel = '" .$ficourriel ."',
                                finaissance = '" .$finaissance ."',
                                filicence = '" .$filicence ."',
                                fidebut = '" .$fidebut ."',
                                fimembre = 'true',
                                finiveau = '" .$finiveau ."',
                                fiecole = " .$ecole .",
                                ficlub = 'True',
                                fitypelicence = '" .$fitypelicence ."'
         WHERE fiid = " . $fiid;

        $bdd->query($requete);   

        echo "<script type='text/javascript'> document.cookie = 'updatefiche=; path=/includes; expires=Thu, 01 Jan 1970 00:00:00 UTC'; </script>";  
        // echo "<script type='text/javascript'>location.reload();</script>";      
        
    }
           
?>
