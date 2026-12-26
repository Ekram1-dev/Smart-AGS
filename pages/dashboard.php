<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

require_once "../config/database.php";
if (!isset($_SESSION["utilisateur_id"]) || !isset($_SESSION["entreprise_id"])) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Utilisateur non connecté"
    ]);

    exit;
}

$entreprise_id = (int) $_SESSION["entreprise_id"];

try {
    $sqlProduits = "
        SELECT
            COUNT(*) AS totalProduits,

            COALESCE(SUM(quantite * prix_achat), 0) AS valeurStock,

            COALESCE(SUM(
                CASE WHEN quantite = 0 THEN 1 ELSE 0 END
            ), 0) AS stockRupture,

            COALESCE(SUM(
                CASE
                    WHEN quantite > 0 AND quantite <= seuil_minimum
                    THEN 1
                    ELSE 0
                END
            ), 0) AS stockFaible,

            COALESCE(SUM(
                CASE
                    WHEN quantite > seuil_minimum
                    THEN 1
                    ELSE 0
                END
            ), 0) AS stockNormal

        FROM produits
        WHERE entreprise_id = ?
    ";

    $stmt = $pdo->prepare($sqlProduits);
    $stmt->execute([$entreprise_id]);

    $produits = $stmt->fetch();
    $sqlVentes = "
        SELECT
            COUNT(*) AS totalVentes,
            COALESCE(SUM(total), 0) AS chiffreAffaires
        FROM ventes
        WHERE entreprise_id = ?
    ";

    $stmt = $pdo->prepare($sqlVentes);
    $stmt->execute([$entreprise_id]);

    $ventes = $stmt->fetch();
    $totalAlertes = (int) $produits["stockFaible"]
                  + (int) $produits["stockRupture"];

    $sqlDernieresVentes = "
        SELECT
            numero,
            date_vente,
            total
        FROM ventes
        WHERE entreprise_id = ?
        ORDER BY id DESC
        LIMIT 5
    ";

    $stmt = $pdo->prepare($sqlDernieresVentes);
    $stmt->execute([$entreprise_id]);

    $dernieresVentes = $stmt->fetchAll();
    $sqlDernieresEntrees = "
        SELECT
            es.id,
            p.nom AS produit,
            es.quantite,
            es.prix_unitaire,
            es.date_entree,
            f.nom AS fournisseur
        FROM entrees_stock es

        INNER JOIN produits p
            ON es.produit_id = p.id

        LEFT JOIN fournisseurs f
            ON es.fournisseur_id = f.id

        WHERE es.entreprise_id = ?

        ORDER BY es.id DESC
        LIMIT 5
    ";

    $stmt = $pdo->prepare($sqlDernieresEntrees);
    $stmt->execute([$entreprise_id]);

    $dernieresEntrees = $stmt->fetchAll();

    echo json_encode([
    "success" => true,

    "utilisateur" => [
        "nom" => $_SESSION["nom"] ?? "Utilisateur",
        "role" => $_SESSION["role"] ?? ""
    ],

    "statistiques" => [
        "totalProduits" => (int) $produits["totalProduits"],
        "totalVentes" => (int) $ventes["totalVentes"],
        "chiffreAffaires" => (float) $ventes["chiffreAffaires"],
        "valeurStock" => (float) $produits["valeurStock"],
        "totalAlertes" => $totalAlertes,
        "stockNormal" => (int) $produits["stockNormal"],
        "stockFaible" => (int) $produits["stockFaible"],
        "stockRupture" => (int) $produits["stockRupture"]
    ],

    "dernieresVentes" => $dernieresVentes,

    "dernieresEntrees" => $dernieresEntrees

], JSON_UNESCAPED_UNICODE);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Erreur lors du chargement du Dashboard",
        "erreur" => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}

?>
    