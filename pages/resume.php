<?php
include("../config/config.php");

/**
 * Fonction pour calculer la somme totale versée (entrées)
 */
function sommeEntrees($conn, $ticket_type_id, $mult = 1) {
    $sql = "SELECT SUM(prix * (num_final - num_init + 1)) AS total 
            FROM entrees WHERE ticket_type_id = $ticket_type_id";
    $res = $conn->query($sql);
    $total = ($res && $row = $res->fetch_assoc()) ? $row['total'] : 0;
    return $total * $mult;
}

/**
 * Fonction pour calculer la somme totale sortie (tickets distribués)
 */
function sommeSorties($conn, $ticket_type_id, $mult = 1) {
    $sql = "SELECT SUM(prix * (num_final - num_init + 1)) AS total 
            FROM sorties WHERE ticket_type_id = $ticket_type_id";
    $res = $conn->query($sql);
    $total = ($res && $row = $res->fetch_assoc()) ? $row['total'] : 0;
    return $total * $mult;
}

// 🔹 IDs selon ta base
$id_marche      = 1;
$id_viande      = 4;
$id_velomoteur  = 2;
$id_pousse      = 3;
$id_velo        = 5;

// 🔹 Calculs des sorties (distribués)
$sortie_marche      = sommeSorties($conn, $id_marche, 5);
$sortie_viande      = sommeSorties($conn, $id_viande);
$sortie_velomoteur  = sommeSorties($conn, $id_velomoteur);
$sortie_pousse      = sommeSorties($conn, $id_pousse);
$sortie_velo        = sommeSorties($conn, $id_velo);

// 🔹 Calculs des entrées (versés)
$marche      = sommeEntrees($conn, $id_marche, 5);
$viande      = sommeEntrees($conn, $id_viande);
$velomoteur  = sommeEntrees($conn, $id_velomoteur);
$pousse      = sommeEntrees($conn, $id_pousse);
$velo        = sommeEntrees($conn, $id_velo);

// 🔹 Calculs des impayés
$impaye_marche      = $sortie_marche - $marche;
$impaye_viande      = $sortie_viande - $viande;
$impaye_velomoteur  = $sortie_velomoteur - $velomoteur;
$impaye_pousse      = $sortie_pousse - $pousse;
$impaye_velo        = $sortie_velo - $velo;

// 🔹 Totaux par classe
$classe1_verse = $marche + $viande;
$classe1_sortie = $sortie_marche + $sortie_viande;
$classe1_impaye = $impaye_marche + $impaye_viande;

$classe2_verse = $velomoteur + $pousse + $velo;
$classe2_sortie = $sortie_velomoteur + $sortie_pousse + $sortie_velo;
$classe2_impaye = $impaye_velomoteur + $impaye_pousse + $impaye_velo;

// 🔹 Totaux généraux
$total_sortie = $classe1_sortie + $classe2_sortie;
$total_verse  = $classe1_verse + $classe2_verse;
$total_impaye = $classe1_impaye + $classe2_impaye;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Résumé des Versements et Impayés</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<style>
body { background:#f8f9fa; }
.card { border-radius:1rem; margin-bottom:1rem; }
th, td { text-align:center; vertical-align:middle; }
</style>
</head>
<body>
<div class="container mt-4">
  <h2 class="text-center mb-4">📘 Résumé des Sorties et des Versements</h2>

  <!-- Classe 1 -->
  <div class="card shadow-sm border-primary">
    <div class="card-header bg-primary text-white fw-bold">Ticket - Marché & Viande</div>
    <div class="card-body">
      <table class="table table-bordered table-striped">
        <thead class="table-primary">
          <tr>
            <th>Type de ticket</th>
            <th>Total Sorties (Ar)</th>
            <th>Total Versé (Ar)</th>
            <th>Total Impayé (Ar)</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>Marché</td>
            <td><?= number_format($sortie_marche, 0, ',', ' ') ?></td>
            <td><?= number_format($marche, 0, ',', ' ') ?></td>
            <td><?= number_format($impaye_marche, 0, ',', ' ') ?></td>
          </tr>
          <tr>
            <td>Viande</td>
            <td><?= number_format($sortie_viande, 0, ',', ' ') ?></td>
            <td><?= number_format($viande, 0, ',', ' ') ?></td>
            <td><?= number_format($impaye_viande, 0, ',', ' ') ?></td>
          </tr>
        </tbody>
        <tfoot class="table-info">
          <tr>
            <th>Total</th>
            <th><?= number_format($classe1_sortie, 0, ',', ' ') ?></th>
            <th><?= number_format($classe1_verse, 0, ',', ' ') ?></th>
            <th><?= number_format($classe1_impaye, 0, ',', ' ') ?></th>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>

  <!-- Classe 2 -->
  <div class="card shadow-sm border-success">
    <div class="card-header bg-success text-white fw-bold">Ticket - Vignette  & Tandems</div>
    <div class="card-body">
      <table class="table table-bordered table-striped">
        <thead class="table-success">
          <tr>
            <th>Type de ticket</th>
            <th>Total Sorties (Ar)</th>
            <th>Total Versé (Ar)</th>
            <th>Total Impayé (Ar)</th>
          </tr>
        </thead>
        <tbody>
          <tr>
            <td>Vélomoteur(2000)</td>
            <td><?= number_format($sortie_velomoteur, 0, ',', ' ') ?></td>
            <td><?= number_format($velomoteur, 0, ',', ' ') ?></td>
            <td><?= number_format($impaye_velomoteur, 0, ',', ' ') ?></td>
          </tr>
          <tr>
            <td>Pousse-pousse(600)</td>
            <td><?= number_format($sortie_pousse, 0, ',', ' ') ?></td>
            <td><?= number_format($pousse, 0, ',', ' ') ?></td>
            <td><?= number_format($impaye_pousse, 0, ',', ' ') ?></td>
          </tr>
          <tr>
            <td>Bicyclette(400)</td>
            <td><?= number_format($sortie_velo, 0, ',', ' ') ?></td>
            <td><?= number_format($velo, 0, ',', ' ') ?></td>
            <td><?= number_format($impaye_velo, 0, ',', ' ') ?></td>
          </tr>
        </tbody>
        <tfoot class="table-info">
          <tr>
            <th>Total</th>
            <th><?= number_format($classe2_sortie, 0, ',', ' ') ?></th>
            <th><?= number_format($classe2_verse, 0, ',', ' ') ?></th>
            <th><?= number_format($classe2_impaye, 0, ',', ' ') ?></th>
          </tr>
        </tfoot>
      </table>
    </div>
  </div>

  <!-- Résumé Global >
  <div class="card shadow-sm border-dark">
    <div class="card-header bg-dark text-white fw-bold">Résumé Global</div>
    <div class="card-body text-center">
      <h5>🎟️ Total sorties : <?= number_format($total_sortie, 0, ',', ' ') ?> Ar</h5>
      <h5 class="text-success">💰 Total versé : <?= number_format($total_verse, 0, ',', ' ') ?> Ar</h5>
      <h5 class="text-danger">❌ Total impayé : <?= number_format($total_impaye, 0, ',', ' ') ?> Ar</h5>
    </div>
  </div -->

  <a href="../index.php" class="btn btn-link mt-3">⬅ Retour au tableau de bord</a>
</div>
</body>
</html>
