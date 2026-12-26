
let produits = [];
let indexModification = null;
async function chargerProduits() {
    try {
        const response = await fetch("produits.php");
        const data = await response.json();

        if (!response.ok || !data.success) {
            alert(data.message || "Erreur lors du chargement.");
            return;
        }

        produits = data.produits.map(p => ({
            ...p,
            id: Number(p.id),
            achat: Number(p.achat),
            vente: Number(p.vente),
            quantite: Number(p.quantite),
            seuil: Number(p.seuil),
            categorie: p.categorie || ""
        }));

        afficherProduits();

    } catch (error) {
        console.error(error);
        alert("Impossible de charger les produits.");
    }
}


function afficherProduits() {
    const liste = document.getElementById("listeProduits");
    const recherche = document.getElementById("recherche").value.toLowerCase();

    liste.innerHTML = "";

    let normal = 0;
    let faible = 0;
    let rupture = 0;

    produits.forEach((p, index) => {

        if (p.quantite === 0) rupture++;
        else if (p.quantite <= p.seuil) faible++;
        else normal++;

        if (
            !p.nom.toLowerCase().includes(recherche) &&
            !p.reference.toLowerCase().includes(recherche)
        ) {
            return;
        }

        let etat = "";

        if (p.quantite === 0) {
            etat = '<span class="status danger">Rupture</span>';
        } else if (p.quantite <= p.seuil) {
            etat = '<span class="status low">Stock faible</span>';
        } else {
            etat = '<span class="status normal">Normal</span>';
        }

        liste.innerHTML += `
            <tr>
                <td>${p.reference}</td>
                <td>${p.nom}</td>
                <td>${p.categorie}</td>
                <td>${p.achat} DH</td>
                <td>${p.vente} DH</td>
                <td>${p.quantite}</td>
                <td>${etat}</td>
                <td>
                    <button class="btn-edit"
                        onclick="modifierProduit(${index})">
                        Modifier
                    </button>

                    <button class="btn-delete"
                        onclick="supprimerProduit(${index})">
                        Supprimer
                    </button>
                </td>
            </tr>
        `;
    });

    document.getElementById("totalProduits").textContent = produits.length;
    document.getElementById("stockNormal").textContent = normal;
    document.getElementById("stockFaible").textContent = faible;
    document.getElementById("stockRupture").textContent = rupture;

    document.getElementById("messageVide").style.display =
        liste.innerHTML === "" ? "block" : "none";
}
function ouvrirFormulaire() {
    document.getElementById("productForm").style.display = "block";
}

function fermerFormulaire() {
    document.getElementById("productForm").style.display = "none";
    document.getElementById("formProduit").reset();

    indexModification = null;

    document.getElementById("formTitle").textContent =
        "Ajouter un nouveau produit";
}
document.getElementById("formProduit").addEventListener("submit", async function(e) {

    e.preventDefault();

    const produit = {
        reference: document.getElementById("reference").value.trim(),
        nom: document.getElementById("nom").value.trim(),
        categorie: document.getElementById("categorie").value,
        achat: Number(document.getElementById("prixAchat").value),
        vente: Number(document.getElementById("prixVente").value),
        quantite: Number(document.getElementById("quantite").value),
        seuil: Number(document.getElementById("seuil").value)
    };

    if (
        !produit.reference ||
        !produit.nom ||
        !produit.categorie ||
        produit.achat < 0 ||
        produit.vente < produit.achat ||
        produit.quantite < 0 ||
        produit.seuil < 0
    ) {
        alert("Veuillez vérifier les informations saisies.");
        return;
    }

    try {

        let methode = "POST";

        if (indexModification !== null) {
            produit.id = produits[indexModification].id;
            methode = "PUT";
        }

        const response = await fetch("produits.php", {
            method: methode,
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify(produit)
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            alert(data.message || "Une erreur est survenue.");
            return;
        }

        alert(data.message);

        fermerFormulaire();
        await chargerProduits();

    } catch (error) {
        console.error(error);
        alert("Impossible de contacter le serveur.");
    }
});
function modifierProduit(index) {

    const p = produits[index];

    indexModification = index;

    document.getElementById("reference").value = p.reference;
    document.getElementById("nom").value = p.nom;
    document.getElementById("categorie").value = p.categorie;
    document.getElementById("prixAchat").value = p.achat;
    document.getElementById("prixVente").value = p.vente;
    document.getElementById("quantite").value = p.quantite;
    document.getElementById("seuil").value = p.seuil;

    document.getElementById("formTitle").textContent =
        "Modifier le produit";

    ouvrirFormulaire();
}

async function supprimerProduit(index) {

    const p = produits[index];

    const confirmation = confirm(
        "Voulez-vous vraiment supprimer le produit " + p.nom + " ?"
    );

    if (!confirmation) {
        return;
    }

    try {

        const response = await fetch("produits.php", {
            method: "DELETE",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify({
                id: p.id
            })
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            alert(data.message || "Erreur lors de la suppression.");
            return;
        }

        alert(data.message);

        await chargerProduits();

    } catch (error) {
        console.error(error);
        alert("Impossible de contacter le serveur.");
    }
}
document.getElementById("recherche").addEventListener("input", afficherProduits);
document.addEventListener("DOMContentLoaded", function() {
    chargerProduits();
});

console.log("Smart-AGS : Gestion des produits activée !");
