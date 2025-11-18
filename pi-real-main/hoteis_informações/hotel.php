<?php
session_start();
$name = isset($_GET['name']) ? htmlspecialchars(urldecode($_GET['name'])) : 'Nome não informado';
$price = isset($_GET['price']) ? htmlspecialchars(urldecode($_GET['price'])) : '---';
$image = isset($_GET['image']) ? htmlspecialchars(urldecode($_GET['image'])) : '';
$stars = isset($_GET['stars']) ? htmlspecialchars(urldecode($_GET['stars'])) : '';
$location = isset($_GET['location']) ? htmlspecialchars(urldecode($_GET['location'])) : '';


include_once __DIR__ . '/../banco/config.php';


function isAdmin(): bool {
    if (session_status() !== PHP_SESSION_ACTIVE) {
        @session_start();
    }
    return !empty($_SESSION['admin_id']);
}

$feedbacks = [];
$feedback_error = '';


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_feedback'])) {
    if (empty($_SESSION['usuario_id'])) {
        $feedback_error = 'Você precisa estar logado para enviar uma avaliação.';
    } else {
        $usuario_id = (int) $_SESSION['usuario_id'];
        $nota = isset($_POST['nota']) ? (int) $_POST['nota'] : 0;
        $comentario = trim($_POST['comentario'] ?? '');

        if ($nota < 1 || $nota > 5) {
            $feedback_error = 'Nota inválida.';
        } elseif (mb_strlen($comentario) > 2000) {
            $feedback_error = 'Comentário muito longo.';
        } else {
            try {
                $stmtIns = $pdo->prepare("INSERT INTO feedback (nome_hotel, nota, autor, data_do_comentario, comentario) VALUES (:hotel, :nota, :autor, NOW(), :comentario)");
                $stmtIns->execute([
                    ':hotel' => $name,
                    ':nota' => $nota,
                    ':autor' => $usuario_id,
                    ':comentario' => $comentario
                ]);
                
                header('Location: ' . $_SERVER['REQUEST_URI']);
                exit;
            } catch (Exception $e) {
                $feedback_error = 'Erro ao salvar avaliação: ' . $e->getMessage();
            }
        }
    }
}


if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_feedback'])) {
    if (isAdmin()) {
        $fid = (int) ($_POST['feedback_id'] ?? 0);
        if ($fid > 0) {
            try {
                $stmtDel = $pdo->prepare("DELETE FROM feedback WHERE id_feedback = ?");
                $stmtDel->execute([$fid]);
            } catch (Exception $e) {
                error_log('Erro ao deletar feedback: ' . $e->getMessage());
            }
        }
    }
    
    header('Location: ' . $_SERVER['REQUEST_URI']);
    exit;
}

if (!empty($name)) {
    try {
        $sql = "
            SELECT 
                f.id_feedback,
                f.nota AS rating,
                f.autor AS author_id,
                f.data_do_comentario AS data_do_comentario,
                f.comentario AS comment,
                COALESCE(u.nome_usuario, '') AS author_name
            FROM feedback f
            LEFT JOIN usuario u ON f.autor = u.id_usario
            WHERE f.nome_hotel = :hotel
            ORDER BY f.data_do_comentario DESC
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':hotel' => $name]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        if ($rows) {
            foreach ($rows as $r) {
                $date = '';
                if (!empty($r['data_do_comentario'])) {
                    $ts = strtotime($r['data_do_comentario']);
                    $date = ($ts !== false) ? date('d/m/y', $ts) : $r['data_do_comentario'];
                }
                $feedbacks[] = [
                    'id'      => isset($r['id_feedback']) ? (int)$r['id_feedback'] : 0,
                    'rating'  => isset($r['rating']) ? (int)$r['rating'] : 0,
                    'author'  => !empty($r['author_name']) ? $r['author_name'] : 'Anônimo',
                    'date'    => $date,
                    'comment' => $r['comment'] ?? ''
                ];
            }
        }
    } catch (Exception $e) {
        error_log($e->getMessage());
    }
}


