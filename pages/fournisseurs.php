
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

        $sql = "SELECT id, nom, ice, telephone, email,
                       adresse, type_produits, statut
                FROM fournisseurs
                WHERE entreprise_id = ?
                ORDER BY id DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([$entreprise_id]);

        echo json_encode([
            "success" => true,
            "fournisseurs" => $stmt->fetchAll(PDO::FETCH_ASSOC)
        ]);

        exit;
    }

    $data = json_decode(file_get_contents("php://input"), true);

    if (!is_array($data)) {
        $data = $_POST;
    }
    if ($method === "POST") {

        $nom = trim($data["nom"] ?? "");
        $ice = trim($data["ice"] ?? "");
        $telephone = trim($data["telephone"] ?? "");
        $email = trim($data["email"] ?? "");
        $adresse = trim($data["adresse"] ?? "");
        $type_produits = trim($data["type_produits"] ?? "");
        $statut = strtolower(trim($data["statut"] ?? "actif"));

        if ($nom === "") {
            throw new Exception("Le nom du fournisseur est obligatoire.");
        }

        if (!in_array($statut, ["actif", "inactif"], true)) {
            throw new Exception("Statut invalide.");
        }

        if ($ice !== "") {

            $check = $pdo->prepare(
                "SELECT id FROM fournisseurs
                 WHERE ice = ? AND entreprise_id = ?"
            );

            $check->execute([$ice, $entreprise_id]);

            if ($check->fetch()) {
                throw new Exception(
                    "Un fournisseur existe déjà avec cet ICE."
                );
            }
        }
        $stmt = $pdo->prepare(
            "INSERT INTO fournisseurs
             (entreprise_id, nom, ice, telephone, email,
              adresse, type_produits, statut)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
        );

        $stmt->execute([
            $entreprise_id,
            $nom,
            $ice !== "" ? $ice : null,
            $telephone !== "" ? $telephone : null,
            $email !== "" ? $email : null,
            $adresse !== "" ? $adresse : null,
            $type_produits !== "" ? $type_produits : null,
            $statut
        ]);

        echo json_encode([
            "success" => true,
            "message" => "Fournisseur ajouté avec succès."
        ]);

        exit;
    }
    if ($method === "PUT") {

        $id = intval($data["id"] ?? 0);
        $nom = trim($data["nom"] ?? "");
        $ice = trim($data["ice"] ?? "");
        $telephone = trim($data["telephone"] ?? "");
        $email = trim($data["email"] ?? "");
        $adresse = trim($data["adresse"] ?? "");
        $type_produits = trim($data["type_produits"] ?? "");
        $statut = strtolower(trim($data["statut"] ?? "actif"));

        if ($id <= 0 || $nom === "") {
            throw new Exception("Informations invalides.");
        }

        if (!in_array($statut, ["actif", "inactif"], true)) {
            throw new Exception("Statut invalide.");
        }
        $checkFournisseur = $pdo->prepare(
            "SELECT id FROM fournisseurs
             WHERE id = ? AND entreprise_id = ?"
        );

        $checkFournisseur->execute([$id, $entreprise_id]);

        if (!$checkFournisseur->fetch()) {
            throw new Exception("Fournisseur introuvable.");
        }

        if ($ice !== "") {

            $check = $pdo->prepare(
                "SELECT id FROM fournisseurs
                 WHERE ice = ?
                 AND entreprise_id = ?
                 AND id != ?"
            );

            $check->execute([
                $ice,
                $entreprise_id,
                $id
            ]);

            if ($check->fetch()) {
                throw new Exception(
                    "Un autre fournisseur possède déjà cet ICE."
                );
            }
        }

        $stmt = $pdo->prepare(
            "UPDATE fournisseurs
             SET nom = ?, ice = ?, telephone = ?,
                 email = ?, adresse = ?, type_produits = ?,
                 statut = ?
             WHERE id = ? AND entreprise_id = ?"
        );

        $stmt->execute([
            $nom,
            $ice !== "" ? $ice : null,
            $telephone !== "" ? $telephone : null,
            $email !== "" ? $email : null,
            $adresse !== "" ? $adresse : null,
            $type_produits !== "" ? $type_produits : null,
            $statut,
            $id,
            $entreprise_id
        ]);

        echo json_encode([
            "success" => true,
            "message" => "Fournisseur modifié avec succès."
        ]);

        exit;
    }
    if ($method === "DELETE") {

        $id = intval($data["id"] ?? 0);

        if ($id <= 0) {
            throw new Exception("Identifiant invalide.");
        }
        $check = $pdo->prepare(
            "SELECT id FROM fournisseurs
             WHERE id = ? AND entreprise_id = ?"
        );

        $check->execute([$id, $entreprise_id]);

        if (!$check->fetch()) {
            throw new Exception("Fournisseur introuvable.");
        }
        $checkEntrees = $pdo->prepare(
            "SELECT id FROM entrees_stock
             WHERE fournisseur_id = ?
             AND entreprise_id = ?
             LIMIT 1"
        );

        $checkEntrees->execute([$id, $entreprise_id]);

        if ($checkEntrees->fetch()) {
            throw new Exception(
                "Impossible de supprimer ce fournisseur : il est lié à des entrées de stock."
            );
        }

        $stmt = $pdo->prepare(
            "DELETE FROM fournisseurs
             WHERE id = ? AND entreprise_id = ?"
        );

        $stmt->execute([$id, $entreprise_id]);

        if ($stmt->rowCount() === 0) {
            throw new Exception("La suppression a échoué.");
        }

        echo json_encode([
            "success" => true,
            "message" => "Fournisseur supprimé avec succès."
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
