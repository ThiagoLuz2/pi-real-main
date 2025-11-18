<?php

session_start();
require 'Banco/config.php';
$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $senha = $_POST['senha'] ?? '';

    $stmt = $pdo->prepare("SELECT id_usario, nome_usuario, senha FROM usuario WHERE email = ?");
    $stmt->execute([$email]);

    if ($stmt->rowCount() === 1) {
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        if (password_verify($senha, $user['senha'])) {
            $_SESSION['usuario_id'] = $user['id_usario'];
            $_SESSION['usuario_nome'] = $user['nome_usuario'];
            $_SESSION['usuario_email'] = $email;
            $sucesso = "Login realizado com sucesso!";
            header('Location: index.php');
            exit;
        } else {
            $erro = "Senha incorreta!";
        }
    } else {
        $erro = "Email não cadastrado!";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>NaHoraDoCheckIn - Entrar</title>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=home" />
</head>
<style>
 :root {
        --azul-principal: #023047;
        --azul-medio: #126782;
        --azul-claro: #4495FF;
        --laranja-principal: #f97316;
        --laranja-secundario: #fdba74;
        --branco: #ffffff;
        --cinza-claro: #f5f7fb;
        --cinza-escuro: #334155;
        --light-text: #64748b;
        --dark-text: #0f172a;
        --card-shadow: 0 12px 30px rgba(2,48,71,0.08);
        --radius: 14px;
    }

    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    html, body {
        height: 100%;
        font-family: 'Inter', sans-serif;
        background: linear-gradient(135deg, #f6fbff 0%, #ffffff 100%);
        color: var(--dark-text);
        -webkit-font-smoothing: antialiased;
        -moz-osx-font-smoothing: grayscale;
        line-height: 1.6;
    }

    /* Header */
    .navbar21 {
        background: linear-gradient(135deg, var(--azul-principal) 0%, var(--azul-medio) 100%);
        padding: 1.2rem 2rem;
        display: flex;
        justify-content: space-between;
        align-items: center;
        box-shadow: 0 8px 32px rgba(2,48,71,0.15);
        position: sticky;
        top: 0;
        z-index: 100;
        border-radius: 0 0 20px 20px;
    }

    .logo-area21 {
        display: flex;
        align-items: center;
        gap: 0.8rem;
        color: var(--branco);
        font-size: 1.5rem;
        font-weight: 800;
        letter-spacing: -0.5px;
    }

    .logo-area21 .material-icons {
        font-size: 2rem;
    }

    .menu24 {
        display: flex;
        gap: 1rem;
        align-items: center;
    }

    .bntmenu21, .bntmenu22 {
        padding: 0.7rem 1.5rem;
        border-radius: 12px;
        font-weight: 600;
        font-family: inherit;
        cursor: pointer;
        transition: all 0.3s cubic-bezier(0.4,0,0.2,1);
        border: none;
        font-size: 0.95rem;
    }

    .bntmenu21 {
        background: rgba(255,255,255,0.15);
        color: var(--branco);
        border: 1px solid rgba(255,255,255,0.2);
        backdrop-filter: blur(8px);
    }

    .bntmenu21:hover {
        background: rgba(255,255,255,0.25);
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(255,255,255,0.1);
    }

    .bntmenu22 {
        background: var(--laranja-principal);
        color: var(--branco);
    }

    .bntmenu22:hover {
        background: var(--laranja-secundario);
        transform: translateY(-2px);
        box-shadow: 0 8px 25px rgba(249,115,22,0.3);
    }

    .bntmenu22 a {
        color: inherit;
        text-decoration: none;
    }

    /* Main Content */
    .main22 {
        max-width: 500px;
        margin: 3rem auto;
        padding: 0 2rem;
        animation: fadeIn 0.8s ease-out;
    }

    .main22 h2 {
        text-align: center;
        color: var(--azul-principal);
        font-size: 2.2rem;
        font-weight: 800;
        margin-bottom: 1rem;
        line-height: 1.2;
    }

    .highlight22 {
        background: linear-gradient(135deg, var(--laranja-principal), var(--laranja-secundario));
        -webkit-background-clip: text;
        -webkit-text-fill-color: transparent;
        background-clip: text;
    }

    .main22 > p {
        text-align: center;
        color: var(--light-text);
        font-size: 1.1rem;
        margin-bottom: 2.5rem;
    }

    .main22 a {
        color: var(--azul-medio);
        font-weight: 600;
        text-decoration: none;
        transition: color 0.3s ease;
    }

    .main22 a:hover {
        color: var(--laranja-principal);
    }

    /* Form Wrapper */
    .form-wrapper21 {
        background: linear-gradient(135deg, var(--branco), rgba(255,255,255,0.95));
        border-radius: 20px;
        padding: 2.5rem;
        box-shadow: var(--card-shadow);
        border: 1px solid rgba(2,48,71,0.08);
        backdrop-filter: blur(10px);
    }

    /* Messages */
    .form-messages {
        margin-bottom: 1.5rem;
    }

    .success-message {
        background: linear-gradient(135deg, #d1fae5, #ecfdf5);
        color: #065f46;
        padding: 1rem 1.5rem;
        border-radius: 12px;
        border: 1px solid #a7f3d0;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .success-message::before {
        content: "check_circle";
        font-family: 'Material Icons';
        color: #10b981;
    }

    .error-message {
        background: linear-gradient(135deg, #fee2e2, #fef2f2);
        color: #dc2626;
        padding: 1rem 1.5rem;
        border-radius: 12px;
        border: 1px solid #fecaca;
        font-weight: 500;
        display: flex;
        align-items: center;
        gap: 0.5rem;
    }

    .error-message::before {
        content: "error";
        font-family: 'Material Icons';
        color: #dc2626;
    }

    /* Form */
    .form21 {
        display: flex;
        flex-direction: column;
        gap: 1.5rem;
    }

    .form21 label {
        font-weight: 600;
        color: var(--azul-medio);
        font-size: 0.95rem;
        display: flex;
        justify-content: between;
        align-items: center;
    }

    .forgot21 {
        margin-left: auto;
        font-size: 0.85rem;
        font-weight: 500;
    }

    .form21 input {
        padding: 1rem 1.2rem;
        border: 1px solid rgba(2,48,71,0.1);
        border-radius: 12px;
        font-family: inherit;
        font-size: 1rem;
        background: var(--branco);
        transition: all 0.3s ease;
        margin-top: 0.5rem;
    }

    .form21 input:focus {
        outline: none;
        border-color: var(--laranja-principal);
        box-shadow: 0 0 0 3px rgba(249,115,22,0.1);
        transform: translateY(-1px);
    }

    .form21 input::placeholder {
        color: var(--light-text);
        opacity: 0.7;
    }

    /* Button */
    .btn-primary21 {
        background: linear-gradient(135deg, var(--laranja-principal), var(--laranja-secundario));
        color: var(--branco);
        border: none;
        padding: 1.2rem 2rem;
        border-radius: 12px;
        font-size: 1.1rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.3s cubic-bezier(0.4,0,0.2,1);
        font-family: inherit;
        margin-top: 0.5rem;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
    }

    .btn-primary21:hover {
        transform: translateY(-3px);
        box-shadow: 0 12px 30px rgba(249,115,22,0.3);
    }

    .btn-primary21:active {
        transform: translateY(-1px);
    }

    .btn-primary21::after {
        content: "arrow_forward";
        font-family: 'Material Icons';
        font-size: 1.2rem;
    }

    /* Alternative Login Options */
    .divider {
        display: flex;
        align-items: center;
        margin: 2rem 0;
        color: var(--light-text);
        font-size: 0.9rem;
    }

    .divider::before,
    .divider::after {
        content: "";
        flex: 1;
        height: 1px;
        background: linear-gradient(90deg, transparent, rgba(2,48,71,0.1), transparent);
    }

    .divider span {
        padding: 0 1rem;
    }

    .social-login {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 1rem;
        margin-bottom: 1.5rem;
    }

    .social-btn {
        padding: 0.8rem 1rem;
        border: 1px solid rgba(2,48,71,0.1);
        border-radius: 10px;
        background: var(--branco);
        color: var(--dark-text);
        font-family: inherit;
        font-weight: 500;
        cursor: pointer;
        transition: all 0.3s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
    }

    .social-btn:hover {
        transform: translateY(-2px);
        box-shadow: 0 6px 20px rgba(2,48,71,0.1);
        border-color: var(--azul-medio);
    }

    .social-btn.google::before {
        content: "🔍";
        font-size: 1.1rem;
    }

    .social-btn.facebook::before {
        content: "👤";
        font-size: 1.1rem;
    }

    /* Footer Links */
    .footer-links {
        text-align: center;
        margin-top: 2rem;
        padding-top: 2rem;
        border-top: 1px solid rgba(2,48,71,0.06);
    }

    .footer-links a {
        color: var(--light-text);
        text-decoration: none;
        font-size: 0.9rem;
        transition: color 0.3s ease;
    }

    .footer-links a:hover {
        color: var(--azul-medio);
    }

    /* Animations */
    @keyframes fadeIn {
        from {
            opacity: 0;
            transform: translateY(30px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Loading State */
    .loading {
        opacity: 0.7;
        pointer-events: none;
    }

    .loading::after {
        content: "";
        width: 20px;
        height: 20px;
        border: 2px solid transparent;
        border-top: 2px solid currentColor;
        border-radius: 50%;
        animation: spin 1s linear infinite;
        display: inline-block;
    }

    @keyframes spin {
        to { transform: rotate(360deg); }
    }

    /* Responsive Design */
    @media (max-width: 768px) {
        .navbar21 {
            padding: 1rem 1.5rem;
            flex-direction: column;
            gap: 1rem;
        }

        .main22 {
            margin: 2rem auto;
            padding: 0 1rem;
        }

        .main22 h2 {
            font-size: 1.8rem;
        }

        .form-wrapper21 {
            padding: 2rem;
        }

        .social-login {
            grid-template-columns: 1fr;
        }
    }

    @media (max-width: 480px) {
        .navbar21 {
            border-radius: 0 0 16px 16px;
        }

        .logo-area21 {
            font-size: 1.3rem;
        }

        .menu24 {
            width: 100%;
            justify-content: center;
        }

        .main22 h2 {
            font-size: 1.6rem;
        }

        .form-wrapper21 {
            padding: 1.5rem;
        }

        .btn-primary21 {
            padding: 1rem 1.5rem;
            font-size: 1rem;
        }
    }

    
    .input-group {
        position: relative;
    }

    .input-icon {
        position: absolute;
        left: 1rem;
        top: 50%;
        transform: translateY(-50%);
        color: var(--light-text);
        pointer-events: none;
    }

    .form21 input {
        padding-left: 3rem;
    }

</style>
<body>
  <header class="navbar21">
    <div class="logo-area21">
      <span class="material-symbols-outlined">home</span>
      <span class="logo21">NaHoraDoCheckIn</span>
    </div>
    <div class="menu24">
      <button class="bntmenu21">Entrar</button>
      <button class="bntmenu22"><a href="index.php">Voltar</a></button>
    </div>
  </header>

  <main class="main22">
    <h2>Bem-vindo ao <span class="highlight22">NaHoraDoCheckIn</span></h2>
    <p>Entre ou <a href="cadastro.php">cadastre-se</a> para encontrar os melhores hotéis</p>

    <div class="form-wrapper21">
      <div class="form-messages">
        <?php if (!empty($sucesso)): ?>
            <div class="success-message"><?= htmlspecialchars($sucesso) ?></div>
        <?php endif; ?>
        <?php if (!empty($erro)): ?>
            <div class="error-message"><?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>
      </div>

      <form id="loginForm" class="form21" method="POST" action="login.php">
          <input type="hidden" name="login" value="1">
          <label>Email</label>
          <input type="email" name="email" placeholder="seu@email.com" required />
      
          <label>Senha <a href="#" class="forgot21">Esqueceu a senha?</a></label>
          <input type="password" name="senha" placeholder="********" required />
      
          <button class="btn-primary21" type="submit">Entrar</button>
      </form>
    </div>
  </main>

 <?php include 'banco/footer.php'; ?>

  <script src="assets/js/login.js"></script>
</body>
</html>