
const API_ENTREPRISES = "entreprises.php";

let listeEntreprises = [];
let entrepriseEnModification = null;
function securiserTexte(texte) {
    const element = document.createElement("span");
    element.textContent = texte ?? "";
    return element.innerHTML;
}

async function chargerEntreprises() {
    try {
        const reponse = await fetch(API_ENTREPRISES);
        const resultat = await reponse.json();

        if (!reponse.ok || !resultat.success) {
            throw new Error(resultat.message || "Erreur de chargement.");
        }

        listeEntreprises = resultat.entreprises || [];

        afficherEntreprises();
        actualiserStatistiques();

    } catch (erreur) {
        console.error(erreur);
        alert(erreur.message || "Impossible de charger les entreprises.");
    }
}
function afficherEntreprises() {
    const tableau = document.getElementById("listeEntreprises");

    if (!tableau) return;

    const recherche = (
        document.getElementById("rechercheEntreprise")?.value || ""
    ).toLowerCase().trim();

    const entreprisesFiltrees = listeEntreprises.filter(entreprise => {
        return (
            (entreprise.nom || "").toLowerCase().includes(recherche) ||
            (entreprise.ice || "").toLowerCase().includes(recherche) ||
            (entreprise.email || "").toLowerCase().includes(recherche)
        );
    });

    if (entreprisesFiltrees.length === 0) {
        tableau.innerHTML = `
            <tr>
                <td colspan="9" style="text-align:center;">
                    Aucune entreprise trouvée.
                </td>
            </tr>
        `;
        return;
    }

    tableau.innerHTML = entreprisesFiltrees.map(entreprise => {
        const statut = entreprise.statut === "active"
            ? "Active"
            : "Inactive";

        return `
            <tr>
                <td>${entreprise.id}</td>
                <td>${securiserTexte(entreprise.nom)}</td>
                <td>${securiserTexte(entreprise.ice || "-")}</td>
                <td>${securiserTexte(entreprise.telephone || "-")}</td>
                <td>${securiserTexte(entreprise.email || "-")}</td>
                <td>${securiserTexte(entreprise.responsable || "-")}</td>
                <td>
                    <span class="badge ${statut === "Active" ? "badge-success" : "badge-danger"}">
                        ${statut}
                    </span>
                </td>
                <td>
                    ${securiserTexte(entreprise.adresse || "-")}
                </td>
                <td>
                    <button type="button"
                        class="btn-modifier"
                        data-action="modifier"
                        data-id="${entreprise.id}">
                        Modifier
                    </button>

                    <button type="button"
                        class="btn-statut"
                        data-action="statut"
                        data-id="${entreprise.id}">
                        ${statut === "Active" ? "Désactiver" : "Activer"}
                    </button>
                </td>
            </tr>
        `;
    }).join("");
}
function actualiserStatistiques() {
    const total = listeEntreprises.length;

    const actives = listeEntreprises.filter(
        entreprise => entreprise.statut === "active"
    ).length;

    const totalElement = document.getElementById("totalEntreprises");
    const activesElement = document.getElementById("entreprisesActives");

    if (totalElement) totalElement.textContent = total;
    if (activesElement) activesElement.textContent = actives;
}
document.getElementById("formEntreprise")?.addEventListener("submit", async function(e) {
    e.preventDefault();

    const statutSaisi = document.getElementById("statutEntreprise").value;

    const donnees = {
        action: entrepriseEnModification ? "modifier" : "ajouter",
        nom: document.getElementById("nomEntreprise").value.trim(),
        ice: document.getElementById("iceEntreprise").value.trim(),
        adresse: document.getElementById("adresseEntreprise").value.trim(),
        telephone: document.getElementById("telephoneEntreprise").value.trim(),
        email: document.getElementById("emailEntreprise").value.trim(),
        responsable: document.getElementById("responsableEntreprise").value.trim(),
        statut: statutSaisi.toLowerCase()
    };

    if (entrepriseEnModification) {
        donnees.id = entrepriseEnModification;
    }

    try {
        const reponse = await fetch(API_ENTREPRISES, {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify(donnees)
        });

        const resultat = await reponse.json();

        if (!reponse.ok || !resultat.success) {
            throw new Error(resultat.message || "Une erreur est survenue.");
        }

        alert(resultat.message);

        this.reset();
        entrepriseEnModification = null;

        const bouton = document.getElementById("btnEnregistrer");
        if (bouton) bouton.textContent = "Enregistrer";

        await chargerEntreprises();

    } catch (erreur) {
        console.error(erreur);
        alert(erreur.message);
    }
});
function modifierEntreprise(id) {
    const entreprise = listeEntreprises.find(
        element => Number(element.id) === Number(id)
    );

    if (!entreprise) {
        alert("Entreprise introuvable.");
        return;
    }

    entrepriseEnModification = Number(id);

    document.getElementById("nomEntreprise").value = entreprise.nom || "";
    document.getElementById("iceEntreprise").value = entreprise.ice || "";
    document.getElementById("adresseEntreprise").value = entreprise.adresse || "";
    document.getElementById("telephoneEntreprise").value = entreprise.telephone || "";
    document.getElementById("emailEntreprise").value = entreprise.email || "";
    document.getElementById("responsableEntreprise").value = entreprise.responsable || "";

    document.getElementById("statutEntreprise").value =
        entreprise.statut === "active" ? "Active" : "Inactive";

    const bouton = document.getElementById("btnEnregistrer");
    if (bouton) bouton.textContent = "Modifier";

    document.getElementById("formEntreprise").scrollIntoView({
        behavior: "smooth",
        block: "center"
    });
}
async function changerStatutEntreprise(id) {
    const entreprise = listeEntreprises.find(
        element => Number(element.id) === Number(id)
    );

    if (!entreprise) return;

    const nouveauStatut = entreprise.statut === "active"
        ? "inactive"
        : "active";

    const confirmation = confirm(
        nouveauStatut === "inactive"
            ? "Voulez-vous désactiver cette entreprise ?"
            : "Voulez-vous activer cette entreprise ?"
    );

    if (!confirmation) return;

    try {
        const reponse = await fetch(API_ENTREPRISES, {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify({
                action: "changer_statut",
                id: Number(id),
                statut: nouveauStatut
            })
        });

        const resultat = await reponse.json();

        if (!reponse.ok || !resultat.success) {
            throw new Error(resultat.message || "Erreur de modification.");
        }

        alert(resultat.message);
        await chargerEntreprises();

    } catch (erreur) {
        console.error(erreur);
        alert(erreur.message);
    }
}
document.getElementById("listeEntreprises")?.addEventListener("click", function(e) {
    const bouton = e.target.closest("button[data-action]");

    if (!bouton) return;

    const id = Number(bouton.dataset.id);

    if (bouton.dataset.action === "modifier") {
        modifierEntreprise(id);
    }

    if (bouton.dataset.action === "statut") {
        changerStatutEntreprise(id);
    }
});
document.getElementById("rechercheEntreprise")?.addEventListener("input", afficherEntreprises);
document.addEventListener("DOMContentLoaded", chargerEntreprises);
