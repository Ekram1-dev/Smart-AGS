
<?php
session_start();

if (!isset($_SESSION["utilisateur_id"])) {
    header("Location: auth/login.php");
    exit();
}

require_once "config/database.php";


$entreprise_id = $_SESSION["entreprise_id"];
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM produits WHERE entreprise_id = ?"
);
$stmt->execute([$entreprise_id]);
$totalProduits = $stmt->fetchColumn();
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM entrees_stock WHERE entreprise_id = ?"
);
$stmt->execute([$entreprise_id]);
$totalEntrees = $stmt->fetchColumn();

$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM ventes WHERE entreprise_id = ?"
);
$stmt->execute([$entreprise_id]);
$totalVentes = $stmt->fetchColumn();
$stmt = $pdo->prepare(
    "SELECT COUNT(*) FROM produits
     WHERE entreprise_id = ?
     AND quantite <= seuil_minimum"
);
$stmt->execute([$entreprise_id]);
$totalAlertes = $stmt->fetchColumn();
$stmt = $pdo->prepare(
    "SELECT p.nom, p.quantite, p.seuil_minimum,
            c.nom AS categorie
     FROM produits p
     LEFT JOIN categories c ON p.categorie_id = c.id
     WHERE p.entreprise_id = ?
     ORDER BY p.quantite ASC
     LIMIT 5"
);
$stmt->execute([$entreprise_id]);
$produitsStock = $stmt->fetchAll();

$nomUtilisateur = $_SESSION["nom"] ?? "Utilisateur";
$roleUtilisateur = $_SESSION["role"] ?? "Utilisateur";
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Smart-AGS | Tableau de bord</title>

    <link rel="stylesheet" href="style.css">

    <link rel="preconnect" href="https://fonts.googleapis.com">

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <script src="https://unpkg.com/lucide@latest"></script>
</head>

<body>

