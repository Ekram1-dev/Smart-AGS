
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

try {

    $methode = $_SERVER["REQUEST_METHOD"];

    if ($methode === "GET") {

        $sql = "
            SELECT
                id,
                nom,
                type_client,
                ice,
                telephone,
                email,
                adresse,
                ville,
                statut
            FROM clients
            WHERE entreprise_id = :entreprise_id
            ORDER BY id DESC
        ";

        $stmt = $pdo->prepare($sql);

        $stmt->execute([
            ":entreprise_id" => $entreprise_id
        ]);

        $clients = $stmt->fetchAll();

        $totalClients = count($clients);
        $clientsActifs = 0;

        foreach ($clients as $client) {

            if ($client["statut"] === "actif") {
                $clientsActifs++;
            }

        }

        reponse(true, "Clients chargés avec succès.", [
            "clients" => $clients,
            "statistiques" => [
                "total" => $totalClients,
                "actifs" => $clientsActifs
            ]
        ]);
    }

    if ($methode === "POST") {

        $donnees = json_decode(
            file_get_contents("php://input"),
            true
        );

        if (!is_array($donnees)) {
            reponse(false, "Données invalides.");
        }

        $action = $donnees["action"] ?? "";

        if ($action === "ajouter") {

            $nom = trim($donnees["nom"] ?? "");
            $type = strtolower(trim($donnees["type_client"] ?? "particulier"));
            $ice = trim($donnees["ice"] ?? "");
            $telephone = trim($donnees["telephone"] ?? "");
            $email = trim($donnees["email"] ?? "");
            $adresse = trim($donnees["adresse"] ?? "");
            $ville = trim($donnees["ville"] ?? "");
            $statut = strtolower(trim($donnees["statut"] ?? "actif"));

            if ($nom === "" || $telephone === "" || $email === "") {
                reponse(false, "Veuillez remplir les champs obligatoires.");
            }

            if (!in_array($type, ["particulier", "entreprise"], true)) {
                reponse(false, "Type de client invalide.");
            }

            if (!in_array($statut, ["actif", "inactif"], true)) {
                reponse(false, "Statut invalide.");
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                reponse(false, "Adresse email invalide.");
            }

            $sql = "
                INSERT INTO clients (
                    entreprise_id,
                    nom,
                    type_client,
                    ice,
                    telephone,
                    email,
                    adresse,
                    ville,
                    statut
                )
                VALUES (
                    :entreprise_id,
                    :nom,
                    :type_client,
                    :ice,
                    :telephone,
                    :email,
                    :adresse,
                    :ville,
                    :statut
                )
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ":entreprise_id" => $entreprise_id,
                ":nom" => $nom,
                ":type_client" => $type,
                ":ice" => $ice !== "" ? $ice : null,
                ":telephone" => $telephone,
                ":email" => $email,
                ":adresse" => $adresse !== "" ? $adresse : null,
                ":ville" => $ville !== "" ? $ville : null,
                ":statut" => $statut
            ]);

            reponse(true, "Client ajouté avec succès.");
        }

        if ($action === "modifier") {

            $id = (int) ($donnees["id"] ?? 0);

            $nom = trim($donnees["nom"] ?? "");
            $type = strtolower(trim($donnees["type_client"] ?? ""));
            $ice = trim($donnees["ice"] ?? "");
            $telephone = trim($donnees["telephone"] ?? "");
            $email = trim($donnees["email"] ?? "");
            $adresse = trim($donnees["adresse"] ?? "");
            $ville = trim($donnees["ville"] ?? "");
            $statut = strtolower(trim($donnees["statut"] ?? ""));

            if ($id <= 0 || $nom === "" || $telephone === "" || $email === "") {
                reponse(false, "Informations du client invalides.");
            }

            if (!in_array($type, ["particulier", "entreprise"], true)) {
                reponse(false, "Type de client invalide.");
            }

            if (!in_array($statut, ["actif", "inactif"], true)) {
                reponse(false, "Statut invalide.");
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                reponse(false, "Adresse email invalide.");
            }

            $sql = "
                UPDATE clients
                SET
                    nom = :nom,
                    type_client = :type_client,
                    ice = :ice,
                    telephone = :telephone,
                    email = :email,
                    adresse = :adresse,
                    ville = :ville,
                    statut = :statut
                WHERE id = :id
                AND entreprise_id = :entreprise_id
            ";

            $stmt = $pdo->prepare($sql);

            $stmt->execute([
                ":nom" => $nom,
                ":type_client" => $type,
                ":ice" => $ice !== "" ? $ice : null,
                ":telephone" => $telephone,
                ":email" => $email,
                ":adresse" => $adresse !== "" ? $adresse : null,
                ":ville" => $ville !== "" ? $ville : null,
                ":statut" => $statut,
                ":id" => $id,
                ":entreprise_id" => $entreprise_id
            ]);

            reponse(true, "Client modifié avec succès.");
        }

        if ($action === "supprimer") {

            $id = (int) ($donnees["id"] ?? 0);

            if ($id <= 0) {
                reponse(false, "Identifiant du client invalide.");
            }
            $verification = $pdo->prepare("
                SELECT COUNT(*)
                FROM ventes
                WHERE client_id = :id
                AND entreprise_id = :entreprise_id
            ");

            $verification->execute([
                ":id" => $id,
                ":entreprise_id" => $entreprise_id
            ]);

            if ((int) $verification->fetchColumn() > 0) {
                reponse(
                    false,
                    "Impossible de supprimer ce client : il possède déjà des ventes."
                );
            }

            $stmt = $pdo->prepare("
                DELETE FROM clients
                WHERE id = :id
                AND entreprise_id = :entreprise_id
            ");

            $stmt->execute([
                ":id" => $id,
                ":entreprise_id" => $entreprise_id
            ]);

            if ($stmt->rowCount() === 0) {
                reponse(false, "Client introuvable.");
            }

            reponse(true, "Client supprimé avec succès.");
        }

        reponse(false, "Action inconnue.");
    }

    reponse(false, "Méthode non autorisée.");

} catch (PDOException $e) {

    http_response_code(500);

    reponse(
        false,
        "Erreur lors de l'opération sur les clients."
    );

}
