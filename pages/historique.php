<?php
include("../config/config.php");

// Récupérer les types
$sqlTypes = "SELECT id, nom FROM ticket_type";
$resTypes = $conn->query($sqlTypes);

// Récupérer filtres
$typeFilter = isset($_GET['type']) ? intval($_GET['type']) : 0;
$prixFilter = isset($_GET['prix']) ? intval($_GET['prix']) : 0;

// Condition WHERE dynamique pour sorties
$where = [];
if ($typeFilter > 0) $where[] = "s.ticket_type_id = $typeFilter";
if ($prixFilter > 0) $where[] = "s.prix = $prixFilter";
$whereSQL = count($where) > 0 ? "WHERE " . implode(" AND ", $where) : "";

// Sorties
$sqlSorties = "
    SELECT s.id, s.ticket_type_id, s.num_init, s.num_final, s.prix, s.date_sortie, t.nom as type_nom
    FROM sorties s
    JOIN ticket_type t ON s.ticket_type_id = t.id
    $whereSQL
    ORDER BY s.date_sortie DESC
";
$resSorties = $conn->query($sqlSorties);

// Condition WHERE dynamique pour entrées
$whereE = [];
if ($typeFilter > 0) $whereE[] = "e.ticket_type_id = $typeFilter";
if ($prixFilter > 0) $whereE[] = "e.prix = $prixFilter";
$whereESQL = count($whereE) > 0 ? "WHERE " . implode(" AND ", $whereE) : "";

// Entrées
$sqlEntrees = "
    SELECT e.id, e.ticket_type_id, e.num_init, e.num_final, e.prix, e.date_entree, t.nom as type_nom
    FROM entrees e
    JOIN ticket_type t ON e.ticket_type_id = t.id
    $whereESQL
    ORDER BY e.date_entree DESC
";
$resEntrees = $conn->query($sqlEntrees);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Historique des Tickets</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<style>
body { background: #f8f9fa; }
.card { border-radius: 1rem; box-shadow: 0 4px 10px rgba(0,0,0,0.08); }
.table th { background: #0d6efd; color: white; }
</style>
</head>
<body>
<div class="container mt-4">
  <div class="mb-3">
    <a href="../index.php" class="btn btn-link">⬅ Retour au Dashboard</a>
  </div>

  <h2 class="text-center mb-4">📜 Historique des Mouvements</h2>

  <!-- Filtre -->
  <form method="get" class="mb-4">
    <div class="row g-3 align-items-center">
      <div class="col-md-4">
        <select name="type" class="form-select">
          <option value="0">-- Tous les tickets --</option>
          <?php $resTypes->data_seek(0); while($type = $resTypes->fetch_assoc()): ?>
            <option value="<?= $type['id'] ?>" <?= ($typeFilter == $type['id']) ? 'selected' : '' ?>>
              <?= htmlspecialchars($type['nom']) ?>
            </option>
          <?php endwhile; ?>
        </select>
      </div>
      <div class="col-md-3">
        <input type="number" name="prix" step="100" class="form-control" placeholder="Prix(Ar)" value="<?= $prixFilter > 0 ? $prixFilter : '' ?>">
      </div>
      <div class="col-md-3">
        <button type="submit" class="btn btn-primary">Filtrer</button>
        <a href="historique.php" class="btn btn-secondary">Réinitialiser</a>
      </div>
    </div>
  </form>

  <!-- Sorties -->
  <div class="card mb-4">
    <div class="card-header bg-danger text-white">🚀 Sorties</div>
    <div class="card-body">
      <table class="table table-bordered table-striped">
        <thead>
          <tr>
            <th>Date</th>
            <th>Type</th>
            <th>Prix (Ar)</th>
            <th>Numéros</th>
            <th>Quantité</th>
            <th>Montant Total</th>
          </tr>
        </thead>
        <tbody>
          <?php while($row = $resSorties->fetch_assoc()): 
             $mult = ($row['ticket_type_id'] == 1) ? 5 : 1;
            $quantite = ($row['num_final'] - $row['num_init'] + 1) * $mult;
           
            $montant = $quantite * $row['prix'];
          ?>
          <tr>
            <td><?= date("d/m/Y H:i", strtotime($row['date_sortie'])) ?></td>
            <td><?= htmlspecialchars($row['type_nom']) ?></td>
            <td><?= number_format($row['prix'], 0, ',', ' ') ?></td>
            <td><?= $row['num_init'] ?> - <?= $row['num_final'] ?></td>
            <td><?= $quantite ?></td>
            <td><b><?= number_format($montant, 0, ',', ' ') ?> Ar</b></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>

  <!-- Entrées -->
  <div class="card">
    <div class="card-header bg-success text-white">💰 Versement</div>
    <div class="card-body">
      <table class="table table-bordered table-striped">
        <thead>
          <tr>
            <th>Date</th>
            <th>Type</th>
            <th>Prix (Ar)</th>
            <th>Numéros</th>
            <th>Quantité</th>
            <th>Montant Total</th>
          </tr>
        </thead>
        <tbody>
          <?php while($row = $resEntrees->fetch_assoc()): 
            $mult = ($row['ticket_type_id'] == 1) ? 5 : 1;
            $quantite = ($row['num_final'] - $row['num_init'] + 1) * $mult;
           
            $montant = $quantite * $row['prix'];
          ?>
          <tr>
            <td><?= date("d/m/Y H:i", strtotime($row['date_entree'])) ?></td>
            <td><?= htmlspecialchars($row['type_nom']) ?></td>
            <td><?= number_format($row['prix'], 0, ',', ' ') ?></td>
            <td><?= $row['num_init'] ?> - <?= $row['num_final'] ?></td>
            <td><?= $quantite ?></td>
            <td><b><?= number_format($montant, 0, ',', ' ') ?> Ar</b></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>


</div>
</body>
</html>
