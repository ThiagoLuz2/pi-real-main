<?php
session_start();
require '../banco/config.php';

// Verificar se é admin autenticado
if (!isset($_SESSION['admin_id'])) {
    header('Location: ../admin_login.php');
    exit;
}

$admin_email = $_SESSION['admin_email'];
$admin_id = $_SESSION['admin_id'];

// Deletar comentário
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_comment'])) {
    $comment_id = (int) $_POST['comment_id'];
    
    try {
        $stmt = $pdo->prepare("DELETE FROM feedback WHERE id_feedback = ?");
        $stmt->execute([$comment_id]);
        $mensagem_sucesso = "Comentário deletado com sucesso!";
    } catch (Exception $e) {
        $mensagem_erro = "Erro ao deletar comentário.";
    }
}

// Buscar todos os comentários/feedbacks
$comentarios = [];
try {
    $stmt = $pdo->prepare("
        SELECT 
            f.id_feedback,
            f.nome_hotel,
            f.autor,
            f.nota,
            f.comentario,
            f.data_do_comentario,
            u.nome_usuario,
            u.email
        FROM feedback f
        LEFT JOIN usuario u ON f.autor = u.id_usario
        ORDER BY f.data_do_comentario DESC
        LIMIT 100
    ");
    $stmt->execute();
    $comentarios = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $mensagem_erro = "Erro ao carregar comentários.";
}

// Atualizar último acesso
$stmt = $pdo->prepare("UPDATE admin SET ultimo_acesso = NOW() WHERE id_admin = ?");
$stmt->execute([$admin_id]);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
<meta charset="UTF-8" />
<meta name="viewport" content="width=device-width, initial-scale=1.0"/>
<title>Dashboard Admin - NaHoraDoCheckIn</title>
<link rel="stylesheet" href="../assets/css/styles.css" />
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
<style>
  * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
  }

  body {
    background: linear-gradient(135deg, #f5f7fa 0%, #e9ecef 100%);
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    min-height: 100vh;
  }

  header {
    background: linear-gradient(135deg, #023047 0%, #126782 100%);
    color: white;
    padding: 2rem;
    box-shadow: 0 8px 24px rgba(0,0,0,0.15);
    display: flex;
    justify-content: space-between;
    align-items: center;
  }

  header h1 {
    font-size: 2rem;
    font-weight: 700;
  }

  .logout-btn {
    background: #dc2626;
    color: white;
    padding: 10px 20px;
    border: none;
    border-radius: 8px;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s;
  }

  .logout-btn:hover {
    background: #b91c1c;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(220, 38, 38, 0.3);
  }

  .dashboard {
    max-width: 1400px;
    margin: 30px auto;
    padding: 0 1rem;
  }

  /* Abas */
  .tabs-container {
    display: flex;
    gap: 0.5rem;
    margin-bottom: 2rem;
    border-bottom: 2px solid rgba(0,0,0,0.1);
    background: white;
    padding: 1rem;
    border-radius: 8px 8px 0 0;
  }

  .tab-button {
    padding: 12px 24px;
    background: transparent;
    border: none;
    color: #666;
    cursor: pointer;
    font-weight: 600;
    font-size: 1rem;
    border-bottom: 3px solid transparent;
    transition: all 0.3s;
  }

  .tab-button.active {
    color: #f97316;
    border-bottom-color: #f97316;
  }

  .tab-button:hover {
    color: #023047;
  }

  .tab-content {
    display: none;
  }

  .tab-content.active {
    display: block;
  }

  /* Welcome Box */
  .welcome-box {
    background: linear-gradient(135deg, #fff8f0 0%, #fff1e6 100%);
    padding: 2rem;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    margin-bottom: 30px;
    border-left: 5px solid #f97316;
  }

  .welcome-box h2 {
    color: #023047;
    margin-bottom: 1rem;
    font-size: 1.5rem;
  }

  .welcome-box p {
    color: #555;
    margin: 0.5rem 0;
  }

  /* Stats Grid */
  .stats-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
    gap: 1.5rem;
    margin-bottom: 30px;
  }

  .stat-card {
    background: white;
    padding: 2rem;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    text-align: center;
    transition: all 0.3s;
    border-top: 4px solid #f97316;
  }

  .stat-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 8px 24px rgba(0,0,0,0.12);
  }

  .stat-card i {
    font-size: 3rem;
    color: #f97316;
    margin-bottom: 1rem;
  }

  .stat-card h3 {
    color: #023047;
    font-size: 2.2rem;
    margin: 0.5rem 0;
  }

  .stat-card p {
    color: #999;
    font-size: 0.95rem;
  }

  /* Cards de Comentários */
  .cards-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
    gap: 1.5rem;
  }

  .card-feedback {
    background: white;
    padding: 1.5rem;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    transition: all 0.3s;
    border-left: 4px solid #f97316;
  }

  .card-feedback:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 24px rgba(0,0,0,0.12);
  }

  .card-header {
    display: flex;
    justify-content: space-between;
    align-items: start;
    margin-bottom: 1rem;
  }

  .hotel-badge {
    background: #f97316;
    color: white;
    padding: 0.4rem 0.8rem;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
    max-width: 200px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
  }

  .rating-stars {
    color: #f97316;
    font-size: 1rem;
  }

  .user-info {
    background: #f5f7fa;
    padding: 1rem;
    border-radius: 8px;
    margin-bottom: 1rem;
    font-size: 0.9rem;
  }

  .user-info strong {
    color: #023047;
  }

  .user-info small {
    color: #999;
  }

  .feedback-text {
    color: #333;
    line-height: 1.6;
    margin-bottom: 1rem;
    background: #f9fafb;
    padding: 1rem;
    border-radius: 8px;
    border-left: 3px solid #e5e7eb;
  }

  .card-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-top: 1px solid #e5e7eb;
    padding-top: 1rem;
  }

  .comment-date {
    color: #999;
    font-size: 0.85rem;
  }

  .btn-delete {
    background: #dc2626;
    color: white;
    border: none;
    padding: 0.6rem 1rem;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.3s;
    display: flex;
    align-items: center;
    gap: 0.5rem;
  }

  .btn-delete:hover {
    background: #b91c1c;
    transform: scale(1.05);
  }

  /* Filtro */
  .filter-bar {
    display: flex;
    gap: 1rem;
    margin-bottom: 2rem;
  }

  .filter-bar input {
    padding: 0.8rem 1rem;
    border: 1px solid #ddd;
    border-radius: 8px;
    font-size: 1rem;
    flex: 1;
    min-width: 250px;
  }

  .filter-bar input:focus {
    outline: none;
    border-color: #f97316;
    box-shadow: 0 0 0 3px rgba(249, 115, 22, 0.1);
  }

  /* Empty State */
  .empty-state {
    text-align: center;
    padding: 4rem 2rem;
    background: white;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
  }

  .empty-state i {
    font-size: 4rem;
    color: #ddd;
    margin-bottom: 1.5rem;
  }

  .empty-state p {
    font-size: 1.2rem;
    color: #999;
  }

  /* Mensagens */
  .mensagem {
    padding: 1.2rem;
    border-radius: 8px;
    margin-bottom: 2rem;
    display: flex;
    align-items: center;
    gap: 1rem;
  }

  .mensagem-sucesso {
    background: #dcfce7;
    color: #166534;
    border-left: 4px solid #16a34a;
  }

  .mensagem-erro {
    background: #fee2e2;
    color: #991b1b;
    border-left: 4px solid #dc2626;
  }

  /* Comments Section */
  .comments-section {
    background: white;
    padding: 2rem;
    border-radius: 12px;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    margin-bottom: 2rem;
  }

  .comments-section h3 {
    color: #023047;
    margin-bottom: 1.5rem;
    font-size: 1.3rem;
  }

  .comment-item {
    background: #f9fafb;
    padding: 1.5rem;
    border-radius: 8px;
    margin-bottom: 1rem;
    border-left: 4px solid #f97316;
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    gap: 1rem;
  }

  .comment-content {
    flex: 1;
  }

  .comment-header {
    margin-bottom: 0.5rem;
  }

  .comment-hotel {
    background: #f97316;
    color: white;
    padding: 0.4rem 0.8rem;
    border-radius: 20px;
    font-size: 0.85rem;
    font-weight: 600;
    display: inline-block;
  }

  .comment-user {
    color: #666;
    font-size: 0.9rem;
    margin: 0.5rem 0;
  }

  .comment-rating {
    color: #f97316;
    font-size: 0.9rem;
    margin: 0.5rem 0;
  }

  .comment-rating i {
    margin-right: 0.2rem;
  }

  .comment-text {
    color: #333;
    line-height: 1.6;
    margin: 1rem 0;
    padding: 1rem;
    background: white;
    border-radius: 6px;
  }

  .comment-date {
    color: #999;
    font-size: 0.85rem;
  }

  .comment-actions {
    flex-shrink: 0;
  }

  footer {
    background: #023047;
    color: white;
    text-align: center;
    padding: 2rem;
    margin-top: 4rem;
  }

  @media (max-width: 768px) {
    header {
      flex-direction: column;
      gap: 1rem;
      text-align: center;
    }

    .tabs-container {
      overflow-x: auto;
    }

    .comment-item {
      flex-direction: column;
    }
  }
