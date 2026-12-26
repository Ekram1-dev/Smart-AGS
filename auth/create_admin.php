<?php

require_once "../config/database.php";


$stmt = $pdo->prepare(
    "SELECT id FROM entreprises WHERE nom = ? LIMIT 1"
);
$stmt->execute(["Intelligent Demo"]);
$entreprise = $stmt->fetch();

if (!$entreprise) {
    die("Entreprise introuvable.");
}


$stmt = $pdo->prepare(
    "SELECT id FROM roles WHERE nom = ? LIMIT 1"
);
$stmt->execute(["Administrateur"]);
$role = $stmt->fetch();

if (!$role) {
    die("Rôle Administrateur introuvable.");
}

$email = "admin@smartags.ma";

$stmt = $pdo->prepare(
    "SELECT id FROM utilisateurs WHERE email = ?"
);
$stmt->execute([$email]);

if ($stmt->fetch()) {
    die("Le compte Administrateur existe déjà.");
}
$motDePasse = password_hash("CHANGEZ_MOI", PASSWORD_DEFAULT);

$stmt = $pdo->prepare(
    "INSERT INTO utilisateurs
    (entreprise_id, role_id, nom, email, mot_de_passe, statut)
    VALUES (?, ?, ?, ?, ?, 'actif')"
);

$stmt->execute([
    $entreprise["id"],
    $role["id"],
    "Administrateur",
    $email,
    $motDePasse
]);

echo "Compte Administrateur créé avec succès !";

?>
