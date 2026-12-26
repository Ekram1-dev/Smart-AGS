
<?php
session_start();

header("Content-Type: application/json; charset=UTF-8");

if (
    !isset($_SESSION["utilisateur_id"]) ||
    !isset($_SESSION["entreprise_id"])
) {
    http_response_code(401);

    echo json_encode([
        "success" => false,
        "message" => "Non autorisé"
    ]);

    exit();
}

require_once "../config/database.php";

$entreprise_id = $_SESSION["entreprise_id"];

try {
    if ($_SERVER["REQUEST_METHOD"] === "POST") {

        $data = json_decode(file_get_contents("php://input"), true);

        if (!$data) {
            throw new Exception("Données invalides.");
        }

        $stmt = $pdo->prepare(
            "SELECT id FROM categories
             WHERE entreprise_id = ? AND nom = ?"
        );

        $stmt->execute([
            $entreprise_id,
            $data["categorie"]
        ]);

        $categorie = $stmt->fetch();

        if (!$categorie) {
            throw new Exception("Catégorie introuvable.");
        }

        if (
            $data["achat"] < 0 ||
            $data["vente"] < $data["achat"] ||
            $data["quantite"] < 0 ||
            $data["seuil"] < 0
        ) {
            throw new Exception("Valeurs invalides.");
        }

        $sql = "INSERT INTO produits
                (entreprise_id, categorie_id, nom, reference,
                 prix_achat, prix_vente, quantite, seuil_minimum)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            $entreprise_id,
            $categorie["id"],
            $data["nom"],
            $data["reference"],
            $data["achat"],
            $data["vente"],
            $data["quantite"],
            $data["seuil"]
        ]);

        echo json_encode([
            "success" => true,
            "message" => "Produit ajouté avec succès !"
        ]);

        exit();
    }
    if ($_SERVER["REQUEST_METHOD"] === "PUT") {

        $data = json_decode(file_get_contents("php://input"), true);

        if (!$data || empty($data["id"])) {
            throw new Exception("Données invalides.");
        }

        $stmt = $pdo->prepare(
            "SELECT id FROM categories
             WHERE entreprise_id = ? AND nom = ?"
        );

        $stmt->execute([
            $entreprise_id,
            $data["categorie"]
        ]);

        $categorie = $stmt->fetch();

        if (!$categorie) {
            throw new Exception("Catégorie introuvable.");
        }

        if (
            $data["achat"] < 0 ||
            $data["vente"] < $data["achat"] ||
            $data["quantite"] < 0 ||
            $data["seuil"] < 0
        ) {
            throw new Exception("Valeurs invalides.");
        }

        $sql = "UPDATE produits SET
                categorie_id = ?,
                nom = ?,
                reference = ?,
                prix_achat = ?,
                prix_vente = ?,
                quantite = ?,
                seuil_minimum = ?
                WHERE id = ? AND entreprise_id = ?";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            $categorie["id"],
            $data["nom"],
            $data["reference"],
            $data["achat"],
            $data["vente"],
            $data["quantite"],
            $data["seuil"],
            $data["id"],
            $entreprise_id
        ]);

        echo json_encode([
            "success" => true,
            "message" => "Produit modifié avec succès !"
        ]);

        exit();
    }
    if ($_SERVER["REQUEST_METHOD"] === "DELETE") {

        $data = json_decode(file_get_contents("php://input"), true);

        if (!$data || empty($data["id"])) {
            throw new Exception("Identifiant du produit invalide.");
        }

        $stmt = $pdo->prepare(
            "DELETE FROM produits
             WHERE id = ? AND entreprise_id = ?"
        );

        $stmt->execute([
            $data["id"],
            $entreprise_id
        ]);

        if ($stmt->rowCount() === 0) {
            throw new Exception("Produit introuvable.");
        }

        echo json_encode([
            "success" => true,
            "message" => "Produit supprimé avec succès !"
        ]);

        exit();
    }
    $sql = "SELECT
                p.id,
                p.reference,
                p.nom,
                c.nom AS categorie,
                p.prix_achat AS achat,
                p.prix_vente AS vente,
                p.quantite,
                p.seuil_minimum AS seuil
            FROM produits p
            LEFT JOIN categories c ON p.categorie_id = c.id
            WHERE p.entreprise_id = ?
            ORDER BY p.id DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$entreprise_id]);

    echo json_encode([
        "success" => true,
        "produits" => $stmt->fetchAll()
    ]);

} catch (PDOException $e) {

    http_response_code(500);

    echo json_encode([
        "success" => false,
        "message" => "Erreur SQL : " . $e->getMessage()
    ]);

} catch (Exception $e) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
