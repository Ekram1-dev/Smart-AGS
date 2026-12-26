
document.addEventListener("DOMContentLoaded", () => {
    const listeAlertes = document.getElementById("listeAlertes");
    const listePrevisions = document.getElementById("listePrevisions");

    const nombreRupture = document.getElementById("nombreRupture");
    const nombreFaible = document.getElementById("nombreFaible");
    const nombreNormal = document.getElementById("nombreNormal");

    const nombreUrgent = document.getElementById("nombreUrgent");
    const nombrePrevisions = document.getElementById("nombrePrevisions");

    const rechercheAlerte = document.getElementById("rechercheAlerte");
    const filtreAlerte = document.getElementById("filtreAlerte");
    const actualiserAlertes = document.getElementById("actualiserAlertes");

    let tousLesProduits = [];
    function echapper(valeur) {
        return String(valeur ?? "").replace(/[&<>"']/g, caractere => {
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
    function obtenirStatut(produit) {
        const quantite = Number(produit.quantite);
        const seuil = Number(produit.seuil_minimum);

        if (quantite === 0) return "rupture";
        if (quantite <= seuil) return "faible";

        return "normal";
    }
    function badgeStock(statut) {
        const badges = {
            rupture: '<span class="badge badge-danger">Rupture</span>',
            faible: '<span class="badge badge-warning">Stock faible</span>',
            normal: '<span class="badge badge-success">Normal</span>'
        };

        return badges[statut] || "";
    }
    function badgePrevision(prevision) {
        const badges = {
            urgent: '<span class="badge badge-danger">Urgent</span>',
            attention: '<span class="badge badge-warning">Attention</span>',
            stable: '<span class="badge badge-success">Stable</span>',
            non_disponible: '<span class="badge badge-secondary">Non disponible</span>'
        };

        return badges[prevision] || badges.non_disponible;
    }
    function calculerDateRupture(jours) {
        if (
            jours === null ||
            jours === "" ||
            jours === undefined ||
            !Number.isFinite(Number(jours))
        ) {
            return "Non disponible";
        }

        const date = new Date();
        date.setDate(date.getDate() + Math.ceil(Number(jours)));

        return date.toLocaleDateString("fr-FR");
    }
    function afficherStatistiques(produits) {
        let rupture = 0;
        let faible = 0;
        let normal = 0;
        let urgent = 0;
        let previsionsDisponibles = 0;

        produits.forEach(produit => {
            const statut = obtenirStatut(produit);

            if (statut === "rupture") {
                rupture++;
            } else if (statut === "faible") {
                faible++;
            } else {
                normal++;
            }

            if (produit.prevision === "urgent") {
                urgent++;
            }

            if (
                produit.prevision &&
                produit.prevision !== "non_disponible"
            ) {
                previsionsDisponibles++;
            }
        });

        if (nombreRupture) nombreRupture.textContent = rupture;
        if (nombreFaible) nombreFaible.textContent = faible;
        if (nombreNormal) nombreNormal.textContent = normal;
        if (nombreUrgent) nombreUrgent.textContent = urgent;

        if (nombrePrevisions) {
            nombrePrevisions.textContent = previsionsDisponibles;
        }
    }
    function afficherAlertes(produits) {
        if (!listeAlertes) return;

        if (produits.length === 0) {
            listeAlertes.innerHTML = `
                <tr>
                    <td colspan="6">Aucun produit trouvé.</td>
                </tr>
            `;
            return;
        }

        listeAlertes.innerHTML = produits.map(produit => {
            const statut = obtenirStatut(produit);

            return `
                <tr>
                    <td>${echapper(produit.reference)}</td>
                    <td>${echapper(produit.nom)}</td>
                    <td>${echapper(produit.categorie || "Sans catégorie")}</td>
                    <td>${Number(produit.quantite)}</td>
                    <td>${Number(produit.seuil_minimum)}</td>
                    <td>${badgeStock(statut)}</td>
                </tr>
            `;
        }).join("");
    }
    function afficherPrevisions(produits) {
        if (!listePrevisions) return;

        if (produits.length === 0) {
            listePrevisions.innerHTML = `
                <tr>
                    <td colspan="7">Aucune prévision disponible.</td>
                </tr>
            `;
            return;
        }

        listePrevisions.innerHTML = produits.map(produit => {
            const jours = produit.jours_restants;
            const dateRupture = calculerDateRupture(jours);

            const ventes = Number(produit.ventes_30_jours || 0);
            const moyenne = Number(
                produit.moyenne_ventes_journaliere || 0
            );

            const quantiteRecommandee = Number(
                produit.quantite_recommandee || 0
            );

            return `
                <tr>
                    <td>${echapper(produit.nom)}</td>

                    <td>${ventes}</td>

                    <td>${moyenne.toFixed(2)}</td>

                    <td>
                        ${
                            jours === null || jours === undefined
                                ? "—"
                                : Number(jours) + " jours"
                        }
                    </td>

                    <td>${echapper(dateRupture)}</td>

                    <td>
                        ${badgePrevision(produit.prevision)}
                        <small>
                            ${echapper(produit.message_prevision || "")}
                        </small>
                    </td>

                    <td>${quantiteRecommandee}</td>
                </tr>
            `;
        }).join("");
    }
    function filtrerProduits() {
        const recherche = rechercheAlerte
            ? rechercheAlerte.value.trim().toLowerCase()
            : "";

        const filtre = filtreAlerte
            ? filtreAlerte.value
            : "tous";

        const produitsFiltres = tousLesProduits.filter(produit => {
            const nom = String(produit.nom || "").toLowerCase();
            const reference = String(produit.reference || "").toLowerCase();
            const categorie = String(produit.categorie || "").toLowerCase();

            const correspondRecherche =
                nom.includes(recherche) ||
                reference.includes(recherche) ||
                categorie.includes(recherche);

            const statut = obtenirStatut(produit);

            const correspondFiltre =
                filtre === "tous" || statut === filtre;

            return correspondRecherche && correspondFiltre;
        });

        afficherAlertes(produitsFiltres);
        afficherPrevisions(produitsFiltres);
    }
    async function chargerAlertes() {
        if (listeAlertes) {
            listeAlertes.innerHTML = `
                <tr>
                    <td colspan="6">Chargement...</td>
                </tr>
            `;
        }

        if (listePrevisions) {
            listePrevisions.innerHTML = `
                <tr>
                    <td colspan="7">Chargement...</td>
                </tr>
            `;
        }

        try {
            const reponse = await fetch("alertes.php", {
                method: "GET",
                headers: {
                    "Accept": "application/json"
                },
                cache: "no-store"
            });

            const resultat = await reponse.json();

            if (!reponse.ok || !resultat.success) {
                throw new Error(
                    resultat.message || "Impossible de charger les alertes."
                );
            }

            tousLesProduits = resultat.produits || [];

            afficherStatistiques(tousLesProduits);
            filtrerProduits();

        } catch (erreur) {
            console.error("Erreur alertes :", erreur);

            if (listeAlertes) {
                listeAlertes.innerHTML = `
                    <tr>
                        <td colspan="6">
                            Erreur lors du chargement des alertes.
                        </td>
                    </tr>
                `;
            }

            if (listePrevisions) {
                listePrevisions.innerHTML = `
                    <tr>
                        <td colspan="7">
                            Impossible de charger les prévisions.
                        </td>
                    </tr>
                `;
            }
        }
    }
    if (rechercheAlerte) {
        rechercheAlerte.addEventListener("input", filtrerProduits);
    }

    if (filtreAlerte) {
        filtreAlerte.addEventListener("change", filtrerProduits);
    }

    if (actualiserAlertes) {
        actualiserAlertes.addEventListener("click", chargerAlertes);
    }
    chargerAlertes();

});
