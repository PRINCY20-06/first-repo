<?php include("config/config.php"); ?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Gestion Tickets - Dashboard</title>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body { background: #f8f9fa; }
    .card {
      border: none;
      border-radius: 1rem;
      box-shadow: 0 4px 10px rgba(0,0,0,0.05);
      transition: transform 0.2s;
    }
    .card:hover { transform: translateY(-3px); }
    .nav-link { font-weight: 500; }
    .header { font-size: 1.5rem; font-weight: bold; color: #0d6efd; }
  </style>
</head>
<body class="container py-5">

  <div class="text-center mb-5">
    <h1 class="header">🎟️ Gestion des Tickets </h1>
    <p class="text-muted">Tableau de bord principal</p>
  </div>

  <div class="row g-4">
    <div class="col-md-4">
      <a href="pages/sorties.php" class="text-decoration-none">
        <div class="card p-4 text-center bg-light">
          <h3 class="text-primary">🚀 Nouvelle Sortie</h3>
          <p>Enregistrement des Sorties des Tickets</p>
        </div>
      </a>
    </div>
    <div class="col-md-4">
      <a href="pages/entrees.php" class="text-decoration-none">
        <div class="card p-4 text-center bg-light">
          <h3 class="text-success">💰 Nouvelle Versement </h3>
          <p>Enregistrement des Versements</p>
        </div>
      </a>
    </div>
    <div class="col-md-4">
      <a href="pages/historique.php" class="text-decoration-none">
        <div class="card p-4 text-center bg-light">
          <h3 class="text-warning">📊 Historique</h3>
          <p>Voir tous les mouvements</p>
        </div>
      </a>
    </div>
     <div class="col-md-4">
      <a href="pages/impayes.php" class="text-decoration-none">
        <div class="card p-4 text-center bg-light">
          <h3 class="text-primary">🚀 Suivis Des Tickets</h3>
          <p>Listes des Tickets Impayes</p>
        </div>
      </a>
    </div>
        <div class="col-md-4">
      <a href="pages/resume.php" class="text-decoration-none">
        <div class="card p-4 text-center bg-light">
          <h3 class="text-primary">🚀 Mouvements </h3>
          <p>Resumé du mouvement</p>
        </div>
      </a>
    </div>
  </div>

</body>
</html>