<div class="app">

   
    <aside class="sidebar">

        <div class="logo">
            <div class="logo-icon">S</div>
            <div>
                <h2>Smart-AGS</h2>
                <small>STOCK MANAGEMENT</small>
            </div>
        </div>

        <p class="menu-title">WORKSPACE</p>

        <nav class="sidebar-menu">

            <a href="index.php" class="menu-link active">
                <i data-lucide="layout-dashboard"></i>
                <b>Dashboard</b>
            </a>

            <a href="pages/produits.html" class="menu-link">
                <i data-lucide="package"></i>
                <b>Produits</b>
            </a>

            <a href="pages/categories.html" class="menu-link">
                <i data-lucide="tags"></i>
                <b>Catégories</b>
            </a>

            <a href="pages/entrees.html" class="menu-link">
                <i data-lucide="package-plus"></i>
                <b>Entrées de stock</b>
            </a>

            <a href="pages/ventes.html" class="menu-link">
                <i data-lucide="shopping-cart"></i>
                <b>Ventes</b>
            </a>

            <a href="pages/alertes.html" class="menu-link">
                <i data-lucide="bell-ring"></i>
                <b>Alertes de stock</b>
            </a>

            <p class="menu-title">MANAGEMENT</p>

            <a href="pages/clients.html" class="menu-link">
                <i data-lucide="users"></i>
                <b>Clients</b>
            </a>

            <a href="pages/fournisseurs.html" class="menu-link">
                <i data-lucide="truck"></i>
                <b>Fournisseurs</b>
            </a>

            <a href="pages/utilisateurs.html" class="menu-link">
                <i data-lucide="user-round"></i>
                <b>Utilisateurs</b>
            </a>

            <a href="pages/entreprises.html" class="menu-link">
                <i data-lucide="building-2"></i>
                <b>Entreprises</b>
            </a>

            <a href="pages/rapports.html" class="menu-link">
                <i data-lucide="chart-no-axes-combined"></i>
                <b>Rapports</b>
            </a>

        </nav>

    
        <div class="sidebar-bottom">

            <div class="user-avatar">
                <?= htmlspecialchars(strtoupper(substr($nomUtilisateur, 0, 1))) ?>
            </div>

            <div class="user-info">
                <strong id="sidebarNomUtilisateur">
                    <?= htmlspecialchars($nomUtilisateur) ?>
                </strong>

                <small id="sidebarRoleUtilisateur">
                    <?= htmlspecialchars($roleUtilisateur) ?>
                </small>
            </div>

        </div>

    </aside>


    <main class="main">

        <header class="topbar">

            <div>
                <h2>Tableau de bord</h2>
                <p>Bienvenue sur votre espace de gestion.</p>
            </div>

            <div class="top-actions">

                <span class="date" id="date"></span>

                <button class="notification" onclick="showAlerts()" title="Voir les alertes">
                    <i data-lucide="bell"></i>
                </button>

            </div>

        </header>

        <section class="welcome">

            <div>
                <h1>Bienvenue sur Smart-AGS </h1>
                <p>
                    Gérez vos stocks, vos ventes et vos activités
                    en toute simplicité.
                </p>
            </div>

            <div class="welcome-icon">
                <i data-lucide="boxes"></i>
            </div>

        </section>

        <section class="stats">

    
            <a href="pages/produits.html" class="stat-card">

                <div class="stat-icon purple">
                    <i data-lucide="package"></i>
                </div>

                <p>Total des produits</p>

                <h2 id="totalProduits">
                    <?= (int) $totalProduits ?>
                </h2>

                <small>Produits enregistrés</small>

            </a>

    
            <a href="pages/entrees.html" class="stat-card">

                <div class="stat-icon green">
                    <i data-lucide="package-plus"></i>
                </div>

                <p>Entrées de stock</p>

                <h2>
                    <?= (int) $totalEntrees ?>
                </h2>

                <small>Opérations enregistrées</small>

            </a>

            <a href="pages/ventes.html" class="stat-card">

                <div class="stat-icon orange">
                    <i data-lucide="shopping-cart"></i>
                </div>

                <p>Total des ventes</p>

                <h2>
                    <?= (int) $totalVentes ?>
                </h2>

                <small>Ventes enregistrées</small>

            </a>

            <a href="pages/alertes.html" class="stat-card">

                <div class="stat-icon red">
                    <i data-lucide="alert-triangle"></i>
                </div>

                <p>Alertes de stock</p>

                <h2 id="totalAlertes">
                    <?= (int) $totalAlertes ?>
                </h2>

                <small>Produits à surveiller</small>

            </a>

        </section>


        <section class="content-grid">

           
            <div class="panel">

                <div class="panel-header">

                    <div>
                        <h3>État du stock</h3>
                        <p>Suivi des quantités disponibles</p>
                    </div>

                    <a href="pages/produits.html">Voir tout</a>

                </div>

                <div class="table-container">

                    <table>

                        <thead>
                            <tr>
                                <th>Produit</th>
                                <th>Catégorie</th>
                                <th>Quantité</th>
                                <th>État</th>
                            </tr>
                        </thead>

                        <tbody id="stockTable">

                            <?php foreach ($produitsStock as $produit): ?>

                                <tr>

                                    <td>
                                        <?= htmlspecialchars($produit["nom"]) ?>
                                    </td>

                                    <td>
                                        <?= htmlspecialchars($produit["categorie"] ?? "Sans catégorie") ?>
                                    </td>

                                    <td>
                                        <?= (int) $produit["quantite"] ?>
                                    </td>

                                    <td>

                                        <?php if ($produit["quantite"] == 0): ?>

                                            <span class="status danger">
                                                Rupture
                                            </span>

                                        <?php elseif ($produit["quantite"] <= $produit["seuil_minimum"]): ?>

                                            <span class="status low">
                                                Stock faible
                                            </span>

                                        <?php else: ?>

                                            <span class="status normal">
                                                Normal
                                            </span>

                                        <?php endif; ?>

                                    </td>

                                </tr>

                            <?php endforeach; ?>

                            <?php if (empty($produitsStock)): ?>

                                <tr>
                                    <td colspan="4">
                                        Aucun produit enregistré.
                                    </td>
                                </tr>

                            <?php endif; ?>

                        </tbody>

                    </table>

                </div>

            </div>
            <div class="panel alerts-panel">

                <div class="panel-header">

                    <div>
                        <h3>Alertes récentes</h3>
                        <p>Notifications importantes</p>
                    </div>

                </div>

                <div class="alert-item">

                    <span class="alert-symbol red-bg">
                        <i data-lucide="alert-circle"></i>
                    </span>

                    <div>
                        <strong>Consulter les alertes</strong>
                        <p><?= (int) $totalAlertes ?> produit(s) à surveiller.</p>
                    </div>

                </div>

                <a href="pages/alertes.html" class="all-alerts">
                    Consulter les alertes
                    <i data-lucide="arrow-right"></i>
                </a>

            </div>

        </section>

        <section class="panel recent-panel">

            <div class="panel-header">

                <div>
                    <h3>Activités récentes</h3>
                    <p>Accès rapide aux dernières opérations</p>
                </div>

            </div>

            <div class="activity-links">

                <a href="pages/entrees.html">
                    <i data-lucide="package-plus"></i>
                    Consulter les entrées de stock
                </a>

                <a href="pages/ventes.html">
                    <i data-lucide="shopping-cart"></i>
                    Consulter les ventes
                </a>

                <a href="pages/rapports.html">
                    <i data-lucide="chart-no-axes-combined"></i>
                    Consulter les rapports
                </a>

            </div>

        </section>

        <footer>
            © 2026 Smart-AGS - Application intelligente de gestion des stocks.
        </footer>

    </main>

</div>

<script src="js/app.js"></script>

<script>
    lucide.createIcons();
</script>

</body>
</html>
