
let fournisseurs = [];
let fournisseurEnModification = null;

const API_URL = "fournisseurs.php";

const formFournisseur = document.getElementById("formFournisseur");

async function envoyerRequete(methode, donnees = null) {

    const options = {
        method: methode,
        headers: {
            "Content-Type": "application/json"
        }
    };

    if (donnees !== null) {
        options.body = JSON.stringify(donnees);
    }

    const reponse = await fetch(API_URL, options);

    const resultat = await reponse.json();

    if (!reponse.ok || !resultat.success) {
        throw new Error(resultat.message || "Une erreur est survenue.");
    }

    return resultat;
}
async function chargerFournisseurs() {

    try {

        const resultat = await envoyerRequete("GET");

        fournisseurs = resultat.fournisseurs.map(f => ({
            id: Number(f.id),
            nom: f.nom,
            ice: f.ice || "",
            telephone: f.telephone || "",
            email: f.email || "",
            adresse: f.adresse || "",
            typeProduits: f.type_produits || "",
            statut: f.statut
        }));

        afficherFournisseurs();

    } catch (erreur) {

        alert(erreur.message);
    }
}
function afficherFournisseurs(filtre = "") {

    const liste = document.getElementById("listeFournisseurs");

    liste.innerHTML = "";

    const resultat = fournisseurs.filter(f => {

        const informations = [
            f.nom,
            f.ice,
            f.telephone,
            f.email,
            f.adresse,
            f.typeProduits
        ].join(" ").toLowerCase();

        return informations.includes(filtre.toLowerCase());
    });

    if (resultat.length === 0) {

        liste.innerHTML = `
            <tr>
                <td colspan="8">Aucun fournisseur trouvé.</td>
            </tr>
        `;
    }

    resultat.forEach(f => {

        const ligne = document.createElement("tr");

        const valeurs = [
            f.nom,
            "-",
            f.ice || "-",
            f.telephone || "-",
            f.email || "-",
            f.typeProduits || "-",
            f.statut === "actif" ? "Actif" : "Inactif"
        ];

        valeurs.forEach(valeur => {

            const td = document.createElement("td");

            td.textContent = valeur;

            ligne.appendChild(td);
        });

        const actions = document.createElement("td");

        const modifier = document.createElement("button");

        modifier.textContent = "Modifier";
        modifier.className = "action-btn edit-btn";

        modifier.addEventListener("click", () => {
            modifierFournisseur(f.id);
        });

        const supprimer = document.createElement("button");

        supprimer.textContent = "Supprimer";
        supprimer.className = "action-btn delete-btn";

        supprimer.addEventListener("click", () => {
            supprimerFournisseur(f.id);
        });

        actions.append(modifier, supprimer);

        ligne.appendChild(actions);

        liste.appendChild(ligne);
    });
    document.getElementById("totalFournisseurs").textContent =
        fournisseurs.length;

    document.getElementById("fournisseursActifs").textContent =
        fournisseurs.filter(f => f.statut === "actif").length;
}
formFournisseur.addEventListener("submit", async function(event) {

    event.preventDefault();

    const fournisseur = {

        nom: document.getElementById("nomFournisseur").value.trim(),

        ice: document.getElementById("iceFournisseur").value.trim(),

        telephone: document.getElementById("telephoneFournisseur").value.trim(),

        email: document.getElementById("emailFournisseur").value.trim(),

        adresse: document.getElementById("adresseFournisseur").value.trim(),

        type_produits: document.getElementById("typeProduits").value.trim(),

        statut: document.getElementById("statutFournisseur").value.toLowerCase()
    };

    if (!fournisseur.nom) {
        alert("Le nom du fournisseur est obligatoire.");
        return;
    }

    try {

        if (fournisseurEnModification !== null) {

            fournisseur.id = fournisseurEnModification;

            const resultat = await envoyerRequete("PUT", fournisseur);

            alert(resultat.message);

        } else {

            const resultat = await envoyerRequete("POST", fournisseur);

            alert(resultat.message);
        }

        fournisseurEnModification = null;

        document.getElementById("btnFournisseur").textContent =
            "Ajouter le fournisseur";

        formFournisseur.reset();

        await chargerFournisseurs();

    } catch (erreur) {

        alert(erreur.message);
    }
});
function modifierFournisseur(id) {

    const f = fournisseurs.find(item => item.id === id);

    if (!f) return;

    fournisseurEnModification = id;

    document.getElementById("nomFournisseur").value = f.nom;

    document.getElementById("entrepriseFournisseur").value = "";

    document.getElementById("iceFournisseur").value = f.ice;

    document.getElementById("telephoneFournisseur").value = f.telephone;

    document.getElementById("emailFournisseur").value = f.email;

    document.getElementById("adresseFournisseur").value = f.adresse;

    document.getElementById("typeProduits").value = f.typeProduits;

    document.getElementById("statutFournisseur").value = f.statut;

    document.getElementById("btnFournisseur").textContent =
        "Enregistrer les modifications";

    window.scrollTo({
        top: 0,
        behavior: "smooth"
    });
}
async function supprimerFournisseur(id) {

    if (!confirm("Voulez-vous supprimer ce fournisseur ?")) {
        return;
    }

    try {

        const resultat = await envoyerRequete("DELETE", {
            id: id
        });

        alert(resultat.message);

        await chargerFournisseurs();

    } catch (erreur) {

        alert(erreur.message);
    }
}
document.getElementById("rechercheFournisseur")
    .addEventListener("input", function() {

        afficherFournisseurs(this.value);

    });
chargerFournisseurs();
