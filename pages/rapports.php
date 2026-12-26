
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
        "message" => "Session expirée. Veuillez vous connecter."
    ]);

    exit;
}

$entrepriseId = (int) $_SESSION["entreprise_id"];

try {
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM produits
        WHERE entreprise_id = ?
    ");
    $stmt->execute([$entrepriseId]);
    $totalProduits = (int) $stmt->fetchColumn();
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(quantite), 0)
        FROM produits
        WHERE entreprise_id = ?
    ");
    $stmt->execute([$entrepriseId]);
    $totalStock = (int) $stmt->fetchColumn();
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM ventes
        WHERE entreprise_id = ?
    ");
    $stmt->execute([$entrepriseId]);
    $nombreVentes = (int) $stmt->fetchColumn();
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(total), 0)
        FROM ventes
        WHERE entreprise_id = ?
    ");
    $stmt->execute([$entrepriseId]);
    $chiffreAffaires = (float) $stmt->fetchColumn();
    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(quantite * prix_unitaire), 0)
        FROM entrees_stock
        WHERE entreprise_id = ?
    ");
    $stmt->execute([$entrepriseId]);
    $valeurEntrees = (float) $stmt->fetchColumn();
    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM clients
        WHERE entreprise_id = ?
    ");
    $stmt->execute([$entrepriseId]);
    $nombreClients = (int) $stmt->fetchColumn();
 $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM fournisseurs
        WHERE entreprise_id = ?
    ");
    $stmt->execute([$entrepriseId]);
    $nombreFournisseurs = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT COUNT(*)
        FROM entreprises
        WHERE id = ?
    ");
    $stmt->execute([$entrepriseId]);
    $nombreEntreprises = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT
            nom,
            reference,
            quantite,
            seuil_minimum
        FROM produits
        WHERE entreprise_id = ?
        ORDER BY nom ASC
    ");

    $stmt->execute([$entrepriseId]);
    $produits = $stmt->fetchAll();

    $rapportStock = [];

    foreach ($produits as $produit) {

        $quantite = (int) $produit["quantite"];
        $seuil = (int) $produit["seuil_minimum"];

        if ($quantite <= 0) {
            $etat = "Rupture de stock";
        } elseif ($quantite <= $seuil) {
            $etat = "Stock faible";
        } else {
            $etat = "Normal";
        }

        $rapportStock[] = [
            "nom" => $produit["nom"],
            "reference" => $produit["reference"],
            "quantite" => $quantite,
            "seuil_minimum" => $seuil,
            "etat" => $etat
        ];
    }

    $stmt = $pdo->prepare("
        SELECT
            v.id,
            v.numero,
            v.date_vente,
            v.total,
            COALESCE(c.nom, '-') AS client,
            COALESCE(
                GROUP_CONCAT(DISTINCT p.nom SEPARATOR ', '),
                '-'
            ) AS produits,
            COALESCE(SUM(d.quantite), 0) AS quantite

        FROM ventes v

        LEFT JOIN clients c
            ON v.client_id = c.id

        LEFT JOIN details_ventes d
            ON v.id = d.vente_id

        LEFT JOIN produits p
            ON d.produit_id = p.id

        WHERE v.entreprise_id = ?

        GROUP BY
            v.id,
            v.numero,
            v.date_vente,
            v.total,
            c.nom

        ORDER BY v.date_vente DESC

        LIMIT 10
    ");

    $stmt->execute([$entrepriseId]);
    $dernieresVentes = $stmt->fetchAll();

    echo json_encode([
        "success" => true,

        "statistiques" => [
            "totalProduits" => $totalProduits,
            "totalStock" => $totalStock,
            "nombreVentes" => $nombreVentes,
            "chiffreAffaires" => $chiffreAffaires,
            "valeurEntrees" => $valeurEntrees,
            "nombreClients" => $nombreClients,
            "nombreFournisseurs" => $nombreFournisseurs,
            "nombreEntreprises" => $nombreEntreprises
        ],

        "produits" => $rapportStock,

        "dernieresVentes" => $dernieresVentes

    ], JSON_UNESCAPED_UNICODE);


} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Erreur lors du chargement des rapports.",
        "erreur" => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>
