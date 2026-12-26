
const API_URL = "ventes.php";
const formVente = document.getElementById("formVente");
const selectProduit = document.getElementById("produitVente");
const selectClient = document.getElementById("clientVente");
const prixInput = document.getElementById("prixVente");
const quantiteInput = document.getElementById("quantiteVente");
const dateInput = document.getElementById("dateVente");

const totalAPayer = document.getElementById("totalAPayer");
const stockDisponible = document.getElementById("stockDisponible");

const listeVentes = document.getElementById("listeVentes");
const rechercheVente = document.getElementById("rechercheVente");

const totalVentes = document.getElementById("totalVentes");
const quantitesVendues = document.getElementById("quantitesVendues");
const chiffreAffaires = document.getElementById("chiffreAffaires");
let produits = [];
let clients = [];
let ventes = [];

window.statistiquesVentes = {};
dateInput.value = new Date().toLocaleDateString("en-CA");
function formatDH(valeur) {
    return Number(valeur || 0).toFixed(2) + " DH";
}

function echapperHTML(texte) {
    return String(texte ?? "").replace(/[&<>"']/g, function (caractere) {
        const caracteres = {
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#039;"
        };

        return caracteres[caractere];
    });
}
async function chargerDonnees() {
    try {
        listeVentes.innerHTML = `
            <tr>
                <td colspan="10">Chargement...</td>
            </tr>
        `;

        const response = await fetch(API_URL);
        const resultat = await response.json();

        if (!response.ok || !resultat.success) {
            throw new Error(resultat.message || "Erreur de chargement.");
        }

        produits = resultat.produits || [];
        clients = resultat.clients || [];
        ventes = resultat.ventes || [];

        window.statistiquesVentes = resultat.statistiques || {};

        afficherProduits();
        afficherClients();
        afficherVentes(rechercheVente.value);
        afficherStatistiques();

    } catch (error) {
        console.error("Erreur :", error);

        listeVentes.innerHTML = `
            <tr>
                <td colspan="10">Impossible de charger les données.</td>
            </tr>
        `;

        alert("Erreur : " + error.message);
    }
}

function afficherProduits() {
    selectProduit.innerHTML = `
        <option value="">Choisir un produit</option>
    `;

    produits.forEach(function (produit) {
        const option = document.createElement("option");

        option.value = produit.id;
        option.textContent =
            produit.nom + " (Stock : " + produit.quantite + ")";

        selectProduit.appendChild(option);
    });
}


