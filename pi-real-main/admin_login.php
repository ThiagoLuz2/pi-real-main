<?php
session_start();
require 'Banco/config.php'; // ajuste se for 'banco/config.php' no seu projeto

$erro = '';
$sucesso = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['admin_login'])) {
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);
    $senha = $_POST['senha'] ?? '';

    $stmt = $pdo->prepare("SELECT id_admin, nome_admin, senha FROM admin WHERE email = ?");
    $stmt->execute([$email]);

    if ($stmt->rowCount() === 1) {
        $admin = $stmt->fetch(PDO::FETCH_ASSOC);
        if (password_verify($senha, $admin['senha'])) {
            $_SESSION['admin_id'] = $admin['id_admin'];
            $_SESSION['admin_email'] = $email;
            $_SESSION['admin_nome'] = $admin['nome_admin'] ?? 'Admin';
            $sucesso = "Login de admin realizado com sucesso!";
            header('Location: admin/dashboard.php');
            exit;
        } else {
            $erro = "Senha incorreta!";
        }
    } else {
        $erro = "Email de admin não cadastrado!";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Admin - Entrar</title>
<link rel="stylesheet" href="assets/css/styles.css" />
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@24,400,0,0&icon_names=home" />
</head>
<body>
  <header class="navbar21">
    <div class="logo-area21">
      <span class="material-symbols-outlined">home</span>
      <span class="logo21">NaHoraDoCheckIn - Admin</span>
    </div>
    <div class="menu24">
      <button class="bntmenu21">Admin</button>
      <button class="bntmenu22"><a href="index.php">Voltar</a></button>
    </div>
  </header>

  <main class="main22">
    <h2>Área do <span class="highlight22">Admin</span></h2>
    <p>Entre com suas credenciais de administrador</p>

    <div class="form-wrapper21">
      <div class="form-messages">
        <?php if (!empty($sucesso)): ?>
            <div class="success-message"><?= htmlspecialchars($sucesso) ?></div>
        <?php endif; ?>
        <?php if (!empty($erro)): ?>
            <div class="error-message"><?= htmlspecialchars($erro) ?></div>
        <?php endif; ?>
      </div>

      <form id="adminLoginForm" class="form21" method="POST" action="admin_login.php">
          <input type="hidden" name="admin_login" value="1">
          <label>Email</label>
          <input type="email" name="email" placeholder="admin@email.com" required />
      
          <label>Senha</label>
          <input type="password" name="senha" placeholder="********" required />
      
          <button class="btn-primary21" type="submit">Entrar como Admin</button>
      </form>
    </div>
  </main>

 <?php include 'banco/footer.php'; ?>

</body>
</html>