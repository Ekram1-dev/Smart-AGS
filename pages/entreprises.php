
<?php
session_start();
header("Content-Type: application/json; charset=UTF-8");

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

// Vérifier la connexion
if (!isset($_SESSION["utilisateur_id"])) {
    http_response_code(401);
    reponse(false, "Vous devez vous connecter.");
}

// Seul l'administrateur peut gérer les entreprises
if (($_SESSION["role"] ?? "") !== "Administrateur") {
    http_response_code(403);
    reponse(false, "Accès réservé à l'administrateur.");
}

$methode = $_SERVER["REQUEST_METHOD"];

try {

    // =========================
    // GET : afficher les entreprises
    // =========================
    if ($methode === "GET") {

        $requete = $pdo->query(
            "SELECT id, nom, ice, adresse, telephone,
                    email, responsable, statut, date_creation
             FROM entreprises
             ORDER BY id DESC"
        );

        $entreprises = $requete->fetchAll(PDO::FETCH_ASSOC);

        $total = count($entreprises);
        $actives = 0;

        foreach ($entreprises as $entreprise) {
            if ($entreprise["statut"] === "active") {
                $actives++;
            }
        }

        reponse(true, "Entreprises chargées avec succès.", [
            "entreprises" => $entreprises,
            "statistiques" => [
                "total" => $total,
                "actives" => $actives
            ]
        ]);
    }

    // =========================
    // POST : ajouter / modifier / changer statut
    // =========================
    if ($methode === "POST") {

        $donnees = json_decode(file_get_contents("php://input"), true);

        if (!is_array($donnees)) {
            reponse(false, "Données invalides.");
        }

        $action = $donnees["action"] ?? "";

        $nom = trim($donnees["nom"] ?? "");
        $ice = trim($donnees["ice"] ?? "");
        $adresse = trim($donnees["adresse"] ?? "");
        $telephone = trim($donnees["telephone"] ?? "");
        $email = trim($donnees["email"] ?? "");
        $responsable = trim($donnees["responsable"] ?? "");
        $statut = strtolower(trim($donnees["statut"] ?? "active"));

        // Ajouter une entreprise
        if ($action === "ajouter") {

            if ($nom === "") {
                reponse(false, "Le nom de l'entreprise est obligatoire.");
            }

            if (!in_array($statut, ["active", "inactive"], true)) {
                reponse(false, "Statut invalide.");
            }

            if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                reponse(false, "Adresse email invalide.");
            }

            $ajouter = $pdo->prepare(
                "INSERT INTO entreprises
                (nom, ice, adresse, telephone, email, responsable, statut)
                VALUES (?, ?, ?, ?, ?, ?, ?)"
            );

            $ajouter->execute([
                $nom,
                $ice !== "" ? $ice : null,
                $adresse !== "" ? $adresse : null,
                $telephone !== "" ? $telephone : null,
                $email !== "" ? $email : null,
                $responsable !== "" ? $responsable : null,
                $statut
            ]);

            reponse(true, "Entreprise ajoutée avec succès.", [
                "id" => (int) $pdo->lastInsertId()
            ]);
        }

        // Modifier une entreprise
        if ($action === "modifier") {

            $id = (int) ($donnees["id"] ?? 0);

            if ($id <= 0 || $nom === "") {
                reponse(false, "Veuillez vérifier les informations.");
            }

            if (!in_array($statut, ["active", "inactive"], true)) {
                reponse(false, "Statut invalide.");
            }

            if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                reponse(false, "Adresse email invalide.");
            }

            $modifier = $pdo->prepare(
                "UPDATE entreprises
                 SET nom = ?, ice = ?, adresse = ?, telephone = ?,
                     email = ?, responsable = ?, statut = ?
                 WHERE id = ?"
            );

            $modifier->execute([
                $nom,
                $ice !== "" ? $ice : null,
                $adresse !== "" ? $adresse : null,
                $telephone !== "" ? $telephone : null,
                $email !== "" ? $email : null,
                $responsable !== "" ? $responsable : null,
                $statut,
                $id
            ]);

            reponse(true, "Entreprise modifiée avec succès.");
        }

        // Activer / désactiver une entreprise
        if ($action === "changer_statut") {

            $id = (int) ($donnees["id"] ?? 0);

            if ($id <= 0 || !in_array($statut, ["active", "inactive"], true)) {
                reponse(false, "Informations invalides.");
            }

            $modifierStatut = $pdo->prepare(
                "UPDATE entreprises SET statut = ? WHERE id = ?"
            );

            $modifierStatut->execute([$statut, $id]);

            reponse(true, "Statut de l'entreprise modifié avec succès.");
        }

        reponse(false, "Action non reconnue.");
    }

    http_response_code(405);
    reponse(false, "Méthode non autorisée.");

} catch (Throwable $e) {

    http_response_code(400);
    reponse(false, $e->getMessage());
}
