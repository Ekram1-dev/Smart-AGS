
<?php
header("Content-Type: application/json; charset=UTF-8");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "../config/database.php";

function reponse($success, $message, $data = []) {
    echo json_encode(
        array_merge([
            "success" => $success,
            "message" => $message
        ], $data),
        JSON_UNESCAPED_UNICODE
    );
    exit;
}
if (
    !isset($_SESSION["utilisateur_id"]) ||
    !isset($_SESSION["entreprise_id"])
) {
    http_response_code(401);
    reponse(false, "Session expirée. Veuillez vous reconnecter.");
}

$entrepriseId = (int) $_SESSION["entreprise_id"];
$utilisateurId = (int) $_SESSION["utilisateur_id"];

try {
    if ($_SERVER["REQUEST_METHOD"] === "GET") {
        $stmt = $pdo->prepare("
            SELECT
                id,
                nom,
                reference,
                prix_vente,
                quantite,
                cump
            FROM produits
            WHERE entreprise_id = ?
            ORDER BY nom ASC
        ");
        $stmt->execute([$entrepriseId]);
        $produits = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt = $pdo->prepare("
            SELECT id, nom
            FROM clients
            WHERE entreprise_id = ?
            AND statut = 'actif'
            ORDER BY nom ASC
        ");
        $stmt->execute([$entrepriseId]);
        $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt = $pdo->prepare("
            SELECT
                v.id,
                v.numero,
                v.date_vente,
                v.total,
                c.nom AS client_nom,
                d.quantite,
                d.prix_unitaire,
                d.sous_total,
                d.cout_unitaire,
                (d.quantite * d.cout_unitaire) AS cout_total,
                (d.sous_total - (d.quantite * d.cout_unitaire)) AS marge,
                p.nom AS produit_nom
            FROM ventes v
            INNER JOIN details_ventes d
                ON d.vente_id = v.id
            INNER JOIN produits p
                ON p.id = d.produit_id
                AND p.entreprise_id = v.entreprise_id
            LEFT JOIN clients c
                ON c.id = v.client_id
                AND c.entreprise_id = v.entreprise_id
            WHERE v.entreprise_id = ?
            ORDER BY v.id DESC
        ");
        $stmt->execute([$entrepriseId]);
        $ventes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt = $pdo->prepare("
            SELECT
                COUNT(*) AS total_ventes,
                COALESCE(SUM(total_quantites), 0) AS quantites_vendues,
                COALESCE(SUM(total), 0) AS chiffre_affaires
            FROM (
                SELECT
                    v.id,
                    v.total,
                    SUM(d.quantite) AS total_quantites
                FROM ventes v
                INNER JOIN details_ventes d
                    ON d.vente_id = v.id
                WHERE v.entreprise_id = ?
                GROUP BY v.id, v.total
            ) AS statistiques
        ");
        $stmt->execute([$entrepriseId]);
        $statistiques = $stmt->fetch(PDO::FETCH_ASSOC);

        reponse(true, "Données chargées avec succès.", [
            "produits" => $produits,
            "clients" => $clients,
            "ventes" => $ventes,
            "statistiques" => $statistiques
        ]);
    }
    if ($_SERVER["REQUEST_METHOD"] === "POST") {

        $donnees = json_decode(file_get_contents("php://input"), true);

        if (!is_array($donnees)) {
            reponse(false, "Données invalides.");
        }

        $produitId = (int) ($donnees["produit_id"] ?? 0);
        $clientId = (int) ($donnees["client_id"] ?? 0);
        $quantite = (int) ($donnees["quantite"] ?? 0);
        $date = trim($donnees["date_vente"] ?? "");

        if (
            $produitId <= 0 ||
            $clientId <= 0 ||
            $quantite <= 0 ||
            $date === ""
        ) {
            reponse(false, "Veuillez remplir tous les champs correctement.");
        }

        $dateValide = DateTime::createFromFormat("Y-m-d", $date);

        if (
            !$dateValide ||
            $dateValide->format("Y-m-d") !== $date
        ) {
            reponse(false, "Date de vente invalide.");
        }

        $pdo->beginTransaction();
        $stmt = $pdo->prepare("
            SELECT
                id,
                nom,
                prix_achat,
                prix_vente,
                quantite,
                cump
            FROM produits
            WHERE id = ?
            AND entreprise_id = ?
            FOR UPDATE
        ");
        $stmt->execute([$produitId, $entrepriseId]);
        $produit = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$produit) {
            throw new Exception("Produit introuvable.");
        }
        $stmt = $pdo->prepare("
            SELECT id
            FROM clients
            WHERE id = ?
            AND entreprise_id = ?
            AND statut = 'actif'
        ");
        $stmt->execute([$clientId, $entrepriseId]);

        if (!$stmt->fetch()) {
            throw new Exception("Client introuvable ou inactif.");
        }
        $stockDisponible = (int) $produit["quantite"];

        if ($quantite > $stockDisponible) {
            throw new Exception(
                "Stock insuffisant. Quantité disponible : " .
                $stockDisponible
            );
        }

     
        $prix = (float) $produit["prix_vente"];
  $cump = (float) $produit["cump"];

       
        if ($cump <= 0 && $stockDisponible > 0) {

            $cump = (float) $produit["prix_achat"];

    
            $stmt = $pdo->prepare("
                UPDATE produits
                SET cump = ?
                WHERE id = ?
                AND entreprise_id = ?
            ");
            $stmt->execute([
                $cump,
                $produitId,
                $entrepriseId
            ]);
        }
        $total = round($prix * $quantite, 2);
        $coutTotal = round($cump * $quantite, 2);
        $marge = round($total - $coutTotal, 2);
        $numero = "V" . date("YmdHis") . random_int(100, 999);
        $stmt = $pdo->prepare("
            INSERT INTO ventes
            (
                entreprise_id,
                client_id,
                utilisateur_id,
                numero,
                date_vente,
                total
            )
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $entrepriseId,
            $clientId,
            $utilisateurId,
            $numero,
            $date . " " . date("H:i:s"),
            $total
        ]);

        $venteId = $pdo->lastInsertId();
        $stmt = $pdo->prepare("
            INSERT INTO details_ventes
            (
                vente_id,
                produit_id,
                quantite,
                prix_unitaire,
                sous_total,
                cout_unitaire
            )
            VALUES (?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
            $venteId,
            $produitId,
            $quantite,
            $prix,
            $total,
            $cump
        ]);
        $stmt = $pdo->prepare("
            UPDATE produits
            SET quantite = quantite - ?
            WHERE id = ?
            AND entreprise_id = ?
            AND quantite >= ?
        ");

        $stmt->execute([
            $quantite,
            $produitId,
            $entrepriseId,
            $quantite
        ]);

        if ($stmt->rowCount() !== 1) {
            throw new Exception("Impossible de mettre à jour le stock.");
        }
        $pdo->commit();

        reponse(true, "Vente enregistrée avec succès.", [
            "vente_id" => $venteId,
            "numero" => $numero,
            "total" => $total,
            "cout_unitaire" => $cump,
            "cout_total" => $coutTotal,
            "marge" => $marge,
            "quantite_restante" => $stockDisponible - $quantite
        ]);
    }

    reponse(false, "Méthode non autorisée.");

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    error_log($e->getMessage());

    if (
        $e->getMessage() === "Produit introuvable." ||
        $e->getMessage() === "Client introuvable ou inactif." ||
        strpos($e->getMessage(), "Stock insuffisant.") === 0 ||
        $e->getMessage() === "Impossible de mettre à jour le stock."
    ) {
        reponse(false, $e->getMessage());
    }

    reponse(false, "Une erreur est survenue lors du traitement de la vente.");
}
