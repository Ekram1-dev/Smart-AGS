
<?php
session_start();

header("Content-Type: application/json; charset=UTF-8");

require_once "../config/database.php";

function reponse($success, $message, $data = []) {
    echo json_encode(
        array_merge(
            [
                "success" => $success,
                "message" => $message
            ],
            $data
        ),
        JSON_UNESCAPED_UNICODE
    );
    exit;
}
if (
    !isset($_SESSION["utilisateur_id"]) ||
    !isset($_SESSION["entreprise_id"])
) {
    http_response_code(401);
    reponse(false, "Vous devez vous connecter.");
}

$entreprise_id = (int) $_SESSION["entreprise_id"];
$utilisateur_id = (int) $_SESSION["utilisateur_id"];
$methode = $_SERVER["REQUEST_METHOD"];

try {

    if ($methode === "GET") {
        $requeteProduits = $pdo->prepare(
            "SELECT id, nom, reference, quantite, prix_achat, cump
             FROM produits
             WHERE entreprise_id = ?
             ORDER BY nom ASC"
        );

        $requeteProduits->execute([$entreprise_id]);
        $requeteFournisseurs = $pdo->prepare(
            "SELECT id, nom
             FROM fournisseurs
             WHERE entreprise_id = ?
             AND statut = 'actif'
             ORDER BY nom ASC"
        );

        $requeteFournisseurs->execute([$entreprise_id]);
        $requeteEntrees = $pdo->prepare(
            "SELECT
                e.id,
                e.produit_id,
                e.fournisseur_id,
                e.quantite,
                e.prix_unitaire,
                e.date_entree,
                p.nom AS produit_nom,
                p.cump AS cump_actuel,
                f.nom AS fournisseur_nom,
                (e.quantite * e.prix_unitaire) AS valeur_totale

             FROM entrees_stock e

             INNER JOIN produits p
                ON p.id = e.produit_id
                AND p.entreprise_id = e.entreprise_id

             LEFT JOIN fournisseurs f
                ON f.id = e.fournisseur_id
                AND f.entreprise_id = e.entreprise_id

             WHERE e.entreprise_id = ?

             ORDER BY e.id DESC"
        );

        $requeteEntrees->execute([$entreprise_id]);

        reponse(true, "Données chargées avec succès.", [
            "produits" => $requeteProduits->fetchAll(PDO::FETCH_ASSOC),
            "fournisseurs" => $requeteFournisseurs->fetchAll(PDO::FETCH_ASSOC),
            "entrees" => $requeteEntrees->fetchAll(PDO::FETCH_ASSOC)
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

        $produit_id = (int) ($donnees["produit_id"] ?? 0);

        $fournisseur_id = (int) ($donnees["fournisseur_id"] ?? 0);

        $quantite = filter_var(
            $donnees["quantite"] ?? null,
            FILTER_VALIDATE_INT
        );

        $prix_unitaire = $donnees["prix_unitaire"] ?? null;

        $date_entree = $donnees["date_entree"] ?? "";
        if (
            $produit_id <= 0 ||
            $fournisseur_id <= 0 ||
            $quantite === false ||
            $quantite === null ||
            $quantite <= 0 ||
            !is_numeric($prix_unitaire) ||
            !is_finite((float) $prix_unitaire) ||
            (float) $prix_unitaire <= 0 ||
            !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date_entree)
        ) {
            reponse(false, "Veuillez vérifier les informations saisies.");
        }
        $date = DateTime::createFromFormat("!Y-m-d", $date_entree);

        if (
            !$date ||
            $date->format("Y-m-d") !== $date_entree
        ) {
            reponse(false, "Date invalide.");
        }

        $prix_unitaire = round((float) $prix_unitaire, 2);
        $pdo->beginTransaction();


        $checkProduit = $pdo->prepare(
            "SELECT id, quantite, cump, prix_achat
             FROM produits
             WHERE id = ?
             AND entreprise_id = ?
             FOR UPDATE"
        );

        $checkProduit->execute([
            $produit_id,
            $entreprise_id
        ]);

        $produit = $checkProduit->fetch(PDO::FETCH_ASSOC);

        if (!$produit) {
            throw new Exception("Produit introuvable.");
        }

        $ancienneQuantite = (int) $produit["quantite"];
        $ancienCUMP = (float) $produit["cump"];
        $ancienPrixAchat = (float) $produit["prix_achat"];
        if ($ancienneQuantite > 0 && $ancienCUMP <= 0) {
            $ancienCUMP = $ancienPrixAchat;
        }

        $checkFournisseur = $pdo->prepare(
            "SELECT id
             FROM fournisseurs
             WHERE id = ?
             AND entreprise_id = ?
             AND statut = 'actif'"
        );

        $checkFournisseur->execute([
            $fournisseur_id,
            $entreprise_id
        ]);

        if (!$checkFournisseur->fetch()) {
            throw new Exception("Fournisseur invalide.");
        }

        $quantiteTotale = $ancienneQuantite + $quantite;

        $valeurAncienStock =
            $ancienneQuantite * $ancienCUMP;

        $valeurNouvelleEntree =
            $quantite * $prix_unitaire;

        if ($quantiteTotale > 0) {

            $nouveauCUMP = (
                $valeurAncienStock + $valeurNouvelleEntree
            ) / $quantiteTotale;

        } else {

            $nouveauCUMP = 0;

        }

        $nouveauCUMP = round($nouveauCUMP, 4);

        $ajouter = $pdo->prepare(
            "INSERT INTO entrees_stock
            (
                entreprise_id,
                produit_id,
                fournisseur_id,
                utilisateur_id,
                quantite,
                prix_unitaire,
                date_entree
            )
            VALUES (?, ?, ?, ?, ?, ?, ?)"
        );

        $ajouter->execute([
            $entreprise_id,
            $produit_id,
            $fournisseur_id,
            $utilisateur_id,
            $quantite,
            $prix_unitaire,
            $date_entree
        ]);

        $nouvelleEntreeId = (int) $pdo->lastInsertId();


        $majStock = $pdo->prepare(
            "UPDATE produits
             SET quantite = ?,
                 cump = ?
             WHERE id = ?
             AND entreprise_id = ?"
        );

        $majStock->execute([
            $quantiteTotale,
            $nouveauCUMP,
            $produit_id,
            $entreprise_id
        ]);

        if ($majStock->rowCount() !== 1) {
            throw new Exception("Impossible de mettre à jour le stock.");
        }

        $pdo->commit();

        reponse(true, "Entrée enregistrée avec succès. CUMP mis à jour.", [
            "id" => $nouvelleEntreeId,
            "ancienne_quantite" => $ancienneQuantite,
            "nouvelle_quantite" => $quantiteTotale,
            "ancien_cump" => round($ancienCUMP, 4),
            "nouveau_cump" => $nouveauCUMP,
            "valeur_nouvelle_entree" => round($valeurNouvelleEntree, 2)
        ]);
    }

    http_response_code(405);
    reponse(false, "Méthode non autorisée.");

} catch (Throwable $e) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(400);

    reponse(false, $e->getMessage());
}
