
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>My Hobbies</title>

<style>
* { box-sizing: border-box; }

body {
    font-family: Arial, sans-serif;
    background: #f3f4f6;
    margin: 0;
    padding: 35px 15px;
    color: #333;
}

.container {
    max-width: 750px;
    margin: auto;
    background: white;
    padding: 30px;
    border-radius: 12px;
    box-shadow: 0 3px 15px #00000012;
}

h1, h2 { text-align: center; }

h1 { color: #34495e; }

.section {
    background: #f8f9fa;
    padding: 20px;
    margin: 20px 0;
    border-radius: 8px;
}

input:not([type="checkbox"]) {
    display: block;
    width: 100%;
    padding: 12px;
    margin: 12px 0;
    border: 1px solid #ccc;
    border-radius: 6px;
}

button {
    padding: 11px 18px;
    margin: 6px 0;
    border: none;
    border-radius: 6px;
    background: #34495e;
    color: white;
    cursor: pointer;
}

button:hover { background: #263747; }

.switch {
    background: transparent;
    color: #34495e;
    text-decoration: underline;
}

.hobby {
    display: inline-block;
    padding: 10px;
    margin: 5px;
    background: white;
    border-radius: 6px;
}

#app, #loginForm { display: none; }

#message {
    text-align: center;
    font-weight: bold;
    margin-top: 15px;
}
</style>
</head>

<body>
<div class="container">

<h1>My Hobbies</h1>

<div id="auth">

    <div class="section" id="registerForm">
        <h2>Créer un compte</h2>

        <input id="newUser" placeholder="Username">
        <input id="newPass" type="password" placeholder="Mot de passe">

        <button onclick="register()">S'inscrire</button>

        <p>Tu as déjà un compte ?</p>
        <button class="switch" onclick="showLogin()">Se connecter</button>
    </div>

    <div class="section" id="loginForm">
        <h2>Connexion</h2>

        <input id="user" placeholder="Username">
        <input id="pass" type="password" placeholder="Mot de passe">

        <button onclick="login()">Se connecter</button>

        <p>Tu n'as pas encore de compte ?</p>
        <button class="switch" onclick="showRegister()">Créer un compte</button>
    </div>

</div>

<div id="app">

    <h2 id="welcome"></h2>

    <button onclick="logout()">Déconnexion</button>

    <div class="section" id="userArea">
        <h2>Choisis tes hobbies</h2>

        <div id="hobbies"></div>

        <button onclick="saveHobbies()">Enregistrer mes choix</button>

        <h3>Mes hobbies</h3>
        <ul id="myHobbies"></ul>
    </div>

    <div class="section" id="adminArea" style="display:none">
        <h2>Espace administrateur</h2>
        <h3>Statistiques</h3>
        <div id="stats"></div>
    </div>

</div>

<p id="message"></p>

</div>

<script>
const API = "/my-hobbies/api/";

function request(method, route, data, callback) {
    let xhr = new XMLHttpRequest();

    xhr.open(method, API + route, true);
    xhr.setRequestHeader("Content-Type", "application/json");

    xhr.onload = function() {
        let result = {};

        try {
            result = JSON.parse(xhr.responseText);
        } catch(e) {
            result = {message: "Réponse invalide du serveur"};
        }

        callback(xhr.status, result);
    };

    xhr.onerror = function() {
        showMessage("Erreur de communication avec le serveur.");
    };

    xhr.send(data ? JSON.stringify(data) : null);
}

function showMessage(message) {
    document.getElementById("message").textContent = message;
}

function showRegister() {
    document.getElementById("registerForm").style.display = "block";
    document.getElementById("loginForm").style.display = "none";
    showMessage("");
}

function showLogin() {
    document.getElementById("registerForm").style.display = "none";
    document.getElementById("loginForm").style.display = "block";
    showMessage("");
}

function register() {
    let username = document.getElementById("newUser").value.trim();
    let password = document.getElementById("newPass").value;

    if (!username || !password) {
        showMessage("Remplis tous les champs.");
        return;
    }

    request("POST", "users", {
        username: username,
        password: password
    }, function(status, data) {

        if (status !== 201) {
            showMessage(data.message || "Erreur d'inscription.");
            return;
        }

        // Connexion automatique après inscription
        request("POST", "login", {
            username: username,
            password: password
        }, function(loginStatus, loginData) {
            if (loginStatus === 200) {
                showMessage("Inscription réussie !");
                loadApp(loginData);
            } else {
                showMessage("Compte créé. Connecte-toi maintenant.");
                showLogin();
                document.getElementById("user").value = username;
            }
        });
    });
}

function login() {
    let username = document.getElementById("user").value.trim();
    let password = document.getElementById("pass").value;

    if (!username || !password) {
        showMessage("Remplis tous les champs.");
        return;
    }

    request("POST", "login", {
        username: username,
        password: password
    }, function(status, data) {
        if (status === 200) {
            loadApp(data);
        } else {
            showMessage(data.message || "Identifiants incorrects.");
        }
    });
}


   
function loadApp(user) {
    document.getElementById("auth").style.display = "none";
    document.getElementById("app").style.display = "block";

    document.getElementById("welcome").textContent =
        "Bienvenue " + user.username;

    // Tous les comptes peuvent choisir leurs hobbies
    document.getElementById("userArea").style.display = "block";

    if (user.role === "admin") {
        document.getElementById("adminArea").style.display = "block";
        loadStats();
    } else {
        document.getElementById("adminArea").style.display = "none";
    }

    loadHobbies();
}




function loadHobbies() {
    request("GET", "hobbies", null, function(status, hobbies) {

        if (status !== 200 || !Array.isArray(hobbies)) {
            showMessage("Erreur de chargement des hobbies.");
            return;
        }

        request("GET", "selections", null, function(s, selected) {

            if (s !== 200 || !Array.isArray(selected)) {
                console.error("Réponse selections :", selected);
                showMessage("Erreur de récupération de tes sélections.");
                return;
            }

            let ids = selected.map(h => Number(h.id));

            let container = document.getElementById("hobbies");
            container.innerHTML = "";

            hobbies.forEach(function(h) {
                let label = document.createElement("label");
                label.className = "hobby";

                let checkbox = document.createElement("input");
                checkbox.type = "checkbox";
                checkbox.value = h.id;
                checkbox.checked = ids.includes(Number(h.id));

                label.appendChild(checkbox);
                label.appendChild(document.createTextNode(" " + h.nom));

                container.appendChild(label);
            });

            showMyHobbies(selected);
        });
    });
}


function showMyHobbies(list) {
    let ul = document.getElementById("myHobbies");
    ul.innerHTML = "";

    list.forEach(function(h) {
        let li = document.createElement("li");
        li.textContent = h.nom;
        ul.appendChild(li);
    });
}

function saveHobbies() {
    let ids = Array.from(
        document.querySelectorAll("#hobbies input:checked")
    ).map(input => Number(input.value));

    request("PUT", "selections", {
        hobby_ids: ids
    }, function(status, data) {

        showMessage(data.message || "Erreur d'enregistrement.");

        if (status === 200) {
            loadHobbies();
        }
    });
}

function loadStats() {
    request("GET", "stats", null, function(status, data) {

        if (status !== 200) {
            showMessage(data.message || "Erreur de chargement des statistiques.");
            return;
        }

        let html = "<h3>Nombre total d'utilisateurs : " +
            data.total_users + "</h3>";

        html += "<h3>Popularité des hobbies</h3><ul>";

        data.hobbies.forEach(function(h) {
            html += "<li>" + h.nom + " : " +
                h.total + " utilisateur(s)</li>";
        });

        html += "</ul>";

        document.getElementById("stats").innerHTML = html;
    });
}

function logout() {
    request("POST", "logout", null, function(status, data) {
        location.reload();
    });
}

// Afficher l'inscription au démarrage
showRegister();
</script>

</body>
</html>
