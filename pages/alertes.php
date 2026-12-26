
<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

require_once "../config/database.php";
if (
    !isset($_SESSION["utilisateur_id"]) ||
    !isset($_SESSION["entreprise_id"])
) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Session expirée. Veuillez vous reconnecter."
    ], JSON_UNESCAPED_UNICODE);

    exit;
}

$entreprise_id = (int) $_SESSION["entreprise_id"];

try {
    $sqlVentes = "
        SELECT
            dv.produit_id,
            SUM(dv.quantite) AS quantite_vendue,
            COUNT(DISTINCT DATE(v.date_vente)) AS jours_avec_ventes

        FROM details_ventes dv

        INNER JOIN ventes v
            ON dv.vente_id = v.id

        WHERE
            v.entreprise_id = :entreprise_id
            AND v.date_vente >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            AND v.date_vente < DATE_ADD(CURDATE(), INTERVAL 1 DAY)

        GROUP BY dv.produit_id
    ";

    $stmtVentes = $pdo->prepare($sqlVentes);

    $stmtVentes->execute([
        ":entreprise_id" => $entreprise_id
    ]);

    $ventes = $stmtVentes->fetchAll();
    $ventesParProduit = [];

    foreach ($ventes as $vente) {
        $ventesParProduit[$vente["produit_id"]] = $vente;
    }
    $sql = "
        SELECT
            p.id,
            p.reference,
            p.nom,
            p.quantite,
            p.seuil_minimum,
            c.nom AS categorie,

            CASE
                WHEN p.quantite = 0 THEN 'rupture'
                WHEN p.quantite <= p.seuil_minimum THEN 'faible'
                ELSE 'normal'
            END AS statut

        FROM produits p

        LEFT JOIN categories c
            ON p.categorie_id = c.id
            AND c.entreprise_id = p.entreprise_id

        WHERE p.entreprise_id = :entreprise_id

        ORDER BY
            CASE
                WHEN p.quantite = 0 THEN 1
                WHEN p.quantite <= p.seuil_minimum THEN 2
                ELSE 3
            END,
            p.nom ASC
    ";

    $stmt = $pdo->prepare($sql);

    $stmt->execute([
        ":entreprise_id" => $entreprise_id
    ]);

    $produits = $stmt->fetchAll();
    $rupture = 0;
    $faible = 0;
    $normal = 0;

    foreach ($produits as &$produit) {

        $idProduit = $produit["id"];

        $quantiteStock = (int) $produit["quantite"];
        $seuil = (int) $produit["seuil_minimum"];
        $quantiteVendue = 0;
        $joursAvecVentes = 0;

        if (isset($ventesParProduit[$idProduit])) {

            $quantiteVendue = (int)
                $ventesParProduit[$idProduit]["quantite_vendue"];

            $joursAvecVentes = (int)
                $ventesParProduit[$idProduit]["jours_avec_ventes"];
        }

        $moyenneJournaliere = $quantiteVendue / 30;
        $joursRestants = null;
        $quantiteRecommandee = 0;
        $niveauPrevision = "non_disponible";
        $messagePrevision = "Pas assez de données de vente.";

        if ($quantiteVendue > 0) {

            $joursRestants = $moyenneJournaliere > 0
                ? round($quantiteStock / $moyenneJournaliere, 1)
                : null;
            $stockCible = (int) ceil(
                $moyenneJournaliere * 30
            ) + $seuil;

            $quantiteRecommandee = max(
                0,
                $stockCible - $quantiteStock
            );

            if ($joursRestants !== null && $joursRestants <= 7) {

                $niveauPrevision = "urgent";
                $messagePrevision = "Risque de rupture imminent.";

            } elseif ($joursRestants !== null && $joursRestants <= 15) {

                $niveauPrevision = "attention";
                $messagePrevision = "Rupture possible prochainement.";

            } else {

                $niveauPrevision = "stable";
                $messagePrevision = "Stock suffisant selon les ventes récentes.";
            }
        }
        $produit["ventes_30_jours"] = $quantiteVendue;

        $produit["jours_avec_ventes"] = $joursAvecVentes;

        $produit["moyenne_ventes_journaliere"] =
            round($moyenneJournaliere, 2);

        $produit["jours_restants"] = $joursRestants;

        $produit["quantite_recommandee"] =
            $quantiteRecommandee;

        $produit["prevision"] = $niveauPrevision;

        $produit["message_prevision"] = $messagePrevision;
        if ($produit["statut"] === "rupture") {
            $rupture++;
        } elseif ($produit["statut"] === "faible") {
            $faible++;
        } else {
            $normal++;
        }
    }

    unset($produit);
    echo json_encode([
        "success" => true,
        "message" => "Alertes et prévisions chargées avec succès.",

        "periode_analyse" => 30,

        "produits" => $produits,

        "statistiques" => [
            "rupture" => $rupture,
            "faible" => $faible,
            "normal" => $normal
        ]

    ], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Erreur lors du chargement des alertes."
    ], JSON_UNESCAPED_UNICODE);

}

?>
