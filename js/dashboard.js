
document.addEventListener("DOMContentLoaded", function () {

    chargerDashboard();

    async function chargerDashboard() {

        try {
            const response = await fetch("dashboard.php");

            if (!response.ok) {
                throw new Error("Erreur HTTP : " + response.status);
            }

            const data = await response.json();

            if (!data.success) {
                throw new Error(data.message || "Erreur de chargement");
            }

            const stats = data.statistiques;
            afficher("nomUtilisateur", data.utilisateur.nom);
            afficher("roleUtilisateur", data.utilisateur.role);

            const initiale = data.utilisateur.nom.charAt(0).toUpperCase();

            document.querySelectorAll(".user-avatar, .profile-avatar").forEach(element => {
                element.textContent = initiale;
            });
            const maintenant = new Date();

            afficher(
                "dateActuelle",
                maintenant.toLocaleDateString("fr-FR", {
                    weekday: "long",
                    day: "2-digit",
                    month: "long",
                    year: "numeric"
                })
            );

            afficher("totalProduits", stats.totalProduits);
            afficher("totalVentes", stats.totalVentes);
            afficher("valeurStock", formaterMontant(stats.valeurStock));
            afficher("totalAlertes", stats.totalAlertes);
            afficher("stockNormal", stats.stockNormal);
            afficher("stockFaible", stats.stockFaible);
            afficher("stockRupture", stats.stockRupture);
            afficherDernieresVentes(data.dernieresVentes);
            afficherDernieresEntrees(data.dernieresEntrees);

        } catch (error) {
            console.error("Erreur Dashboard :", error);
            alert("Impossible de charger les données du Dashboard.");
        }
    }

    function afficher(id, valeur) {
        const element = document.getElementById(id);

        if (element) {
            element.textContent = valeur;
        }
    }
    function formaterMontant(montant) {
        return Number(montant).toLocaleString("fr-FR", {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        }) + " DH";
    }
    function afficherDernieresVentes(ventes) {

        const tableau = document.getElementById("dernieresVentes");

        if (!tableau) return;

        if (!ventes || ventes.length === 0) {
            tableau.innerHTML = `
                <tr>
                    <td colspan="3">Aucune vente enregistrée</td>
                </tr>
            `;
            return;
        }

        tableau.innerHTML = ventes.map(vente => `
            <tr>
                <td>${echapper(vente.numero)}</td>
                <td>${formaterDate(vente.date_vente)}</td>
                <td>${formaterMontant(vente.total)}</td>
            </tr>
        `).join("");
    }

    function afficherDernieresEntrees(entrees) {

        const tableau = document.getElementById("dernieresEntrees");

        if (!tableau) return;

        if (!entrees || entrees.length === 0) {
            tableau.innerHTML = `
                <tr>
                    <td colspan="4">Aucune entrée enregistrée</td>
                </tr>
            `;
            return;
        }

        tableau.innerHTML = entrees.map(entree => `
            <tr>
                <td>${echapper(entree.produit)}</td>
                <td>${echapper(entree.fournisseur || "-")}</td>
                <td>${echapper(entree.quantite)}</td>
                <td>${formaterDate(entree.date_entree)}</td>
            </tr>
        `).join("");
    }
    function formaterDate(date) {
        if (!date) return "-";

        const partieDate = date.split(" ")[0];
        const morceaux = partieDate.split("-");

        if (morceaux.length !== 3) return date;

        return morceaux[2] + "/" + morceaux[1] + "/" + morceaux[0];
    }
    function echapper(valeur) {
        return String(valeur ?? "").replace(/[&<>"']/g, function (caractere) {
            return {
                "&": "&amp;",
                "<": "&lt;",
                ">": "&gt;",
                '"': "&quot;",
                "'": "&#039;"
            }[caractere];
        });
    }

});
