
<?php

require_once "config/database.php";

try {

    $nom = "Responsable Test";
    $email = "responsable@smartags.ma";
    $telephone = "0612345678";
    $mot_de_passe = password_hash("CHANGEZ_MOI", PASSWORD_DEFAULT);

    $entreprise_id = 1;
    $role_id = 2;


    $verification = $pdo->prepare(
        "SELECT id FROM utilisateurs WHERE email = ?"
    );
    $verification->execute([$email]);

    if ($verification->fetch()) {
        exit("Ce compte existe déjà.");
    }

    $requete = $pdo->prepare(
        "INSERT INTO utilisateurs
        (entreprise_id, role_id, nom, email, telephone, mot_de_passe, statut)
        VALUES (?, ?, ?, ?, ?, ?, 'actif')"
    );

    $requete->execute([
        $entreprise_id,
        $role_id,
        $nom,
        $email,
        $telephone,
        $mot_de_passe
    ]);

    echo "Compte Responsable créé avec succès !";

    echo "<br>Email : " . htmlspecialchars($email);
   echo "<br>Mot de passe : CHANGEZ_MOI";

} catch (PDOException $e) {

    echo "Erreur : " . htmlspecialchars($e->getMessage());

}
