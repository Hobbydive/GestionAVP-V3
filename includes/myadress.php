<?php
if (session_id() === "") { session_start(); }

if (!defined('APP_ACCESS')) {
    header('Location: /includes/logout.php');
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Tutoriel JavaScript</title>
    <meta name="viewport" content="initial-scale=1.0, user-scalable=no">
    <meta charset="utf-8">
    <style>
        body {
            font-family: 'Open Sans', sans-serif;
        }
        .noresize {
            resize:none;
            z-index: 5;
            position: absolute;
            top: 100px;
            width: 270px;
        }

        .dropdown {
            border: 1px solid black;
            background-color: white;
            position: absolute;
            top: 130px;
            left: 0;
            z-index: 100;
            width: 100%;
        }
        .dropdown li {
            cursor: pointer;
            list-style-type: none;
            height: 50px;
            padding: 5px;
            display: flex;
            flex-direction: column;
        }
        .dropdown li span {
            font-weight: bold;
        }
        .dropdown li:hover {
            background-color: lightsteelblue;
        }
        .dropdown ul {
            margin: 0;
            padding: 0;
            width: 100%;
        }
        .panel {
            width: 800px;
            margin: auto;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .panel input[type=text] {
            height: 30px;
            border-radius: 5px;
            border: none;
            border: 1px solid lightgray;
            font-size: 15px;
        }
        .sep {
            margin-top: 20px;
        }
        .test {
            position: absolute;
            display: flex;
            flex-direction: column;
            justify-content: center;
            width: 278px;
            top: 155px;
            left: 240px;
        }
    </style>
</head>
<body>
    <div class="panel">
        <div class="test">
            <label class="textfindertitle" for="adresse">Saisisez votre adresse </label>
            <textarea class="noresize" name="adresse" id="adresse" rows="3"></textarea>
            <div id="selection" style="display: none;" class="dropdown">
            </div>
        </div>
    </div>
</body>
<script type="text/javascript">
    var requestURL = 'https://api-adresse.data.gouv.fr/search/?q=';
    var select = document.getElementById("selection");
    window.onload = function() {
        document.getElementById("adresse").addEventListener("input", autocompleteAdresse, false);
    };
    function displaySelection(response) {
        if (Object.keys(response.features).length > 0) {
            select.style.display = "block";
            select.removeChild(select.firstChild);
            var ul = document.createElement('ul');
            select.appendChild(ul);
            response.features.forEach(function (element) {
                var li = document.createElement('li');
                var ligneAdresse = document.createElement('span');
                var infosAdresse = document.createTextNode(element.properties.postcode + ' ' + element.properties.city);
                ligneAdresse.innerHTML = element.properties.name;
                li.onclick = function () { selectAdresse(element); };
                li.appendChild(ligneAdresse);
                li.appendChild(infosAdresse);
                ul.appendChild(li);
            });
        } else {
            select.style.display = "none";
        }
    }
    function autocompleteAdresse() {
        var inputValue = document.getElementById("adresse").value;
        if (inputValue) {
            fetch(setQuery(inputValue))
                .then(function (response) {
                    response.json().then(function (data) {
                        displaySelection(data);
                    });
                });
        } else {
            select.style.display = "none";
        }
    };
    function selectAdresse(element) {
        document.getElementById("adresse").value = element.properties.name + "\r\n" + element.properties.postcode + " " + element.properties.city;
        select.style.display = "none";
        // document.getElementById("resAdresse").value = element.properties.name;
        document.getElementById("fic-inputCP").value = element.properties.postcode;
        document.getElementById("fic-inputVille").value = element.properties.city;
   
        if (element.properties.housenumber != null)
        {document.getElementById("fic-inputNo").value = element.properties.housenumber;}
        else {document.getElementById("fic-inputNo").value = "";}

        document.getElementById("fic-inputRue").value = element.properties.street;

        
        if (element.properties.oldcity != element.properties.city)
        document.getElementById("fic-inputCommune").value = element.properties.oldcity;
        else document.getElementById("fic-inputCommune").value = "";
        if (element.properties.oldcity != null) {}
        else document.getElementById("fic-inputCommune").value = "";
        
        document.getElementById("adresse").value = "";

        // document.getElementById("CP").value = element.properties.postcode;
        // document.getElementById("Ville").value = element.properties.city;
    }
    function setQuery(value) {
        return requestURL + value + "?type=housenumber&autocomplete=1";
    }
</script>
</html>