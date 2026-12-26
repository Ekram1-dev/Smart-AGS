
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
        "message" => "Vous devez vous connecter."
    ]);

    exit;
}

require_once "../config/database.php";

$entreprise_id = $_SESSION["entreprise_id"];
$method = $_SERVER["REQUEST_METHOD"];

try {

    if ($method === "GET") {

        $sql = "SELECT id, nom, description, date_creation
                FROM categories
                WHERE entreprise_id = ?
                ORDER BY id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$entreprise_id]);

        echo json_encode([
            "success" => true,
            "categories" => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ]);

        exit;
    }
    $data = json_decode(file_get_contents("php://input"), true);

    if (!is_array($data)) {
        $data = $_POST;
    }
    if ($method === "POST") {

        $nom = trim($data["nom"] ?? "");
        $description = trim($data["description"] ?? "");

        if ($nom === "") {
            throw new Exception(
                "Le nom de la catégorie est obligatoire."
            );
        }
        $check = $pdo->prepare(
            "SELECT id FROM categories
             WHERE nom = ? AND entreprise_id = ?"
        );

        $check->execute([
            $nom,
            $entreprise_id
        ]);

        if ($check->fetch()) {
            throw new Exception(
                "Cette catégorie existe déjà."
            );
        }
        $stmt = $pdo->prepare(
            "INSERT INTO categories
             (entreprise_id, nom, description)
             VALUES (?, ?, ?)"
        );

        $stmt->execute([
            $entreprise_id,
            $nom,
            $description
        ]);

        echo json_encode([
            "success" => true,
            "message" => "Catégorie ajoutée avec succès."
        ]);

        exit;
    }
    if ($method === "PUT") {

        $id = intval($data["id"] ?? 0);
        $nom = trim($data["nom"] ?? "");
        $description = trim($data["description"] ?? "");

        if ($id <= 0 || $nom === "") {
            throw new Exception("Informations invalides.");
        }
        $check = $pdo->prepare(
            "SELECT id FROM categories
             WHERE nom = ?
             AND entreprise_id = ?
             AND id != ?"
        );

        $check->execute([
            $nom,
            $entreprise_id,
            $id
        ]);

        if ($check->fetch()) {
            throw new Exception(
                "Cette catégorie existe déjà."
            );
        }
        $stmt = $pdo->prepare(
            "UPDATE categories
             SET nom = ?, description = ?
             WHERE id = ? AND entreprise_id = ?"
        );

        $stmt->execute([
            $nom,
            $description,
            $id,
            $entreprise_id
        ]);

        echo json_encode([
            "success" => true,
            "message" => "Catégorie modifiée avec succès."
        ]);

        exit;
    }
    if ($method === "DELETE") {

        $id = intval($data["id"] ?? 0);

        if ($id <= 0) {
            throw new Exception("Identifiant invalide.");
        }
        $checkCategorie = $pdo->prepare(
            "SELECT id FROM categories
             WHERE id = ? AND entreprise_id = ?"
        );

        $checkCategorie->execute([
            $id,
            $entreprise_id
        ]);

        if (!$checkCategorie->fetch()) {
            throw new Exception(
                "Cette catégorie n'existe pas."
            );
        }
        $checkProduit = $pdo->prepare(
            "SELECT id FROM produits
             WHERE categorie_id = ?
             AND entreprise_id = ?
             LIMIT 1"
        );

        $checkProduit->execute([
            $id,
            $entreprise_id
        ]);

        if ($checkProduit->fetch()) {
            throw new Exception(
                "Impossible de supprimer cette catégorie : elle est utilisée par un produit."
            );
        }
        $stmt = $pdo->prepare(
            "DELETE FROM categories
             WHERE id = ? AND entreprise_id = ?"
        );

        $stmt->execute([
            $id,
            $entreprise_id
        ]);

        if ($stmt->rowCount() === 0) {
            throw new Exception(
                "La suppression a échoué."
            );
        }

        echo json_encode([
            "success" => true,
            "message" => "Catégorie supprimée avec succès."
        ]);

        exit;
    }
    http_response_code(405);

    echo json_encode([
        "success" => false,
        "message" => "Méthode non autorisée."
    ]);

} catch (Exception $e) {

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
