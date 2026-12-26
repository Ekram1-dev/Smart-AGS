
const API = "utilisateurs.php";

let utilisateurs = [];
let entreprises = [];
let roles = [];
let utilisateurEnModification = null;

const form = document.getElementById("formUtilisateur");
const liste = document.getElementById("listeUtilisateurs");
const recherche = document.getElementById("rechercheUtilisateur");
const formGrid = form.querySelector(".form-grid");

const passwordGroup = document.createElement("div");
passwordGroup.className = "form-group";

passwordGroup.innerHTML = `
    <label for="motDePasseUtilisateur">Mot de passe</label>
    <input
        type="password"
        id="motDePasseUtilisateur"
        minlength="8"
        placeholder="Minimum 8 caractères"
    >
`;

formGrid.appendChild(passwordGroup);
function securiser(texte) {
    const div = document.createElement("div");
    div.textContent = texte ?? "";
    return div.innerHTML;
}
async function appelerAPI(action = "GET", donnees = null) {
    const options = {
        method: action,
        credentials: "same-origin",
        headers: {}
    };

    if (donnees) {
        options.headers["Content-Type"] = "application/json";
        options.body = JSON.stringify(donnees);
    }

    const response = await fetch(API, options);
    const resultat = await response.json();

    if (!response.ok || !resultat.success) {
        throw new Error(resultat.message || "Erreur serveur");
    }

    return resultat;
}
async function chargerUtilisateurs() {
    try {
        const resultat = await appelerAPI();

        utilisateurs = resultat.data.utilisateurs;
        entreprises = resultat.data.entreprises;
        roles = resultat.data.roles;

        chargerEntreprises();
        chargerRoles();
        afficherUtilisateurs();
        afficherStatistiques(resultat.data.stats);

    } catch (erreur) {
        console.error(erreur);
        alert("Erreur : " + erreur.message);
    }
}
function chargerEntreprises() {
    const select = document.getElementById("entrepriseUtilisateur");

    select.innerHTML = `
        <option value="">Choisir une entreprise</option>
    `;

    entreprises.forEach(entreprise => {
        const option = document.createElement("option");
        option.value = entreprise.id;
        option.textContent = entreprise.nom;
        select.appendChild(option);
    });
    if (entreprises.length === 1) {
        select.value = entreprises[0].id;
    }
}
function chargerRoles() {
    const select = document.getElementById("roleUtilisateur");

    select.innerHTML = `
        <option value="">Choisir un rôle</option>
    `;

    roles.forEach(role => {
        const option = document.createElement("option");
        option.value = role.id;
        option.textContent = role.nom;
        select.appendChild(option);
    });
}
function afficherStatistiques(stats) {
    document.getElementById("totalUtilisateurs").textContent =
        stats.total;

    document.getElementById("utilisateursActifs").textContent =
        stats.actifs;

    document.getElementById("utilisateursInactifs").textContent =
        stats.inactifs;
}
function afficherUtilisateurs(filtre = "") {
    liste.innerHTML = "";

    const resultat = utilisateurs.filter(u => {
        const texte = [
            u.nom,
            u.email,
            u.telephone,
            u.role,
            u.entreprise
        ].join(" ").toLowerCase();

        return texte.includes(filtre.toLowerCase());
    });

    if (resultat.length === 0) {
        liste.innerHTML = `
            <tr>
                <td colspan="7">Aucun utilisateur trouvé.</td>
            </tr>
        `;
        return;
    }

    resultat.forEach(u => {
        const ligne = document.createElement("tr");

        const valeurs = [
            u.nom,
            u.email,
            u.telephone,
            u.role,
            u.entreprise,
            u.statut === "actif" ? "Actif" : "Inactif"
        ];

        valeurs.forEach((valeur, index) => {
            const td = document.createElement("td");

            if (index === 3) {
                const badge = document.createElement("span");
                badge.className = "role-badge";
                badge.textContent = valeur;
                td.appendChild(badge);
            } else {
                td.textContent = valeur ?? "";
            }

            ligne.appendChild(td);
        });

        const actions = document.createElement("td");

        const modifier = document.createElement("button");
        modifier.textContent = "Modifier";
        modifier.className = "action-btn edit-btn";
        modifier.addEventListener("click", () => {
            modifierUtilisateur(u.id);
        });

        const supprimer = document.createElement("button");
        supprimer.textContent = "Supprimer";
        supprimer.className = "action-btn delete-btn";
        supprimer.addEventListener("click", () => {
            supprimerUtilisateur(u.id);
        });

        actions.append(modifier, supprimer);
        ligne.appendChild(actions);

        liste.appendChild(ligne);
    });
}
form.addEventListener("submit", async function(event) {
    event.preventDefault();

    const nom = document.getElementById("nomUtilisateur").value.trim();
    const email = document.getElementById("emailUtilisateur").value.trim();
    const telephone = document.getElementById("telephoneUtilisateur").value.trim();
    const roleId = document.getElementById("roleUtilisateur").value;
    const entrepriseId = document.getElementById("entrepriseUtilisateur").value;
    const statut = document.getElementById("statutUtilisateur").value.toLowerCase();
    const motDePasse = document.getElementById("motDePasseUtilisateur").value;

    if (!nom || !email || !roleId || !entrepriseId) {
        alert("Veuillez remplir les champs obligatoires.");
        return;
    }

    if (utilisateurEnModification === null && motDePasse.length < 8) {
        alert("Le mot de passe doit contenir au moins 8 caractères.");
        return;
    }

    const donnees = {
        action: utilisateurEnModification === null ? "ajouter" : "modifier",
        nom,
        email,
        telephone,
        role_id: Number(roleId),
        entreprise_id: Number(entrepriseId),
        statut
    };

    if (utilisateurEnModification === null) {
        donnees.mot_de_passe = motDePasse;
    } else {
        donnees.id = utilisateurEnModification;
    }

    try {
        const resultat = await appelerAPI("POST", donnees);

        alert(resultat.message);

        reinitialiserFormulaire();
        await chargerUtilisateurs();

    } catch (erreur) {
        alert(erreur.message);
    }
});
function modifierUtilisateur(id) {
    const u = utilisateurs.find(user => Number(user.id) === Number(id));

    if (!u) return;

    utilisateurEnModification = Number(id);

    document.getElementById("nomUtilisateur").value = u.nom;
    document.getElementById("emailUtilisateur").value = u.email;
    document.getElementById("telephoneUtilisateur").value = u.telephone ?? "";
    document.getElementById("roleUtilisateur").value = u.role_id;
    document.getElementById("entrepriseUtilisateur").value = u.entreprise_id;
    document.getElementById("statutUtilisateur").value = u.statut;

    document.getElementById("motDePasseUtilisateur").required = false;
    document.getElementById("motDePasseUtilisateur").value = "";

    document.getElementById("motDePasseUtilisateur").placeholder =
        "Laisser vide pour conserver le mot de passe actuel";

    document.getElementById("btnUtilisateur").textContent =
        "Enregistrer les modifications";

    window.scrollTo({ top: 0, behavior: "smooth" });
}
async function supprimerUtilisateur(id) {
    if (!confirm("Voulez-vous vraiment supprimer cet utilisateur ?")) {
        return;
    }

    try {
        const resultat = await appelerAPI("POST", {
            action: "supprimer",
            id: Number(id)
        });

        alert(resultat.message);
        await chargerUtilisateurs();

    } catch (erreur) {
        alert(erreur.message);
    }
}
function reinitialiserFormulaire() {
    utilisateurEnModification = null;

    form.reset();

    document.getElementById("btnUtilisateur").textContent =
        "Ajouter l'utilisateur";

    document.getElementById("motDePasseUtilisateur").required = true;

    document.getElementById("motDePasseUtilisateur").placeholder =
        "Minimum 8 caractères";

    if (entreprises.length === 1) {
        document.getElementById("entrepriseUtilisateur").value =
            entreprises[0].id;
    }
}
recherche.addEventListener("input", function() {
    afficherUtilisateurs(this.value);
});
chargerUtilisateurs();
