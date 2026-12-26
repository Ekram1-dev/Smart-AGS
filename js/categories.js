let categories = [];
let indexModification = null;
async function chargerCategories() {
    try {
        const response = await fetch("categories.php");
        const data = await response.json();

        if (!response.ok || !data.success) {
            alert(data.message || "Erreur de chargement.");
            return;
        }

        categories = data.categories || [];
        afficherCategories();

    } catch (error) {
        console.error(error);
        alert("Impossible de contacter le serveur.");
    }
}
function afficherCategories() {

    const liste = document.getElementById("listeCategories");
    const recherche = document.getElementById("recherche")
        .value.toLowerCase();

    liste.innerHTML = "";

    const categoriesFiltrees = categories.filter(c =>
        c.nom.toLowerCase().includes(recherche) ||
        (c.description || "").toLowerCase().includes(recherche)
    );

    categoriesFiltrees.forEach(c => {

        liste.innerHTML += `
            <tr>
                <td>${c.id}</td>
                <td>${c.nom}</td>
                <td>${c.description || "-"}</td>
                <td>${c.date_creation || "-"}</td>

                <td>
                    <button class="btn-edit"
                        onclick="modifierCategorie(${c.id})">
                        Modifier
                    </button>

                    <button class="btn-delete"
                        onclick="supprimerCategorie(${c.id})">
                        Supprimer
                    </button>
                </td>
            </tr>
        `;
    });

    document.getElementById("totalCategories").textContent =
        categories.length;

    document.getElementById("messageVide").style.display =
        categoriesFiltrees.length === 0 ? "block" : "none";
}
function ouvrirFormulaire() {

    document.getElementById("categoryForm").style.display = "block";

    document.getElementById("formTitle").textContent =
        "Ajouter une catégorie";

    document.getElementById("formCategorie").reset();

    document.getElementById("categorieId").value = "";

    indexModification = null;
}
function fermerFormulaire() {

    document.getElementById("categoryForm").style.display = "none";

    document.getElementById("formCategorie").reset();

    document.getElementById("categorieId").value = "";

    indexModification = null;
}
document.getElementById("formCategorie").addEventListener(
    "submit", async function(e) {

        e.preventDefault();

        const categorie = {
            id: document.getElementById("categorieId").value,
            nom: document.getElementById("nom").value.trim(),
            description: document.getElementById("description").value.trim()
        };

        if (!categorie.nom) {
            alert("Veuillez saisir le nom de la catégorie.");
            return;
        }

        let methode = categorie.id ? "PUT" : "POST";

        try {

            const response = await fetch("categories.php", {
                method: methode,
                headers: {
                    "Content-Type": "application/json"
                },
                body: JSON.stringify(categorie)
            });

            const data = await response.json();

            if (!response.ok || !data.success) {
                alert(data.message || "Une erreur est survenue.");
                return;
            }

            alert(data.message);

            fermerFormulaire();

            await chargerCategories();

        } catch (error) {
            console.error(error);
            alert("Erreur de communication avec le serveur.");
        }
    }
);
function modifierCategorie(id) {

    const categorie = categories.find(c => Number(c.id) === Number(id));

    if (!categorie) {
        alert("Catégorie introuvable.");
        return;
    }

    document.getElementById("categorieId").value = categorie.id;
    document.getElementById("nom").value = categorie.nom;
    document.getElementById("description").value =
        categorie.description || "";

    document.getElementById("formTitle").textContent =
        "Modifier la catégorie";

    document.getElementById("categoryForm").style.display = "block";
}
async function supprimerCategorie(id) {

    const categorie = categories.find(c => Number(c.id) === Number(id));

    if (!categorie) return;

    const confirmation = confirm(
        "Voulez-vous vraiment supprimer la catégorie " +
        categorie.nom + " ?"
    );

    if (!confirmation) return;

    try {

        const response = await fetch("categories.php", {
            method: "DELETE",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify({ id: id })
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            alert(data.message || "Erreur lors de la suppression.");
            return;
        }

        alert(data.message);

        await chargerCategories();

    } catch (error) {
        console.error(error);
        alert("Impossible de contacter le serveur.");
    }
}
document.getElementById("recherche").addEventListener(
    "input", afficherCategories
);
document.addEventListener("DOMContentLoaded", function() {
    chargerCategories();
});

console.log("Smart-AGS : Gestion des catégories activée !");