if (empty($feedbacks) && isset($_GET['feedback'])) {
    $decoded = json_decode(urldecode($_GET['feedback']), true);
    if (is_array($decoded)) {
        $feedbacks = $decoded;
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0"/>
  <title><?= $name ?> - NaHoraDoCheckIn</title>
  <!-- Google Fonts -->
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet">
  <style>
    :root{
      --azul-principal: #023047;
      --azul-medio: #126782;
      --azul-claro: #4495FF;
      --laranja-principal: #f97316;
      --laranja-secundario: #fdba74;
      --branco: #ffffff;
      --cinza-claro: #f5f7fb;
      --cinza-escuro: #334155;
      --accent-color: var(--laranja-principal);
      --light-text: #64748b;
      --dark-text: #0f172a;
      --card-shadow: 0 12px 30px rgba(2,48,71,0.08);
      --glass: rgba(255,255,255,0.7);
      --radius: 14px;
      --glass-2: rgba(255,255,255,0.85);
    }

    *{box-sizing:border-box;margin:0;padding:0}
    html,body{height:100%}
    body{
      font-family: 'Inter', "Segoe UI", system-ui, -apple-system, "Helvetica Neue", Arial;
      background: linear-gradient(180deg,#f6fbff 0%, #ffffff 60%);
      color:var(--dark-text);
      -webkit-font-smoothing:antialiased;
      -moz-osx-font-smoothing:grayscale;
      line-height:1.6;
    }

    /* Header Modernizado */
    header{
      background: linear-gradient(135deg, var(--azul-principal) 0%, var(--azul-medio) 100%);
      padding:1.2rem 2rem;
      color:var(--branco);
      display:flex;
      align-items:center;
      justify-content:space-between;
      gap:1rem;
      border-radius:0 0 20px 20px;
      box-shadow: 0 8px 32px rgba(2,48,71,0.15);
      position:sticky;
      top:0;
      z-index:40;
      backdrop-filter: blur(10px);
    }
    .logo{
      font-weight:800;
      font-size:1.5rem;
      letter-spacing:-0.5px;
      display:flex;
      align-items:center;
      gap:0.5rem;
    }
    .logo::before {
      content: "🏨";
      font-size:1.3rem;
    }
    .back-button{
      background: rgba(255,255,255,0.12);
      color:var(--branco);
      text-decoration:none;
      padding:0.6rem 1.2rem;
      border-radius:12px;
      border:1px solid rgba(255,255,255,0.15);
      display:inline-flex;
      align-items:center;
      gap:0.5rem;
      font-weight:600;
      transition:all .25s cubic-bezier(0.4,0,0.2,1);
      backdrop-filter: blur(8px);
      font-size:0.95rem;
    }
    .back-button:hover{
      transform:translateX(-4px); 
      box-shadow: 0 12px 30px rgba(2,48,71,0.2);
      background: rgba(255,255,255,0.18);
    }

    /* Layout Principal */
    .hotel-detail{
      max-width:1200px;
      margin:3rem auto;
      padding:0 2rem;
      display:grid;
      grid-template-columns:1fr;
      gap:2rem;
    }

    /* Header do Hotel */
    .hotel-header{
      display:grid;
      grid-template-columns: 1fr 450px;
      gap:2rem;
      align-items:start;
    }

    /* Galeria de Imagens */
    .hotel-image-container{
      border-radius:20px;
      overflow:hidden;
      box-shadow:var(--card-shadow);
      background:linear-gradient(180deg, rgba(4,79,107,0.03), rgba(255,255,255,0.02));
      min-height:400px;
      position:relative;
    }
    .gallery-main{
      width:100%;
      height:480px;
      object-fit:cover;
      display:block;
      transition:transform .6s cubic-bezier(.2,.9,.3,1);
    }
    .hotel-image-container:hover .gallery-main{transform:scale(1.03)}
    .thumbnails{
      display:flex;
      gap:0.8rem;
      padding:1rem;
      background:linear-gradient(180deg, rgba(255,255,255,0.95), rgba(255,255,255,0.98));
      border-top:1px solid rgba(2,48,71,0.06);
    }
    .thumb{
      width:80px;
      height:60px;
      border-radius:10px;
      overflow:hidden;
      cursor:pointer;
      flex:0 0 80px;
      border:2px solid transparent;
      box-shadow:0 6px 20px rgba(2,48,71,0.08);
      transition:all 0.3s ease;
    }
    .thumb img{
      width:100%;
      height:100%;
      object-fit:cover;
      display:block;
      transition:transform 0.3s ease;
    }
    .thumb:hover img{
      transform:scale(1.1);
    }
    .thumb.active{
      border-color:var(--laranja-principal);
      transform:translateY(-4px);
      box-shadow:0 8px 25px rgba(249,115,22,0.2);
    }

    /* Informações do Hotel */
    .hotel-info{
      background: linear-gradient(135deg, var(--glass-2), rgba(255,255,255,0.95));
      border-radius:20px;
      padding:2rem;
      box-shadow:var(--card-shadow);
      display:flex;
      flex-direction:column;
      gap:1.5rem;
      border:1px solid rgba(2,48,71,0.08);
      position:relative;
      backdrop-filter: blur(10px);
    }
    .hotel-name{
      color:var(--azul-principal);
      font-size:2rem;
      font-weight:800;
      margin-bottom:0.5rem;
      line-height:1.2;
      letter-spacing:-0.5px;
    }

    .rating-summary{
      display:flex;
      align-items:center;
      gap:1rem;
      font-weight:700;
      color:var(--azul-medio);
      background:linear-gradient(135deg, rgba(66,153,225,0.08), rgba(255,255,255,0.02));
      padding:1rem;
      border-radius:12px;
    }
    .rating-summary .avg{
      font-size:2rem;
      color:var(--azul-principal);
      background: linear-gradient(135deg, var(--azul-claro), var(--azul-medio));
      -webkit-background-clip: text;
      -webkit-text-fill-color: transparent;
      background-clip: text;
      min-width:60px;
      text-align:center;
      font-weight:800;
    }
    .rating-summary .stars-mini{
      color:#f39c12;
      font-size:1.2rem;
      letter-spacing:2px;
    }
    .reviews-count{
      font-size:0.95rem;
      color:var(--light-text);
      font-weight:600;
    }

    .hotel-details{
      display:flex;
      flex-direction:column;
      gap:1rem;
      margin-top:0.5rem;
    }
    .detail-item{
      display:flex;
      gap:1rem;
      align-items:center;
      color:var(--cinza-escuro);
      padding:0.8rem;
      background:rgba(255,255,255,0.5);
      border-radius:10px;
      transition:all 0.3s ease;
    }
    .detail-item:hover{
      background:rgba(255,255,255,0.8);
      transform:translateX(4px);
    }
    .detail-label{
      min-width:90px;
      font-weight:700;
      color:var(--azul-medio);
      font-size:0.9rem;
    }
    .detail-value{
      font-weight:700;
      color:var(--dark-text);
      font-size:1rem;
    }

    .price{
      font-size:1.5rem;
      color:var(--laranja-principal);
      background:linear-gradient(135deg, rgba(249,115,22,0.1), rgba(253,186,116,0.05));
      padding:0.8rem 1.2rem;
      border-radius:12px;
      font-weight:800;
      border:1px solid rgba(249,115,22,0.1);
    }

    /* Card de Reserva */
    .booking-card{
      margin-top:1rem;
      background:linear-gradient(135deg,#fff,#fbfdff);
      border-radius:16px;
      padding:1.5rem;
      border:1px solid rgba(2,48,71,0.08);
      box-shadow:0 12px 40px rgba(2,48,71,0.08);
      display:flex;
      flex-direction:column;
      gap:1rem;
    }
    .price-block{
      display:flex;
      align-items:baseline;
      gap:0.8rem;
      margin-bottom:0.5rem;
    }
    .price-amount{
      font-size:1.8rem;
      color:var(--azul-principal);
      font-weight:800;
    }
    .per-night{
      font-size:0.9rem;
      color:var(--light-text);
      font-weight:500;
    }

    .booking-card label{
      font-size:0.95rem;
      color:var(--azul-medio);
      font-weight:600;
      display:flex;
      flex-direction:column;
      gap:0.5rem;
    }
    .booking-card input,
    .booking-card select{
      padding:0.8rem;
      border-radius:12px;
      border:1px solid rgba(2,48,71,0.1);
      background:#fff;
      font-family:inherit;
      font-size:0.95rem;
      transition:all 0.3s ease;
    }
    .booking-card input:focus,
    .booking-card select:focus{
      outline:none;
      border-color:var(--laranja-principal);
      box-shadow:0 0 0 3px rgba(249,115,22,0.1);
    }

    .total{
      font-size:1rem;
      color:var(--dark-text);
      padding-top:0.5rem;
      font-weight:600;
      border-top:1px solid rgba(2,48,71,0.06);
      padding-top:1rem;
    }

    button.reservation-button{
      background:linear-gradient(135deg, var(--laranja-principal), var(--laranja-secundario));
      color:white;
      border:none;
      padding:1rem 1.5rem;
      border-radius:12px;
      font-weight:700;
      font-size:1rem;
      cursor:pointer;
      transition:all 0.3s cubic-bezier(0.4,0,0.2,1);
      font-family:inherit;
      display:flex;
      align-items:center;
      justify-content:center;
      gap:0.5rem;
    }
    button.reservation-button:hover{
      transform:translateY(-2px);
      box-shadow:0 8px 25px rgba(249,115,22,0.3);
    }
    button.reservation-button:active{
      transform:translateY(0);
    }

    #addFavoriteBtn{
      background:linear-gradient(135deg, var(--azul-medio), var(--azul-claro));
      margin-top:0.5rem;
    }
    #addFavoriteBtn:hover{
      box-shadow:0 8px 25px rgba(18,103,130,0.3);
    }

    /* Seções de Serviços e Avaliações */
    .services-section,
    .reviews-section{
      background:var(--branco);
      border-radius:20px;
      padding:2rem;
      box-shadow:var(--card-shadow);
      border:1px solid rgba(2,48,71,0.06);
    }

    .services-title,
    .reviews-title{
      color:var(--azul-principal);
      font-size:1.5rem;
      font-weight:700;
      margin-bottom:1.5rem;
      position:relative;
      padding-bottom:0.5rem;
    }
    .services-title::after,
    .reviews-title::after{
      content:"";
      position:absolute;
      bottom:0;
      left:0;
      width:50px;
      height:3px;
      background:linear-gradient(90deg, var(--laranja-principal), var(--laranja-secundario));
      border-radius:2px;
    }

    .services-grid{
      display:grid;
      grid-template-columns:repeat(auto-fit,minmax(180px,1fr));
      gap:1rem;
    }
    .service-item{
      background:linear-gradient(135deg, rgba(4,79,107,0.03), rgba(255,255,255,0.02));
      padding:1rem;
      border-radius:12px;
      display:flex;
      align-items:center;
      gap:0.8rem;
      color:var(--azul-medio);
      font-weight:600;
      border:1px solid rgba(2,48,71,0.05);
      transition:all 0.3s ease;
    }
    .service-item:hover{
      transform:translateY(-2px);
      box-shadow:0 6px 20px rgba(2,48,71,0.1);
      border-color:var(--laranja-principal);
    }

    /* Avaliações */
    .review-item{
      padding:1.5rem 0;
      border-bottom:1px solid rgba(2,48,71,0.06);
      display:flex;
      flex-direction:column;
      gap:0.8rem;
      transition:all 0.3s ease;
    }
    .review-item:hover{
      background:rgba(255,255,255,0.5);
      margin:0 -1rem;
      padding:1.5rem 1rem;
      border-radius:12px;
    }
    .review-item:last-child{
      border-bottom:none;
    }
    .review-header{
      display:flex;
      justify-content:space-between;
      align-items:center;
      gap:1rem;
    }
    .review-autor{
      font-weight:700;
      color:var(--azul-medio);
      font-size:1rem;
    }
    .review-date{
      color:var(--light-text);
      font-size:0.9rem;
      font-weight:500;
    }
    .review-item p{
      color:var(--dark-text);
      margin-top:0.5rem;
      white-space:pre-wrap;
      line-height:1.6;
    }
    .review-item .stars{
      color:#f39c12;
      font-size:1.1rem;
      letter-spacing:1px;
    }

    hr{
      border:none;
      height:1px;
      background:linear-gradient(90deg,rgba(2,48,71,0.05),rgba(2,48,71,0.1));
      margin:1.5rem 0;
      border-radius:1px;
    }

    /* Formulário de Feedback */
    .feedback-form{
      display:flex;
      flex-direction:column;
      gap:1rem;
      margin-top:1.5rem;
    }
    .feedback-form label{
      font-weight:600;
      color:var(--azul-medio);
      font-size:0.95rem;
    }
    .feedback-form select,
    .feedback-form textarea{
      padding:0.8rem;
      border-radius:12px;
      border:1px solid rgba(2,48,71,0.1);
      background:#fff;
      font-family:inherit;
      font-size:0.95rem;
      transition:all 0.3s ease;
    }
    .feedback-form select:focus,
    .feedback-form textarea:focus{
      outline:none;
      border-color:var(--laranja-principal);
      box-shadow:0 0 0 3px rgba(249,115,22,0.1);
    }
    .feedback-form textarea{
      resize:vertical;
      min-height:120px;
    }
    .feedback-form button{
      background:linear-gradient(135deg, var(--azul-medio), var(--azul-claro));
      color:white;
      border:none;
      padding:1rem 1.5rem;
      border-radius:12px;
      font-weight:600;
      cursor:pointer;
      transition:all 0.3s ease;
      font-family:inherit;
      font-size:1rem;
    }
    .feedback-form button:hover{
      transform:translateY(-2px);
      box-shadow:0 8px 25px rgba(18,103,130,0.3);
    }

    /* Mapa */
    .map-placeholder{
      height:280px;
      border-radius:16px;
      background:linear-gradient(135deg,#e6f7ff,#fff);
      display:flex;
      align-items:center;
      justify-content:center;
      color:var(--azul-medio);
      font-weight:700;
      border:2px dashed rgba(2,48,71,0.1);
      font-size:1.1rem;
    }

    /* CTA Sticky */
    .sticky-cta{
      position:fixed;
      left:50%;
      transform:translateX(-50%);
      bottom:2rem;
      background:linear-gradient(135deg, var(--azul-medio), var(--azul-claro));
      color:var(--branco);
      padding:1rem 1.5rem;
      border-radius:50px;
      box-shadow:0 16px 40px rgba(18,103,130,0.25);
      display:flex;
      gap:1.2rem;
      align-items:center;
      z-index:60;
      backdrop-filter: blur(10px);
      border:1px solid rgba(255,255,255,0.15);
    }
    .sticky-cta .cta-price{
      font-weight:800;
      font-size:1.2rem;
    }
    .sticky-cta .cta-button{
      background:rgba(255,255,255,0.2);
      color:var(--branco);
      border:1px solid rgba(255,255,255,0.3);
      padding:0.6rem 1.2rem;
      border-radius:30px;
      font-weight:600;
      cursor:pointer;
      transition:all 0.3s ease;
      font-family:inherit;
    }
    .sticky-cta .cta-button:hover{
      background:rgba(255,255,255,0.3);
      transform:translateY(-2px);
    }

    /* Mensagens de Erro */
    .error-message{
      background:linear-gradient(135deg, #fee2e2, #fef2f2);
      color:#dc2626;
      padding:1rem;
      border-radius:12px;
      border:1px solid #fecaca;
      margin-bottom:1rem;
      font-weight:500;
    }

    /* Responsividade */
    @media (max-width:1024px){
      .hotel-header{
        grid-template-columns:1fr;
        gap:1.5rem;
      }
      .gallery-main{
        height:400px;
      }
      .hotel-image-container{
        min-height:400px;
      }
    }
    @media (max-width:768px){
      header{
        padding:1rem 1.5rem;
        flex-direction:column;
        gap:1rem;
      }
      .hotel-detail{
        padding:0 1rem;
        margin:2rem auto;
      }
      .hotel-name{
        font-size:1.6rem;
      }
      .price-amount{
        font-size:1.5rem;
      }
      .thumbnails{
        overflow-x:auto;
        padding:0.8rem;
      }
      .services-grid{
        grid-template-columns:1fr;
      }
      .sticky-cta{
        bottom:1rem;
        padding:0.8rem 1.2rem;
      }
    }
    @media (max-width:480px){
      .hotel-info{
        padding:1.5rem;
      }
      .booking-card{
        padding:1.2rem;
      }
      .services-section,
      .reviews-section{
        padding:1.5rem;
      }
      .review-header{
        flex-direction:column;
        align-items:flex-start;
        gap:0.5rem;
      }
    }

    
    .fade-in{
      animation:fadeIn 0.6s cubic-bezier(0.4,0,0.2,1) both;
    }
    @keyframes fadeIn{
      from{
        opacity:0;
        transform:translateY(20px);
      }
      to{
        opacity:1;
        transform:none;
      }
    }

    
    .loading {
      opacity: 0.7;
      pointer-events: none;
    }
    .loading::after {
      content: "";
      width: 16px;
      height: 16px;
      border: 2px solid transparent;
      border-top: 2px solid currentColor;
      border-radius: 50%;
      animation: spin 1s linear infinite;
      display: inline-block;
      margin-left: 8px;
    }
    @keyframes spin {
      to { transform: rotate(360deg); }
    }
  </style>
</head>
<body>
  <header>
    <div class="logo">NaHoraDoCheckIn</div>
    <a href="../pesquisa.php" class="back-button">Voltar para Pesquisa</a>
  </header>

  <main class="hotel-detail">
    <div class="hotel-header">
      <div class="hotel-image-container fade-in">
        <?php if ($image): ?>
          <img src="<?= $image ?>" alt="<?= $name ?>" class="gallery-main" id="mainImage">
        <?php else: ?>
          <img src="https://via.placeholder.com/900x600/3498db/ffffff?text=Imagem+do+Hotel" alt="Imagem do hotel" class="gallery-main" id="mainImage">
        <?php endif; ?>

        <div class="thumbnails" id="thumbs">
          <?php
            $thumbs = [$image ?: 'https://via.placeholder.com/600x400/3498db/ffffff?text=Imagem+do+Hotel', $image ?: 'https://via.placeholder.com/600x400/3498db/ffffff?text=Imagem+do+Hotel', $image ?: 'https://via.placeholder.com/600x400/3498db/ffffff?text=Imagem+do+Hotel'];
            foreach ($thumbs as $i => $t): ?>
            <div class="thumb <?= $i===0 ? 'active' : '' ?>" data-src="<?= $t ?>">
              <img src="<?= $t ?>" alt="thumb-<?= $i ?>">
            </div>
          <?php endforeach; ?>
        </div>
      </div>
      
      <div class="hotel-info fade-in">
        <h1 class="hotel-name"><?= $name ?></h1>

        <?php
          $totalReviews = count($feedbacks);
          $avg = 0;
          if ($totalReviews > 0) {
            $sum = 0;
            foreach ($feedbacks as $f) { $sum += isset($f['rating']) ? (int)$f['rating'] : 0; }
            $avg = round($sum / $totalReviews, 1);
          }
        ?>

        <div class="rating-summary">
          <div class="avg"><?= $avg ?: '—' ?></div>
          <div class="stars-mini"><?= str_repeat('★', floor($avg)) . str_repeat('☆', 5 - floor($avg)) ?></div>
          <div class="reviews-count"><?= $totalReviews ?> avaliação<?= $totalReviews !== 1 ? 'ões' : '' ?></div>
        </div>

        <div class="hotel-details">
          <div class="detail-item">
            <span class="detail-label">Local:</span>
            <span class="detail-value location"><?= $location ?></span>
          </div>
          
          <div class="detail-item">
            <span class="detail-label">Preço:</span>
            <span class="detail-value price">R$ <?= $price ?></span>
          </div>
          
          <div class="detail-item">
            <span class="detail-label">Estrelas:</span>
            <span class="detail-value stars"><?= $stars ?></span>
          </div>
        </div>

        <div class="booking-card" aria-label="Card de reserva">
          <div class="price-block">
            <div class="price-amount">R$ <?= $price ?></div>
            <div class="per-night">por noite</div>
          </div>

          <label>Check-in
            <input type="date" id="checkin" />
          </label>

          <label>Check-out
            <input type="date" id="checkout" />
          </label>

          <label>Hóspedes
            <select id="guests">
              <?php for ($g=1;$g<=6;$g++): ?>
                <option value="<?= $g ?>"><?= $g ?> hóspede<?= $g>1 ? 's' : '' ?></option>
              <?php endfor; ?>
            </select>
          </label>

          <div class="total">Total estimado: <strong id="totalPrice">R$ —</strong></div>
          <button id="bookNow" class="reservation-button">Reservar Agora</button>

          <button id="addFavoriteBtn" type="button" class="reservation-button" 
              data-name="<?= htmlspecialchars($name, ENT_QUOTES) ?>" 
              data-image="<?= htmlspecialchars($image, ENT_QUOTES) ?>">
            Adicionar aos Favoritos
          </button>
        </div>
      </div>
    </div>
    
    <div class="services-section fade-in">
      <h2 class="services-title">Serviços do Hotel</h2>
      <div class="services-grid">
        <div class="service-item"><span>📶</span> Wi-Fi Gratuito</div>
        <div class="service-item"><span>☕</span> Café da Manhã</div>
        <div class="service-item"><span>🏊</span> Piscina</div>
        <div class="service-item"><span>🚗</span> Estacionamento</div>
        <div class="service-item"><span>🏋️</span> Academia</div>
        <div class="service-item"><span>❄️</span> Ar Condicionado</div>
      </div>
    </div>
    
    <div class="reviews-section fade-in">
      <h2 class="reviews-title">Avaliações dos Hóspedes</h2>

      <?php if (!empty($feedback_error)): ?>
        <div class="error-message"><?= htmlspecialchars($feedback_error) ?></div>
      <?php endif; ?>

      <?php if (!empty($feedbacks)): ?>
        <?php foreach ($feedbacks as $fb):
          $nota = isset($fb['rating']) ? intval($fb['rating']) : 0;
          $autor = isset($fb['author']) ? htmlspecialchars($fb['author']) : 'Anônimo';
          $date = isset($fb['date']) ? htmlspecialchars($fb['date']) : '';
          $comentario = isset($fb['comment']) ? htmlspecialchars($fb['comment']) : '';
          $id_feedback = isset($fb['id']) ? (int)$fb['id'] : 0;
          $starsStr = str_repeat('★', $nota) . str_repeat('☆', max(0, 5-$nota));
        ?>
          <div class="review-item">
            <div class="review-header">
              <span class="review-autor"><?= $autor ?></span>
              <span class="review-date"><?= $date ?></span>
            </div>
            <div class="stars"><?= $starsStr ?></div>
            <p><?= $comentario ?></p>

            <?php if (isAdmin()): ?>
              <form method="POST" onsubmit="return confirm('Confirmar exclusão deste comentário?');" style="margin-top:8px;">
                <input type="hidden" name="feedback_id" value="<?= $id_feedback ?>">
                <button type="submit" name="delete_feedback" style="background:#dc2626;color:#fff;border:none;padding:6px 10px;border-radius:6px;cursor:pointer;">
                  Deletar comentário
                </button>
              </form>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      <?php else: ?>
        <p>Nenhuma avaliação ainda.</p>
      <?php endif; ?>

      <hr />

      <?php if (!empty($_SESSION['usuario_id'])): ?>
        <form method="POST" class="feedback-form">
          <label for="nota">Nota</label>
          <select name="nota" id="nota" required>
            <option value="">--</option>
            <?php for ($i=5;$i>=1;$i--): ?>
              <option value="<?= $i ?>"><?= $i ?> estrela<?= $i>1 ? 's' : '' ?></option>
            <?php endfor; ?>
          </select>

          <label for="comentario">Comentário</label>
          <textarea name="comentario" id="comentario" rows="4" maxlength="2000" required></textarea>

          <button type="submit" name="submit_feedback">Enviar Avaliação</button>
        </form>
      <?php else: ?>
        <p>Faça <a href="/login.php">login</a> ou <a href="/cadastro.php">cadastre-se</a> para enviar uma avaliação.</p>
      <?php endif; ?>

    </div>

    <div class="services-section fade-in">
      <h2 class="services-title">Localização</h2>
      <div class="map-placeholder">Mapa / Embed aqui</div>
    </div>
    
    <div class="reservation-section">
      <a href="#" class="reservation-button">Fazer Reserva Agora</a>
    </div>
  </main>

  <div class="sticky-cta" id="stickyCta">
    <div>
      <div class="cta-price">R$ <?= $price ?></div>
      <div style="font-size:12px;color:rgba(255,255,255,0.9)">Melhor preço</div>
    </div>
    <button class="cta-button" onclick="document.getElementById('bookNow').scrollIntoView({behavior:'smooth'})">Reservar</button>
  </div>

  <script>
    (function(){
      const thumbs = document.querySelectorAll('.thumb');
      const main = document.getElementById('mainImage');
      thumbs.forEach(t => t.addEventListener('click', () => {
        thumbs.forEach(x => x.classList.remove('active'));
        t.classList.add('active');
        main.src = t.dataset.src;
      }));
    })();

    (function(){
      const priceEl = document.querySelector('.price') || document.querySelector('.price-amount');
      const totalEl = document.getElementById('totalPrice');
      const checkin = document.getElementById('checkin');
      const checkout = document.getElementById('checkout');
      const bookBtn = document.getElementById('bookNow');

      function parsePrice(text){
        if(!text) return 0;
        const num = text.replace(/[^\d,\.]/g,'').replace(',','.');
        const p = parseFloat(num);
        return isNaN(p) ? 0 : p;
      }

      function daysBetween(a,b){
        const da = new Date(a); const db = new Date(b);
        if(isNaN(da) || isNaN(db)) return 0;
        const diff = Math.ceil((db - da) / (1000*60*60*24));
        return diff > 0 ? diff : 0;
      }

      function updateTotal(){
        const p = parsePrice(priceEl.textContent);
        const nights = daysBetween(checkin.value, checkout.value);
        if(nights && p){
          const total = (p * nights).toFixed(2).replace('.',',');
          totalEl.textContent = 'R$ ' + total;
          bookBtn.disabled = false;
        } else {
          totalEl.textContent = 'R$ —';
          bookBtn.disabled = true;
        }
      }

      [checkin,checkout].forEach(i => i && i.addEventListener('change', updateTotal));
      updateTotal();

      bookBtn && bookBtn.addEventListener('click', function(e){
        const nights = daysBetween(checkin.value, checkout.value);
        if(!nights){ alert('Escolha datas válidas (check-in e check-out).'); return; }
        alert('Reserva enviada (simulação). No total: ' + totalEl.textContent);
      });
    })();

    (function(){
      const favBtn = document.getElementById('addFavoriteBtn');
      if (!favBtn) return;
      favBtn.addEventListener('click', async function(){
        const nome = this.dataset.name || '';
        const foto = this.dataset.image || '';
        try {
          const form = new FormData();
          form.append('nome_hotel', nome);
          form.append('foto', foto);

          const resp = await fetch('../save_favorito.php', {
            method: 'POST',
            body: form,
            credentials: 'same-origin'
          });

          const data = await resp.json();
          if (resp.ok && data.success) {
            alert('Hotel adicionado aos favoritos');
          } else if (resp.status === 401) {
            if (confirm('Você precisa estar logado para favoritar. Deseja entrar agora?')) {
              window.location.href = '../login.php';
            }
          } else {
            alert(data.error || 'Erro ao favoritar hotel');
          }
        } catch (err) {
          alert('Erro de comunicação com o servidor');
        }
      });
    })();
  </script>
</body>
</html>