function afficherClients() {
    selectClient.innerHTML = `
        <option value="">Choisir un client</option>
    `;

    clients.forEach(function (client) {
        const option = document.createElement("option");

        option.value = client.id;
        option.textContent = client.nom;

        selectClient.appendChild(option);
    });
}
function obtenirProduitSelectionne() {
    const produitId = selectProduit.value;

    return produits.find(function (produit) {
        return Number(produit.id) === Number(produitId);
    });
}
function calculerTotal() {
    const prix = Number(prixInput.value) || 0;
    const quantite = Number(quantiteInput.value) || 0;

    const total = prix * quantite;

    totalAPayer.textContent = formatDH(total);
}
selectProduit.addEventListener("change", function () {
    const produit = obtenirProduitSelectionne();

    if (produit) {
        prixInput.value = Number(produit.prix_vente).toFixed(2);
        stockDisponible.textContent = produit.quantite;
    } else {
        prixInput.value = "";
        stockDisponible.textContent = "-";
    }

    calculerTotal();
});
quantiteInput.addEventListener("input", calculerTotal);
formVente.addEventListener("submit", async function (event) {
    event.preventDefault();

    const produitId = selectProduit.value;
    const clientId = selectClient.value;
    const quantite = Number(quantiteInput.value);
    const date = dateInput.value;

    const produit = obtenirProduitSelectionne();

    if (!produitId || !produit) {
        alert("Veuillez choisir un produit.");
        return;
    }

    if (!clientId) {
        alert("Veuillez choisir un client.");
        return;
    }

    if (!date) {
        alert("Veuillez choisir une date.");
        return;
    }

    if (!Number.isInteger(quantite) || quantite <= 0) {
        alert("Veuillez saisir une quantité valide.");
        return;
    }

    if (quantite > Number(produit.quantite)) {
        alert("Stock insuffisant !");
        return;
    }

    const bouton = formVente.querySelector('button[type="submit"]');
    const ancienTexte = bouton.innerHTML;

    bouton.disabled = true;
    bouton.textContent = "Enregistrement...";

    try {
        const response = await fetch(API_URL, {
            method: "POST",
            headers: {
                "Content-Type": "application/json"
            },
            body: JSON.stringify({
                produit_id: Number(produitId),
                client_id: Number(clientId),
                quantite: quantite,
                date_vente: date
            })
        });

        const resultat = await response.json();

        if (!response.ok || !resultat.success) {
            throw new Error(resultat.message || "Erreur lors de l'enregistrement.");
        }

        let message =
            "Vente enregistrée avec succès !\n\n" +
            "Numéro : " + (resultat.numero || "") + "\n" +
            "Total : " + formatDH(resultat.total);

        if (resultat.cout_unitaire !== undefined) {
            message +=
                "\nCUMP : " + formatDH(resultat.cout_unitaire);
        }

        if (resultat.marge !== undefined) {
            message +=
                "\nMarge : " + formatDH(resultat.marge);
        }

        alert(message);

        formVente.reset();

        dateInput.value = new Date().toLocaleDateString("en-CA");
        prixInput.value = "";
        totalAPayer.textContent = "0.00 DH";
        stockDisponible.textContent = "-";

        await chargerDonnees();

    } catch (error) {
        console.error("Erreur :", error);
        alert("Erreur : " + error.message);

    } finally {
        bouton.disabled = false;
        bouton.innerHTML = ancienTexte;
    }
});
function afficherVentes(filtre = "") {
    listeVentes.innerHTML = "";

    const recherche = filtre.toLowerCase().trim();

    const ventesFiltrees = ventes.filter(function (vente) {
        return (
            String(vente.numero || "").toLowerCase().includes(recherche) ||
            String(vente.produit_nom || "").toLowerCase().includes(recherche) ||
            String(vente.client_nom || "").toLowerCase().includes(recherche)
        );
    });

    if (ventesFiltrees.length === 0) {
        listeVentes.innerHTML = `
            <tr>
                <td colspan="10">Aucune vente trouvée.</td>
            </tr>
        `;
        return;
    }

    ventesFiltrees.forEach(function (vente) {
        const cump = Number(vente.cout_unitaire || 0);
        const quantite = Number(vente.quantite || 0);
        const prixVente = Number(vente.prix_unitaire || 0);
        const totalVente = Number(vente.sous_total || 0);
        const coutEnregistre = cump > 0;

        const coutTotal = coutEnregistre
            ? Number(vente.cout_total ?? (quantite * cump))
            : null;

        const marge = coutEnregistre
            ? Number(vente.marge ?? (totalVente - coutTotal))
            : null;

        const cumpAffiche = coutEnregistre
            ? formatDH(cump)
            : "Non enregistré";

        const coutAffiche = coutEnregistre
            ? formatDH(coutTotal)
            : "—";

        const margeAffiche = coutEnregistre
            ? formatDH(marge)
            : "—";

        const classeMarge = !coutEnregistre
            ? ""
            : marge >= 0
                ? "marge-positive"
                : "marge-negative";

        const dateVente = vente.date_vente || vente.date || "—";

        const ligne = document.createElement("tr");

        ligne.innerHTML = `
            <td>${echapperHTML(vente.numero)}</td>

            <td>${echapperHTML(vente.produit_nom)}</td>

            <td>${echapperHTML(vente.client_nom)}</td>

            <td>${quantite}</td>

            <td>${formatDH(prixVente)}</td>

            <td>${cumpAffiche}</td>

            <td>${coutAffiche}</td>

            <td>${formatDH(totalVente)}</td>

            <td class="${classeMarge}">
                ${margeAffiche}
            </td>

            <td>${echapperHTML(dateVente)}</td>
        `;

        listeVentes.appendChild(ligne);
    });
}
function afficherStatistiques() {
    const statistiques = window.statistiquesVentes || {};

    totalVentes.textContent =
        statistiques.total_ventes ?? 0;

    quantitesVendues.textContent =
        statistiques.quantites_vendues ?? 0;

    chiffreAffaires.textContent =
        formatDH(statistiques.chiffre_affaires);
}

rechercheVente.addEventListener("input", function () {
    afficherVentes(this.value);
});
async function initialiserVentes() {
    await chargerDonnees();
}

initialiserVentes();
