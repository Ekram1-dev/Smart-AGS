
<?php
session_start();
require_once "../config/database.php";

$erreur = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email = trim($_POST["email"] ?? "");
    $motDePasse = $_POST["mot_de_passe"] ?? "";

    $sql = "SELECT u.id, u.nom, u.email, u.mot_de_passe,
                   u.entreprise_id, r.nom AS role
            FROM utilisateurs u
            INNER JOIN roles r ON u.role_id = r.id
            WHERE u.email = ? AND u.statut = 'actif'
            LIMIT 1";

    $stmt = $pdo->prepare($sql);
    $stmt->execute([$email]);
    $utilisateur = $stmt->fetch();

    if ($utilisateur && password_verify($motDePasse, $utilisateur["mot_de_passe"])) {

        session_regenerate_id(true);

        $_SESSION["utilisateur_id"] = $utilisateur["id"];
        $_SESSION["nom"] = $utilisateur["nom"];
        $_SESSION["email"] = $utilisateur["email"];
        $_SESSION["role"] = $utilisateur["role"];
        $_SESSION["entreprise_id"] = $utilisateur["entreprise_id"];

        header("Location: ../index.php");
        exit();

    } else {
        $erreur = "Email ou mot de passe incorrect.";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Smart-AGS | Connexion</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
* {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
    font-family: 'Inter', sans-serif;
}

body {
    min-height: 100vh;
    background: #27121e;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 25px;
    overflow-x: hidden;
    position: relative;
}

body::before {
    content: "";
    position: fixed;
    width: 500px;
    height: 500px;
    background: #e24b10;
    filter: blur(130px);
    opacity: .45;
    top: -180px;
    left: -120px;
}

body::after {
    content: "";
    position: fixed;
    width: 450px;
    height: 450px;
    background: #d87832;
    filter: blur(150px);
    opacity: .20;
    bottom: -180px;
    right: -100px;
}

.login-wrapper {
    width: 100%;
    max-width: 1050px;
    min-height: 620px;
    display: grid;
    grid-template-columns: 1.05fr 0.95fr;
    background: rgba(255,255,255,.06);
    border: 1px solid rgba(255,255,255,.12);
    border-radius: 28px;
    overflow: hidden;
    backdrop-filter: blur(25px);
    box-shadow: 0 30px 90px rgba(0,0,0,.35);
    position: relative;
    z-index: 1;
}

.brand-panel {
    padding: 55px 48px;
    color: white;
    background: linear-gradient(145deg, #9d1313, #3b192a 75%);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    position: relative;
    overflow: hidden;
}

.brand-panel::before {
    content: "";
    position: absolute;
    width: 330px;
    height: 330px;
    border: 1px solid rgba(255,255,255,.10);
    border-radius: 50%;
    right: -130px;
    top: 100px;
}

.brand-panel::after {
    content: "";
    position: absolute;
    width: 230px;
    height: 230px;
    border: 1px solid rgba(255,255,255,.10);
    border-radius: 50%;
    right: -80px;
    top: 150px;
}

.brand {
    display: flex;
    align-items: center;
    gap: 13px;
    position: relative;
    z-index: 1;
}

.brand-icon {
    width: 48px;
    height: 48px;
    border-radius: 14px;
    background: #e58b35;
    display: flex;
    align-items: center;
    justify-content: center;
    color: white;
    font-size: 23px;
    box-shadow: 0 8px 25px rgba(229,139,53,.3);
}

.brand-name {
    font-size: 25px;
    font-weight: 800;
    letter-spacing: -.8px;
}

.brand-name span {
    color: #f1a34e;
}

.brand-content {
    position: relative;
    z-index: 1;
    margin: 65px 0;
}

.brand-tag {
    display: inline-block;
    padding: 9px 14px;
    border-radius: 30px;
    background: rgba(255,255,255,.10);
    color: #ffd29d;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 1px;
    margin-bottom: 25px;
}

.brand-content h1 {
    font-size: 36px;
    line-height: 1.3;
    margin-bottom: 20px;
    font-weight: 800;
}

.brand-content h1 span {
    color: #f1a34e;
}

.brand-content p {
    color: rgba(255,255,255,.72);
    line-height: 1.9;
    font-size: 14px;
    max-width: 350px;
}

.feature-list {
    display: grid;
    gap: 17px;
    margin-top: 35px;
}

.feature {
    display: flex;
    align-items: center;
    gap: 12px;
    color: rgba(255,255,255,.88);
    font-size: 13px;
}

.feature i {
    color: #f1a34e;
    width: 18px;
}

.brand-footer {
    color: rgba(255,255,255,.45);
    font-size: 11px;
    position: relative;
    z-index: 1;
}

.form-panel {
    padding: 65px 55px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    background: rgba(255,255,255,.96);
}

.form-heading {
    margin-bottom: 35px;
}

.form-heading .welcome {
    color: #d98236;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1.5px;
    text-transform: uppercase;
    margin-bottom: 12px;
}

.form-heading h2 {
    color: #3e1c2d;
    font-size: 29px;
    font-weight: 800;
    margin-bottom: 10px;
}

.form-heading p {
    color: #92909a;
    font-size: 13px;
    line-height: 1.7;
}

.form-group {
    margin-bottom: 23px;
}

.form-group label {
    display: block;
    color: #443642;
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 10px;
}

.input-box {
    position: relative;
}

.input-box i {
    position: absolute;
    left: 16px;
    top: 50%;
    transform: translateY(-50%);
    color: #9b8490;
    font-size: 15px;
}

.input-box input {
    width: 100%;
    height: 52px;
    border: 1px solid #e8e1e5;
    border-radius: 11px;
    background: #faf8f9;
    padding: 0 45px;
    outline: none;
    color: #3e1c2d;
    font-size: 13px;
    transition: .3s;
}

.input-box input:focus {
    border-color: #8a405d;
    background: white;
    box-shadow: 0 0 0 4px rgba(101,40,63,.08);
}

.input-box input::placeholder {
    color: #b6adb3;
}

.toggle-password {
    position: absolute;
    right: 15px;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    color: #9b8490;
}

.error {
    background: #fff0f0;
    border: 1px solid #ffd5d5;
    color: #e7150a;
    padding: 13px;
    border-radius: 10px;
    font-size: 12px;
    margin-bottom: 20px;
}

.login-btn {
    width: 100%;
    height: 53px;
    border: none;
    border-radius: 11px;
    background: linear-gradient(110deg, #6f040d, #d3550c);
    color: white;
    font-size: 14px;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 8px 20px rgba(101,40,63,.20);
    transition: .3s;
    margin-top: 8px;
}

.login-btn:hover {
    background: linear-gradient(110deg, #d87832, #ed9c4d);
    transform: translateY(-2px);
    box-shadow: 0 10px 25px rgba(216,120,50,.25);
}

.login-btn i {
    margin-left: 8px;
}

.security-note {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    color: #99909a;
    font-size: 11px;
    margin-top: 25px;
}

.security-note i {
    color: #5c9d76;
}

.form-footer {
    text-align: center;
    color: #aaa1a8;
    font-size: 10px;
    margin-top: 45px;
}

@media(max-width: 800px) {
    .login-wrapper {
        grid-template-columns: 1fr;
        max-width: 480px;
    }

    .brand-panel {
        padding: 30px;
        min-height: 260px;
    }

    .brand-content {
        margin: 35px 0;
    }

    .brand-content h1 {
        font-size: 26px;
    }

    .feature-list {
        display: none;
    }

    .form-panel {
        padding: 40px 30px;
    }
}

@media(max-width: 400px) {
    body {
        padding: 12px;
    }

    .form-panel {
        padding: 35px 22px;
    }
}
</style>
</head>

<body>

<div class="login-wrapper">

    <section class="brand-panel">

        <div class="brand">
            <div class="brand-icon">
                <i class="fa-solid fa-cubes-stacked"></i>
            </div>

            <div class="brand-name">
                Smart<span>-AGS</span>
            </div>
        </div>

        <div class="brand-content">

            <div class="brand-tag">
                SMART MANAGEMENT SOLUTION
            </div>

            <h1>
                Gérez vos stocks.<br>
                <span>Maîtrisez votre activité.</span>
            </h1>

            <p>
                Une plateforme intelligente pour centraliser
                vos stocks, vos ventes et vos opérations
                dans un espace simple et sécurisé.
            </p>

            <div class="feature-list">
                <div class="feature">
                    <i class="fa-solid fa-chart-line"></i>
                    Suivi intelligent des stocks
                </div>

                <div class="feature">
                    <i class="fa-solid fa-boxes-stacked"></i>
                    Gestion des produits et des ventes
                </div>

                <div class="feature">
                    <i class="fa-solid fa-shield-halved"></i>
                    Accès sécurisé par utilisateur
                </div>
            </div>

        </div>

        <div class="brand-footer">
            © 2026 Smart-AGS. Tous droits réservés.
        </div>

    </section>


    <section class="form-panel">

        <div class="form-heading">
            <div class="welcome">BIENVENUE SUR SMART-AGS</div>

            <h2>Se connecter</h2>

            <p>
                Entrez vos identifiants pour accéder
                à votre espace de gestion.
            </p>
        </div>

        <?php if (!empty($erreur)): ?>
            <div class="error">
                <i class="fa-solid fa-circle-exclamation"></i>
                <?= htmlspecialchars($erreur) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">

            <div class="form-group">
                <label for="email">ADRESSE EMAIL</label>

                <div class="input-box">
                    <i class="fa-regular fa-envelope"></i>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        placeholder="exemple@entreprise.com"
                        required
                    >
                </div>
            </div>

            <div class="form-group">
                <label for="mot_de_passe">MOT DE PASSE</label>

                <div class="input-box">
                    <i class="fa-solid fa-lock"></i>

                    <input
                        type="password"
                        id="mot_de_passe"
                        name="mot_de_passe"
                        placeholder="Entrez votre mot de passe"
                        required
                    >

                    <i class="fa-regular fa-eye toggle-password"
                       id="togglePassword"
                       onclick="togglePassword()"></i>
                </div>
            </div>

            <button type="submit" class="login-btn">
                Se connecter
                <i class="fa-solid fa-arrow-right"></i>
            </button>

        </form>

        <div class="security-note">
            <i class="fa-solid fa-shield-halved"></i>
            Connexion sécurisée à votre espace professionnel
        </div>

        <div class="form-footer">
            SMART-AGS — APPLICATION INTELLIGENTE DE GESTION DES STOCKS
        </div>

    </section>

</div>

<script>
function togglePassword() {

    const password = document.getElementById("mot_de_passe");
    const icon = document.getElementById("togglePassword");

    if (password.type === "password") {
        password.type = "text";
        icon.classList.remove("fa-eye");
        icon.classList.add("fa-eye-slash");
    } else {
        password.type = "password";
        icon.classList.remove("fa-eye-slash");
        icon.classList.add("fa-eye");
    }
}
</script>

</body>
</html>
