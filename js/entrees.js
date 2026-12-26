
const API_URL = "entrees.php";

let produits = [];
let fournisseurs = [];
let entrees = [];

const formEntree = document.getElementById("formEntree");
const sectionForm = document.getElementById("entryForm");
const selectProduit = document.getElementById("produitEntree");
const selectFournisseur = document.getElementById("fournisseurEntree");
const inputQuantite = document.getElementById("quantiteEntree");
const inputPrix = document.getElementById("prixUnitaire");
const inputDate = document.getElementById("dateEntree");
const totalEntree = document.getElementById("totalEntree");
const tableau = document.getElementById("listeEntrees");
const recherche = document.getElementById("rechercheEntree");
function afficherMessage(message) {
    alert(message);
}


async function chargerDonnees() {
    try {
        const response = await fetch(API_URL);
        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || "Erreur de chargement.");
        }

        produits = data.produits || [];
        fournisseurs = data.fournisseurs || [];
        entrees = data.entrees || [];

        chargerProduits();
        chargerFournisseurs();
        afficherEntrees();
        actualiserStatistiques();

    } catch (error) {
        console.error(error);
        afficherMessage("Erreur : " + error.message);
    }
}

function chargerProduits() {
    selectProduit.innerHTML = "";

    const optionInitiale = document.createElement("option");
    optionInitiale.value = "";
    optionInitiale.textContent = "Choisir un produit";
    selectProduit.appendChild(optionInitiale);

    produits.forEach(produit => {
        const option = document.createElement("option");

        option.value = produit.id;
        option.textContent =
            `${produit.nom} (${produit.reference}) - Stock : ${produit.quantite}`;

        selectProduit.appendChild(option);
    });
}

function chargerFournisseurs() {
    selectFournisseur.innerHTML = "";

    const optionInitiale = document.createElement("option");
    optionInitiale.value = "";
    optionInitiale.textContent = "Choisir un fournisseur";
    selectFournisseur.appendChild(optionInitiale);

    fournisseurs.forEach(fournisseur => {
        const option = document.createElement("option");

        option.value = fournisseur.id;
        option.textContent = fournisseur.nom;

        selectFournisseur.appendChild(option);
    });
}

function ouvrirEntree() {
    sectionForm.style.display = "block";
    formEntree.reset();

    const maintenant = new Date();

    const annee = maintenant.getFullYear();
    const mois = String(maintenant.getMonth() + 1).padStart(2, "0");
    const jour = String(maintenant.getDate()).padStart(2, "0");

    inputDate.value = `${annee}-${mois}-${jour}`;
    totalEntree.textContent = "0.00 DH";
}


function fermerEntree() {
    sectionForm.style.display = "none";
    formEntree.reset();
    totalEntree.textContent = "0.00 DH";
}

function calculerTotal() {
    const quantite = Number(inputQuantite.value) || 0;
    const prix = Number(inputPrix.value) || 0;

    const total = quantite * prix;

    totalEntree.textContent = total.toFixed(2) + " DH";
}

selectProduit.addEventListener("change", function () {
    const produit = produits.find(
        p => Number(p.id) === Number(this.value)
    );

    if (produit) {
        inputPrix.value = Number(produit.prix_achat || 0).toFixed(2);
    } else {
        inputPrix.value = "";
    }

    calculerTotal();
});

inputQuantite.addEventListener("input", calculerTotal);
inputPrix.addEventListener("input", calculerTotal);



formEntree.addEventListener("submit", async function (event) {
    event.preventDefault();

    const donnees = {
        produit_id: Number(selectProduit.value),
        fournisseur_id: Number(selectFournisseur.value),
        quantite: Number(inputQuantite.value),
        prix_unitaire: Number(inputPrix.value),
        date_entree: inputDate.value
    };

    if (
        !donnees.produit_id ||
        !donnees.fournisseur_id ||
        !Number.isInteger(donnees.quantite) ||
        donnees.quantite <= 0 ||
        !Number.isFinite(donnees.prix_unitaire) ||
        donnees.prix_unitaire < 0 ||
        !donnees.date_entree
    ) {
        afficherMessage("Veuillez remplir correctement tous les champs.");
        return;
    }

    try {
        const response = await fetch(API_URL, {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify(donnees)
        });

        const data = await response.json();

        if (!response.ok || !data.success) {
            throw new Error(data.message || "Erreur d'enregistrement.");
        }

        afficherMessage(data.message);

        fermerEntree();

        await chargerDonnees();

    } catch (error) {
        console.error(error);
        afficherMessage("Erreur : " + error.message);
    }
});



function afficherEntrees(liste = entrees) {
    tableau.innerHTML = "";

    if (liste.length === 0) {
        const ligne = document.createElement("tr");
        const cellule = document.createElement("td");

        cellule.colSpan = 6;
        cellule.textContent = "Aucune entrée de stock enregistrée.";

        ligne.appendChild(cellule);
        tableau.appendChild(ligne);

        return;
    }

    liste.forEach(entree => {
        const ligne = document.createElement("tr");

        const valeurs = [
            entree.id,
            entree.produit_nom,
            entree.quantite,
            entree.fournisseur_nom || "Non renseigné",
            entree.date_entree,
            Number(entree.valeur_totale).toFixed(2) + " DH"
        ];

        valeurs.forEach(valeur => {
            const cellule = document.createElement("td");

            cellule.textContent = valeur;

            ligne.appendChild(cellule);
        });

        tableau.appendChild(ligne);
    });
}



function actualiserStatistiques() {
    const totalOperations = entrees.length;

    const totalQuantites = entrees.reduce(
        (somme, entree) => somme + Number(entree.quantite),
        0
    );

    const valeurTotale = entrees.reduce(
        (somme, entree) => somme + Number(entree.valeur_totale),
        0
    );

    document.getElementById("totalEntrees").textContent =
        totalOperations;

    document.getElementById("totalQuantites").textContent =
        totalQuantites;

    document.getElementById("valeurEntrees").textContent =
        valeurTotale.toFixed(2) + " DH";
}

recherche.addEventListener("input", function () {
    const terme = this.value.toLowerCase().trim();

    const resultats = entrees.filter(entree =>
        String(entree.id).includes(terme) ||
        String(entree.produit_nom || "").toLowerCase().includes(terme) ||
        String(entree.fournisseur_nom || "").toLowerCase().includes(terme) ||
        String(entree.date_entree || "").toLowerCase().includes(terme)
    );

    afficherEntrees(resultats);
});



chargerDonnees();
