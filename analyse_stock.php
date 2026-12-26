<?php
session_start();

require_once __DIR__ . '/config/database.php';

if (!isset($_SESSION['entreprise_id'])) {
    die("Accès non autorisé.");
}

$entrepriseId = (int) $_SESSION['entreprise_id'];
$sql = "
    SELECT
        p.id,
        p.nom,
        p.reference,
        p.quantite,
        p.prix_achat,

        COALESCE(SUM(e.quantite), 0) AS total_entrees,

        COALESCE(
            SUM(e.quantite * e.prix_unitaire), 0
        ) AS valeur_entrees

    FROM produits p

    LEFT JOIN entrees_stock e
        ON e.produit_id = p.id
        AND e.entreprise_id = p.entreprise_id

    WHERE p.entreprise_id = :entreprise_id

    GROUP BY
        p.id,
        p.nom,
        p.reference,
        p.quantite,
        p.prix_achat

    ORDER BY p.nom ASC
";

$stmt = $pdo->prepare($sql);

$stmt->execute([
    'entreprise_id' => $entrepriseId
]);

$produits = $stmt->fetchAll();

$totalValeur = 0;
$totalProduits = count($produits);
$totalQuantite = 0;

foreach ($produits as &$produit) {

    $quantiteEntree = (int) $produit['total_entrees'];

    if ($quantiteEntree > 0) {

        
        $cump = (float) $produit['valeur_entrees']
              / $quantiteEntree;

        $source = "Calculé à partir des entrées";

    } else {

        
        $cump = (float) $produit['prix_achat'];

        $source = "Estimation : prix d'achat actuel";

    }

    $valeurStock = (int) $produit['quantite'] * $cump;

    $produit['cump'] = $cump;
    $produit['valeur_stock'] = $valeurStock;
    $produit['source'] = $source;

    $totalValeur += $valeurStock;
    $totalQuantite += (int) $produit['quantite'];
}

unset($produit);

?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">

    <meta name="viewport"
          content="width=device-width, initial-scale=1.0">

    <title>Analyse du stock - Smart-AGS</title>

    <style>

        body {
            margin: 0;
            padding: 30px;
            background: #f4f5f7;
            font-family: Arial, sans-serif;
            color: #333;
        }

        .container {
            max-width: 1200px;
            margin: auto;
        }

        h1 {
            color: #781d35;
            margin-bottom: 8px;
        }

        .description {
            color: #777;
            margin-bottom: 25px;
        }

        .stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            box-shadow: 0 3px 12px rgba(0,0,0,0.05);
        }

        .stat-card h3 {
            font-size: 14px;
            color: #777;
            margin-top: 0;
        }

        .stat-card p {
            font-size: 25px;
            font-weight: bold;
            color: #781d35;
            margin-bottom: 0;
        }

        .table-card {
            background: white;
            padding: 22px;
            border-radius: 12px;
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 15px;
        }

        th, td {
            padding: 14px;
            text-align: left;
            border-bottom: 1px solid #eee;
        }

        th {
            background: #781d35;
            color: white;
        }

        tr:hover {
            background: #faf6f7;
        }

        .method {
            background: #fff0e5;
            color: #c45b20;
            padding: 6px 10px;
            border-radius: 6px;
            font-size: 12px;
        }

        .note {
            background: #fff7e8;
            padding: 15px;
            border-radius: 8px;
            margin-top: 20px;
            color: #805c22;
            font-size: 13px;
        }

        @media(max-width: 700px) {
            body {
                padding: 15px;
            }

            .stats {
                grid-template-columns: 1fr;
            }
        }

    </style>

</head>

<body>

<div class="container">

    <h1>Analyse du stock</h1>

    <p class="description">
        Méthodes scientifiques de gestion et d'optimisation
        des stocks - Smart-AGS
    </p>

    <div class="stats">

        <div class="stat-card">
            <h3>Nombre de produits</h3>
            <p><?= $totalProduits ?></p>
        </div>

        <div class="stat-card">
            <h3>Quantité totale en stock</h3>
            <p><?= number_format($totalQuantite, 0, ',', ' ') ?></p>
        </div>

        <div class="stat-card">
            <h3>Valeur estimée du stock</h3>
            <p><?= number_format($totalValeur, 2, ',', ' ') ?> DH</p>
        </div>

    </div>

    <div class="table-card">

        <h2>Méthode CUMP</h2>

        <p>
            Coût Unitaire Moyen Pondéré
        </p>

        <table>

            <thead>
                <tr>
                    <th>Produit</th>
                    <th>Quantité</th>
                    <th>Prix d'achat</th>
                    <th>CUMP</th>
                    <th>Valeur du stock</th>
                    <th>Source</th>
                </tr>
            </thead>

            <tbody>

            <?php foreach ($produits as $p): ?>

                <tr>

                    <td>
                        <?= htmlspecialchars($p['nom']) ?>
                    </td>

                    <td>
                        <?= (int) $p['quantite'] ?>
                    </td>

                    <td>
                        <?= number_format(
                            (float) $p['prix_achat'],
                            2, ',', ' '
                        ) ?> DH
                    </td>

                    <td>
                        <strong>
                            <?= number_format(
                                $p['cump'],
                                2, ',', ' '
                            ) ?> DH
                        </strong>
                    </td>

                    <td>
                        <?= number_format(
                            $p['valeur_stock'],
                            2, ',', ' '
                        ) ?> DH
                    </td>

                    <td>
                        <span class="method">
                            <?= htmlspecialchars($p['source']) ?>
                        </span>
                    </td>

                </tr>

            <?php endforeach; ?>

            </tbody>

        </table>

        <div class="note">
            Attention : le CUMP affiché est calculé à partir
            des entrées enregistrées. Pour les produits sans
            entrée, le prix d'achat actuel est utilisé comme
            estimation. Les stocks initiaux et l'historique
            chronologique devront être intégrés pour obtenir
            un CUMP historique exact.
        </div>

    </div>

</div>

</body>
</html>

