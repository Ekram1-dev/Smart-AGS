

document.addEventListener("DOMContentLoaded", function () {

    chargerRapports();

    async function chargerRapports() {

        try {

            const response = await fetch("rapports.php");

            if (!response.ok) {
                throw new Error("Erreur HTTP : " + response.status);
            }

            const data = await response.json();

            if (!data.success) {
                throw new Error(data.message || "Erreur de chargement");
            }

            const stats = data.statistiques;

            afficher("rapportProduits", formatNombre(stats.totalProduits));

            afficher("rapportStock", formatNombre(stats.totalStock));

            afficher("rapportNombreVentes", formatNombre(stats.nombreVentes));

            afficher("rapportCA", formatDH(stats.chiffreAffaires));

            afficher("rapportValeurEntrees", formatDH(stats.valeurEntrees));

            afficher("rapportClients", formatNombre(stats.nombreClients));

            afficher("rapportFournisseurs", formatNombre(stats.nombreFournisseurs));

            afficher("rapportEntreprises", formatNombre(stats.nombreEntreprises));
            const maintenant = new Date();

            afficher(
                "date",
                maintenant.toLocaleDateString("fr-FR", {
                    weekday: "long",
                    day: "2-digit",
                    month: "long",
                    year: "numeric"
                })
            );

            afficherEtatStock(data.produits);

            afficherDernieresVentes(data.dernieresVentes);

        } catch (error) {

            console.error("Erreur Rapports :", error);

            alert("Impossible de charger les rapports.");

        }
    }


    function afficher(id, valeur) {

        const element = document.getElementById(id);

        if (element) {
            element.textContent = valeur;
        }
    }

    function formatNombre(nombre) {

        return Number(nombre || 0).toLocaleString("fr-FR");
    }

    function formatDH(nombre) {

        return Number(nombre || 0).toLocaleString("fr-FR", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }) + " DH";
    }

    function securiserTexte(texte) {

        return String(texte ?? "").replace(/[&<>"']/g, caractere => ({
            "&": "&amp;",
            "<": "&lt;",
            ">": "&gt;",
            '"': "&quot;",
            "'": "&#039;"
        })[caractere]);
    }

    function formatDate(date) {

        if (!date) return "-";

        const partieDate = String(date).split(" ")[0];

        const morceaux = partieDate.split("-");

        if (morceaux.length !== 3) {
            return securiserTexte(date);
        }

        return morceaux[2] + "/" + morceaux[1] + "/" + morceaux[0];
    }

    function afficherEtatStock(produits) {

        const tableau = document.getElementById("tableauStock");

        if (!tableau) return;

        if (!produits || produits.length === 0) {

            tableau.innerHTML = `
                <tr>
                    <td colspan="5" class="empty-report">
                        Aucun produit enregistré.
                    </td>
                </tr>
            `;

            return;
        }

        tableau.innerHTML = produits.map(produit => {

            let classeEtat = "normal";

            if (produit.etat === "Rupture de stock") {
                classeEtat = "rupture";
            } else if (produit.etat === "Stock faible") {
                classeEtat = "faible";
            }

            return `
                <tr>
                    <td>${securiserTexte(produit.nom)}</td>

                    <td>${securiserTexte(produit.reference)}</td>

                    <td>${formatNombre(produit.quantite)}</td>

                    <td>${formatNombre(produit.seuil_minimum)}</td>

                    <td>
                        <span class="etat-stock ${classeEtat}">
                            ${securiserTexte(produit.etat)}
                        </span>
                    </td>
                </tr>
            `;

        }).join("");
    }

    function afficherDernieresVentes(ventes) {

        const tableau = document.getElementById("tableauVentes");

        if (!tableau) return;

        if (!ventes || ventes.length === 0) {

            tableau.innerHTML = `
                <tr>
                    <td colspan="6" class="empty-report">
                        Aucune vente enregistrée.
                    </td>
                </tr>
            `;

            return;
        }

        tableau.innerHTML = ventes.map(vente => {

            return `
                <tr>
                    <td>${securiserTexte(vente.numero)}</td>

                    <td>${securiserTexte(vente.produits)}</td>

                    <td>${securiserTexte(vente.client)}</td>

                    <td>${formatNombre(vente.quantite)}</td>

                    <td>${formatDH(vente.total)}</td>

                    <td>${formatDate(vente.date_vente)}</td>
                </tr>
            `;

        }).join("");
    }

});
