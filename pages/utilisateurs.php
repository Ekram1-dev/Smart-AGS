
<?php

session_start();

header("Content-Type: application/json; charset=UTF-8");

require_once "../config/database.php";
function reponse($success, $message, $data = null) {
    echo json_encode([
        "success" => $success,
        "message" => $message,
        "data" => $data
    ], JSON_UNESCAPED_UNICODE);
    exit;
}

try {
    if (!isset($_SESSION["utilisateur_id"])) {
        http_response_code(401);
        reponse(false, "Veuillez vous connecter.");
    }

    $role = $_SESSION["role"] ?? "";
    $entrepriseSession = $_SESSION["entreprise_id"] ?? null;
    if (!in_array($role, ["Administrateur", "Responsable"], true)) {
        http_response_code(403);
        reponse(false, "Accès non autorisé.");
    }

    $methode = $_SERVER["REQUEST_METHOD"];
    if ($methode === "GET") {
        if ($role === "Administrateur") {

            $stmtEntreprises = $pdo->query(
                "SELECT id, nom FROM entreprises ORDER BY nom"
            );

        } else {

            $stmtEntreprises = $pdo->prepare(
                "SELECT id, nom FROM entreprises WHERE id = ?"
            );

            $stmtEntreprises->execute([$entrepriseSession]);
        }

        $entreprises = $stmtEntreprises->fetchAll();
        $roles = $pdo->query(
            "SELECT id, nom FROM roles ORDER BY id"
        )->fetchAll();
        $sql = "
            SELECT
                u.id,
                u.nom,
                u.email,
                u.telephone,
                u.statut,
                u.entreprise_id,
                u.role_id,
                r.nom AS role,
                e.nom AS entreprise
            FROM utilisateurs u
            INNER JOIN roles r ON u.role_id = r.id
            INNER JOIN entreprises e ON u.entreprise_id = e.id
        ";

        if ($role === "Responsable") {

            $sql .= "
                WHERE u.entreprise_id = ?
                AND r.nom <> 'Administrateur'
            ";

            $stmt = $pdo->prepare($sql . " ORDER BY u.id DESC");
            $stmt->execute([$entrepriseSession]);

        } else {

            $stmt = $pdo->query($sql . " ORDER BY u.id DESC");
        }

        $utilisateurs = $stmt->fetchAll();
        $total = count($utilisateurs);
        $actifs = 0;
        $inactifs = 0;

        foreach ($utilisateurs as $u) {

            if ($u["statut"] === "actif") {
                $actifs++;
            } else {
                $inactifs++;
            }
        }

        reponse(true, "Données chargées avec succès.", [
            "utilisateurs" => $utilisateurs,
            "entreprises" => $entreprises,
            "roles" => $roles,
            "stats" => [
                "total" => $total,
                "actifs" => $actifs,
                "inactifs" => $inactifs
            ]
        ]);
    }
    if ($methode === "POST") {

        $donnees = json_decode(file_get_contents("php://input"), true);

        if (!is_array($donnees)) {
            http_response_code(400);
            reponse(false, "Données invalides.");
        }

        $action = $donnees["action"] ?? "";
        if ($action === "ajouter") {

            $nom = trim($donnees["nom"] ?? "");
            $email = trim($donnees["email"] ?? "");
            $telephone = trim($donnees["telephone"] ?? "");
            $motDePasse = $donnees["mot_de_passe"] ?? "";
            $roleId = (int)($donnees["role_id"] ?? 0);
            $entrepriseId = (int)($donnees["entreprise_id"] ?? 0);
            $statut = strtolower($donnees["statut"] ?? "actif");

            if ($nom === "" || $email === "" || $motDePasse === "") {
                http_response_code(400);
                reponse(false, "Veuillez remplir les champs obligatoires.");
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                http_response_code(400);
                reponse(false, "Adresse email invalide.");
            }

            if (strlen($motDePasse) < 8) {
                http_response_code(400);
                reponse(false, "Le mot de passe doit contenir au moins 8 caractères.");
            }

            if (!in_array($statut, ["actif", "inactif"], true)) {
                http_response_code(400);
                reponse(false, "Statut invalide.");
            }
            if ($role === "Responsable") {
                $entrepriseId = (int)$entrepriseSession;
            }
            $checkEntreprise = $pdo->prepare(
                "SELECT id FROM entreprises WHERE id = ?"
            );

            $checkEntreprise->execute([$entrepriseId]);

            if (!$checkEntreprise->fetch()) {
                http_response_code(400);
                reponse(false, "Entreprise introuvable.");
            }
            $checkRole = $pdo->prepare(
                "SELECT id, nom FROM roles WHERE id = ?"
            );

            $checkRole->execute([$roleId]);
            $roleChoisi = $checkRole->fetch();

            if (!$roleChoisi) {
                http_response_code(400);
                reponse(false, "Rôle introuvable.");
            }
            if (
                $role === "Responsable" &&
                $roleChoisi["nom"] === "Administrateur"
            ) {
                http_response_code(403);
                reponse(false, "Vous ne pouvez pas créer un Administrateur.");
            }
            $checkEmail = $pdo->prepare(
                "SELECT id FROM utilisateurs WHERE email = ?"
            );

            $checkEmail->execute([$email]);

            if ($checkEmail->fetch()) {
                http_response_code(409);
                reponse(false, "Cette adresse email est déjà utilisée.");
            }
            $hash = password_hash($motDePasse, PASSWORD_DEFAULT);
            $insert = $pdo->prepare("
                INSERT INTO utilisateurs
                (
                    entreprise_id,
                    role_id,
                    nom,
                    email,
                    telephone,
                    mot_de_passe,
                    statut
                )
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");

            $insert->execute([
                $entrepriseId,
                $roleId,
                $nom,
                $email,
                $telephone,
                $hash,
                $statut
            ]);

            reponse(true, "Utilisateur ajouté avec succès.");
        }
        if ($action === "modifier") {

            $id = (int)($donnees["id"] ?? 0);
            $nom = trim($donnees["nom"] ?? "");
            $email = trim($donnees["email"] ?? "");
            $telephone = trim($donnees["telephone"] ?? "");
            $roleId = (int)($donnees["role_id"] ?? 0);
            $statut = strtolower($donnees["statut"] ?? "actif");

            if ($id <= 0 || $nom === "" || $email === "") {
                http_response_code(400);
                reponse(false, "Informations invalides.");
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                http_response_code(400);
                reponse(false, "Adresse email invalide.");
            }

            if (!in_array($statut, ["actif", "inactif"], true)) {
                http_response_code(400);
                reponse(false, "Statut invalide.");
            }
            $check = $pdo->prepare("
                SELECT
                    u.id,
                    u.entreprise_id,
                    r.nom AS role
                FROM utilisateurs u
                INNER JOIN roles r ON u.role_id = r.id
                WHERE u.id = ?
            ");

            $check->execute([$id]);
            $existant = $check->fetch();

            if (!$existant) {
                http_response_code(404);
                reponse(false, "Utilisateur introuvable.");
            }
            if (
                $role === "Responsable" &&
                (int)$existant["entreprise_id"] !== (int)$entrepriseSession
            ) {
                http_response_code(403);
                reponse(false, "Utilisateur hors de votre entreprise.");
            }
            if (
                $role === "Responsable" &&
                $existant["role"] === "Administrateur"
            ) {
                http_response_code(403);
                reponse(false, "Vous ne pouvez pas modifier un Administrateur.");
            }
            $checkRole = $pdo->prepare(
                "SELECT id, nom FROM roles WHERE id = ?"
            );

            $checkRole->execute([$roleId]);
            $roleChoisi = $checkRole->fetch();

            if (!$roleChoisi) {
                http_response_code(400);
                reponse(false, "Rôle introuvable.");
            }
            if (
                $role === "Responsable" &&
                $roleChoisi["nom"] === "Administrateur"
            ) {
                http_response_code(403);
                reponse(false, "Vous ne pouvez pas attribuer le rôle Administrateur.");
            }
            $emailCheck = $pdo->prepare(
                "SELECT id FROM utilisateurs WHERE email = ? AND id != ?"
            );

            $emailCheck->execute([$email, $id]);

            if ($emailCheck->fetch()) {
                http_response_code(409);
                reponse(false, "Cette adresse email est déjà utilisée.");
            }
            $update = $pdo->prepare("
                UPDATE utilisateurs
                SET
                    nom = ?,
                    email = ?,
                    telephone = ?,
                    role_id = ?,
                    statut = ?
                WHERE id = ?
            ");

            $update->execute([
                $nom,
                $email,
                $telephone,
                $roleId,
                $statut,
                $id
            ]);

            reponse(true, "Utilisateur modifié avec succès.");
        }
        if ($action === "supprimer") {

            $id = (int)($donnees["id"] ?? 0);

            if ($id <= 0) {
                http_response_code(400);
                reponse(false, "Identifiant invalide.");
            }
            if ($id === (int)$_SESSION["utilisateur_id"]) {
                http_response_code(403);
                reponse(false, "Vous ne pouvez pas supprimer votre propre compte.");
            }
            $check = $pdo->prepare("
                SELECT
                    u.id,
                    u.entreprise_id,
                    r.nom AS role
                FROM utilisateurs u
                INNER JOIN roles r ON u.role_id = r.id
                WHERE u.id = ?
            ");

            $check->execute([$id]);
            $existant = $check->fetch();

            if (!$existant) {
                http_response_code(404);
                reponse(false, "Utilisateur introuvable.");
            }
            if (
                $role === "Responsable" &&
                (int)$existant["entreprise_id"] !== (int)$entrepriseSession
            ) {
                http_response_code(403);
                reponse(false, "Utilisateur hors de votre entreprise.");
            }

            if (
                $role === "Responsable" &&
                $existant["role"] === "Administrateur"
            ) {
                http_response_code(403);
                reponse(false, "Vous ne pouvez pas supprimer un Administrateur.");
            }

            $delete = $pdo->prepare(
                "DELETE FROM utilisateurs WHERE id = ?"
            );

            $delete->execute([$id]);

            reponse(true, "Utilisateur supprimé avec succès.");
        }

        http_response_code(400);
        reponse(false, "Action inconnue.");
    }

    http_response_code(405);
    reponse(false, "Méthode non autorisée.");

} catch (PDOException $e) {

    http_response_code(500);
    reponse(false, "Erreur base de données : " . $e->getMessage());

} catch (Throwable $e) {

    http_response_code(500);
    reponse(false, "Erreur serveur : " . $e->getMessage());
}
