<?php

session_start();
require 'banco/config.php';

if (!isset($_SESSION['usuario_id'])) {
    header('Location: login.php');
    exit;
}

$usuario_id = $_SESSION['usuario_id'];


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['remove_id'])) {
    $id = (int)$_POST['remove_id'];
    $stmt = $pdo->prepare("DELETE FROM favorito WHERE id_favorito = ? AND usuario_id = ?");
    $stmt->execute([$id, $usuario_id]);
    header('Location: favorito.php');
    exit;
}

$stmt = $pdo->prepare("SELECT id_favorito, nome_hotel, foto, criado_at FROM favorito WHERE usuario_id = ? ORDER BY criado_at DESC");
$stmt->execute([$usuario_id]);
$favoritos = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>Meus Favoritos</title>
<link rel="stylesheet" href="assets/css/styles.css" />
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
<style>

:root {
  --azul-escuro: #023047;
  --azul-medio: #126782;
  --azul-claro: #0084ffff;
  --laranja: #f97316;
  --laranja-claro: #ff8a65;
  --cinza-claro: #f5f5f5;
  --cinza-medio: #e0e0e0;
  --branco: #ffffff;
  --texto-escuro: #333333;
}

* {
  margin: 0;
  padding: 0;
  box-sizing: border-box;
}

body {
  font-family: 'Poppins', sans-serif;
  background-color: var(--cinza-claro);
  color: var(--texto-escuro);
  line-height: 1.6;
}


.navbar21 {
  background: linear-gradient(135deg, var(--azul-escuro) 0%, var(--azul-medio) 100%);
  padding: 1rem 2rem;
  display: flex;
  justify-content: space-between;
  align-items: center;
  box-shadow: 0 4px 12px rgba(0, 0, 0, 0.1);
  position: sticky;
  top: 0;
  z-index: 100;
}

.logo-area21 {
  font-size: 1.8rem;
  font-weight: 700;
  color: var(--branco);
  display: flex;
  align-items: center;
}

.logo-area21::before {
  content: "🏨";
  margin-right: 10px;
  font-size: 1.5rem;
}

.menu24 a {
  color: var(--branco);
  text-decoration: none;
  font-weight: 500;
  padding: 0.5rem 1rem;
  border-radius: 4px;
  transition: all 0.3s ease;
  display: flex;
  align-items: center;
}

.menu24 a:hover {
  background-color: rgba(255, 255, 255, 0.1);
  transform: translateY(-2px);
}

.menu24 a::before {
  content: "arrow_back";
  font-family: 'Material Icons';
  margin-right: 8px;
  font-size: 1.2rem;
}


.main22 {
  max-width: 1200px;
  margin: 2rem auto;
  padding: 0 1.5rem;
}

.main22 h2 {
  color: var(--azul-escuro);
  margin-bottom: 2rem;
  font-weight: 600;
  font-size: 2rem;
  text-align: center;
  position: relative;
  padding-bottom: 10px;
}

.main22 h2::after {
  content: "";
  position: absolute;
  bottom: 0;
  left: 50%;
  transform: translateX(-50%);
  width: 80px;
  height: 4px;
  background-color: var(--laranja);
  border-radius: 2px;
}

.main22 > p {
  text-align: center;
  color: #666;
  font-size: 1.1rem;
  margin-top: 2rem;
}


.favoritos-list {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
  gap: 1.5rem;
  margin-top: 1.5rem;
}

.favorito-item {
  background-color: var(--branco);
  border-radius: 12px;
  overflow: hidden;
  box-shadow: 0 5px 15px rgba(0, 0, 0, 0.08);
  transition: all 0.3s ease;
  display: flex;
  flex-direction: column;
  height: 100%;
}

.favorito-item:hover {
  transform: translateY(-5px);
  box-shadow: 0 8px 25px rgba(0, 0, 0, 0.15);
}

.favorito-item img {
  width: 100%;
  height: 200px;
  object-fit: cover;
  transition: transform 0.5s ease;
}

.favorito-item:hover img {
  transform: scale(1.05);
}

.fav-info {
  padding: 1.5rem;
  flex-grow: 1;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}

.fav-info strong {
  font-size: 1.2rem;
  color: var(--azul-escuro);
  margin-bottom: 0.5rem;
  display: block;
}

.fav-info small {
  color: #777;
  font-size: 0.9rem;
  display: flex;
  align-items: center;
}

.fav-info small::before {
  content: "schedule";
  font-family: 'Material Icons';
  margin-right: 5px;
  font-size: 1rem;
}

.favorito-item form {
  padding: 0 1.5rem 1.5rem;
}

.favorito-item button {
  background-color: var(--laranja);
  color: white;
  border: none;
  padding: 0.7rem 1.2rem;
  border-radius: 6px;
  cursor: pointer;
  font-weight: 500;
  transition: all 0.3s ease;
  width: 100%;
  display: flex;
  align-items: center;
  justify-content: center;
}