</style>
</head>
<body>
  <header>
    <h1>🎛️ Dashboard Admin</h1>
    <form method="POST" action="../logout.php" style="display: inline;">
      <button class="logout-btn" type="submit">🚪 Sair</button>
    </form>
  </header>

  <main class="dashboard">
    <!-- Mensagens -->
    <?php if (!empty($mensagem_sucesso)): ?>
      <div class="mensagem mensagem-sucesso">
        ✅ <?= htmlspecialchars($mensagem_sucesso) ?>
      </div>
    <?php endif; ?>
    <?php if (!empty($mensagem_erro)): ?>
      <div class="mensagem mensagem-erro">
        ❌ <?= htmlspecialchars($mensagem_erro) ?>
      </div>
    <?php endif; ?>

    <!-- Welcome Box -->
    <div class="welcome-box">
      <h2>Bem-vindo, Admin! 👋</h2>
      <p><strong>Email:</strong> <?= htmlspecialchars($admin_email) ?></p>
      <p><strong>Última atualização:</strong> Agora</p>
    </div>

    <!-- Stats -->
    <div class="stats-grid">
      <div class="stat-card">
        <i class="fas fa-comments"></i>
        <h3><?= count($comentarios) ?></h3>
        <p>Comentários Totais</p>
      </div>
      <div class="stat-card">
        <i class="fas fa-star"></i>
        <h3><?php 
          $media = 0;
          if (count($comentarios) > 0) {
            $soma = 0;
            foreach ($comentarios as $c) {
              $soma += (int)($c['nota'] ?? 0);
            }
            $media = round($soma / count($comentarios), 1);
          }
          echo $media;
        ?></h3>
        <p>Nota Média dos Hotéis</p>
      </div>
      <div class="stat-card">
        <i class="fas fa-hotel"></i>
        <h3><?php 
          $hoteis_unicos = count(array_unique(array_filter(array_column($comentarios, 'nome_hotel'))));
          echo $hoteis_unicos;
        ?></h3>
        <p>Hotéis com Avaliações</p>
      </div>
    </div>

    <!-- Comments Section -->
    <div class="comments-section">
      <h3>📋 Gerenciar Comentários</h3>

      <?php if (empty($comentarios)): ?>
        <div class="empty-state">
          <i class="fas fa-inbox"></i>
          <p>Nenhum comentário encontrado.</p>
        </div>
      <?php else: ?>
        <div class="filter-bar">
          <input type="text" id="searchInput" placeholder="🔍 Buscar por hotel ou usuário...">
        </div>

        <div id="commentsContainer">
          <?php foreach ($comentarios as $comment): ?>
            <div class="comment-item" data-hotel="<?= strtolower($comment['nome_hotel'] ?? '') ?>" data-user="<?= strtolower($comment['nome_usuario'] ?? '') ?>">
              <div class="comment-content">
                <div class="comment-header">
                  <span class="comment-hotel"><?= htmlspecialchars($comment['nome_hotel'] ?? 'Hotel desconhecido') ?></span>
                </div>
                
                <div class="comment-user">
                  👤 <strong><?= htmlspecialchars($comment['nome_usuario'] ?? 'Usuário Anônimo') ?></strong>
                  (<?= htmlspecialchars($comment['email'] ?? 'sem email') ?>)
                </div>

                <div class="comment-rating">
                  <?php 
                    $nota = (int)($comment['nota'] ?? 0);
                    for ($i = 0; $i < $nota; $i++) {
                      echo '<i class="fas fa-star"></i>';
                    }
                    for ($i = $nota; $i < 5; $i++) {
                      echo '<i class="far fa-star"></i>';
                    }
                  ?>
                  <span> (<?= $nota ?>/5)</span>
                </div>

                <div class="comment-text">
                  <?= htmlspecialchars($comment['comentario'] ?? '') ?>
                </div>

                <div class="comment-date">
                  📅 <?= date('d/m/Y H:i', strtotime($comment['data_do_comentario'])) ?>
                </div>
              </div>

              <div class="comment-actions">
                <form method="POST" action="" onsubmit="return confirm('Tem certeza que deseja deletar este comentário?');">
                  <input type="hidden" name="comment_id" value="<?= $comment['id_feedback'] ?>">
                  <button type="submit" name="delete_comment" class="btn-delete">
                    <i class="fas fa-trash"></i> Deletar
                  </button>
                </form>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <footer>
    <p>&copy; 2025 NaHoraDoCheckIn - Todos os direitos reservados.</p>
  </footer>

  <script>
    // Filtro de busca em tempo real
    const searchInput = document.getElementById('searchInput');
    const commentsContainer = document.getElementById('commentsContainer');
    
    if (searchInput && commentsContainer) {
      searchInput.addEventListener('keyup', function() {
        const search = this.value.toLowerCase();
        const comments = commentsContainer.querySelectorAll('.comment-item');
        
        comments.forEach(comment => {
          const hotel = comment.dataset.hotel;
          const user = comment.dataset.user;
          
          if (hotel.includes(search) || user.includes(search)) {
            comment.style.display = '';
          } else {
            comment.style.display = 'none';
          }
        });
      });
    }
  </script>
</body>
</html>