.favorito-item button:hover {
  background-color: var(--laranja-claro);
  transform: translateY(-2px);
  box-shadow: 0 4px 8px rgba(255, 87, 34, 0.3);
}

.favorito-item button::before {
  content: "delete";
  font-family: 'Material Icons';
  margin-right: 8px;
  font-size: 1.1rem;
}


.empty-state {
  text-align: center;
  padding: 3rem 1rem;
  color: #666;
}

.empty-state .material-icons {
  font-size: 4rem;
  color: var(--cinza-medio);
  margin-bottom: 1rem;
}

.empty-state h3 {
  font-size: 1.5rem;
  margin-bottom: 0.5rem;
  color: var(--azul-escuro);
}

.empty-state p {
  margin-bottom: 1.5rem;
}

.empty-state a {
  display: inline-block;
  background-color: var(--azul-escuro);
  color: white;
  padding: 0.8rem 1.5rem;
  border-radius: 6px;
  text-decoration: none;
  font-weight: 500;
  transition: all 0.3s ease;
}

.empty-state a:hover {
  background-color: var(--azul-medio);
  transform: translateY(-2px);
  box-shadow: 0 4px 8px rgba(26, 35, 126, 0.3);
}


@media (max-width: 768px) {
  .navbar21 {
    padding: 1rem;
    flex-direction: column;
    gap: 1rem;
  }
  
  .favoritos-list {
    grid-template-columns: 1fr;
  }
  
  .main22 {
    padding: 0 1rem;
  }
}


@keyframes fadeIn {
  from { opacity: 0; transform: translateY(20px); }
  to { opacity: 1; transform: translateY(0); }
}

.favorito-item {
  animation: fadeIn 0.5s ease forwards;
}


.loading {
  display: flex;
  justify-content: center;
  align-items: center;
  padding: 2rem;
}

.spinner {
  width: 40px;
  height: 40px;
  border: 4px solid rgba(26, 35, 126, 0.1);
  border-left-color: var(--azul-escuro);
  border-radius: 50%;
  animation: spin 1s linear infinite;
}

@keyframes spin {
  to { transform: rotate(360deg); }
}
</style>
</head>
<body>
  <header class="navbar21">
    <div class="logo-area21">NaHoraDoCheckIn</div>
    <div class="menu24"><a href="index.php">Voltar</a></div>
  </header>

  <main class="main22">
    <h2>Meus Favoritos</h2>

    <?php if (empty($favoritos)): ?>
      <div class="empty-state">
        <span class="material-icons">favorite_border</span>
        <h3>Nenhum favorito ainda</h3>
        <p>Você ainda não favoritou nenhum hotel. Explore nossos hotéis e adicione seus favoritos!</p>
        <a href="index.php">Explorar Hotéis</a>
      </div>
    <?php else: ?>
      <ul class="favoritos-list">
        <?php foreach ($favoritos as $f): ?>
          <li class="favorito-item">
            <?php if (!empty($f['foto'])): ?>
              <img src="<?= htmlspecialchars($f['foto']) ?>" alt="<?= htmlspecialchars($f['nome_hotel']) ?>" />
            <?php else: ?>
              <img src="https://via.placeholder.com/350x200/3949ab/ffffff?text=Sem+Imagem" alt="Sem imagem" />
            <?php endif; ?>
            <div class="fav-info">
              <strong><?= htmlspecialchars($f['nome_hotel']) ?></strong>
              <small>Criado: <?= htmlspecialchars($f['criado_at']) ?></small>
            </div>
            <form method="POST" onsubmit="return confirmRemoval(this)">
              <input type="hidden" name="remove_id" value="<?= $f['id_favorito'] ?>" />
              <button type="submit">Remover</button>
            </form>
          </li>
        <?php endforeach; ?>
      </ul>
    <?php endif; ?>
  </main>

  <?php include 'banco/footer.php'; ?>

  <script>
    
    function confirmRemoval(form) {
      const hotelName = form.closest('.favorito-item').querySelector('strong').textContent;
      return confirm(`Tem certeza que deseja remover "${hotelName}" dos seus favoritos?`);
    }

    
    document.addEventListener('DOMContentLoaded', function() {
      const forms = document.querySelectorAll('form');
      
      forms.forEach(form => {
        form.addEventListener('submit', function(e) {
          const button = this.querySelector('button');
          const originalText = button.innerHTML;
          
          button.innerHTML = '<span class="spinner" style="width: 16px; height: 16px; border-width: 2px;"></span> Removendo...';
          button.disabled = true;
        });
      });
    });

    
    document.addEventListener('DOMContentLoaded', function() {
      const items = document.querySelectorAll('.favorito-item');
      
      items.forEach((item, index) => {
        item.style.animationDelay = `${index * 0.1}s`;
      });
    });
  </script>
</body>
</html>