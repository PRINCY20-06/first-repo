<?php
include("../config/config.php");
$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // sécuriser/sanitizer les entrées
    $type     = isset($_POST['ticket_type_id']) ? intval($_POST['ticket_type_id']) : 0;
    $num_init = isset($_POST['num_init']) ? intval($_POST['num_init']) : 0;
    $num_final= isset($_POST['num_final']) ? intval($_POST['num_final']) : 0;
    $prix     = isset($_POST['prix']) ? floatval($_POST['prix']) : 0.0;

    if ($num_init <= 0 || $num_final <= 0 || $prix <= 0 || $type <= 0) {
        $message = "<div class='alert alert-danger'>❌ Tous les champs sont obligatoires et doivent être valides.</div>";
    } elseif ($num_init > $num_final) {
        $message = "<div class='alert alert-danger'>❌ Numéro initial doit être ≤ numéro final.</div>";
    } else {
        // Vérifier doublons : même type + prix + chevauchement
        $checkStmt = $conn->prepare("
            SELECT COUNT(*) as cnt
            FROM sorties
            WHERE ticket_type_id = ?
              AND prix = ?
              AND num_final >= ?
              AND num_init <= ?
        ");
        $checkStmt->bind_param("iddi", $type, $prix, $num_init, $num_final);
        $checkStmt->execute();
        $checkStmt->bind_result($cnt);
        $checkStmt->fetch();
        $checkStmt->close();

        if ($cnt > 0) {
            $message = "<div class='alert alert-danger'>❌ Erreur : Certains tickets de {$num_init} à {$num_final} pour ce prix ont déjà été sortis.</div>";
        } else {
            // Calcul quantité et montant
            $mult = ($type === 1) ? 5 : 1; // Marché = x5
             $quantite = ($num_final - $num_init + 1) * $mult;
            $montant = $quantite * $prix ;

            // Insérer en base avec montant
            $ins = $conn->prepare("
                INSERT INTO sorties (ticket_type_id, num_init, num_final, prix, montant, date_sortie)
                VALUES (?, ?, ?, ?, ?, NOW())
            ");
            $ins->bind_param("iiidd", $type, $num_init, $num_final, $prix, $montant);
            if ($ins->execute()) {
                $message = "<div class='alert alert-success'>✅ Sortie enregistrée ! Nombre : {$quantite} — Montant total : " . number_format($montant,0,',',' ') . " Ar</div>";
            } else {
                $message = "<div class='alert alert-danger'>❌ Erreur insertion : " . htmlspecialchars($ins->error) . "</div>";
            }
            $ins->close();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Nouvelle Sortie</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background: #f8f9fa; }
.card { border-radius: 1rem; box-shadow: 0 4px 12px rgba(0,0,0,0.08); }
</style>
</head>
<body class="container py-5">
  <div class="mb-3">
    <a href="../index.php" class="btn btn-link">⬅ Retour au Dashboard</a>
  </div>

<div class="card p-4 mx-auto" style="max-width: 650px;">
  <h2 class="text-center text-primary mb-4">🚀 Nouvelle Sortie</h2>

  <?= $message ?>

  <form method="POST" novalidate>
    <div class="mb-3">
      <label class="form-label">Type de Ticket</label>
      <select name="ticket_type_id" class="form-select" required>
        <option value="">-- Choisir --</option>
        <?php
        $types = $conn->query("SELECT * FROM ticket_type ORDER BY nom");
        while ($row = $types->fetch_assoc()) {
            echo "<option value='" . intval($row['id']) . "'>" . htmlspecialchars($row['nom']) . "</option>";
        }
        ?>
      </select>
    </div>

    <div class="mb-3">
      <label class="form-label">Prix du Ticket (Ar)</label>
      <input type="number" name="prix" step="100" class="form-control" required>
      <small class="text-muted">👉 Saisissez le prix unitaire. Pour ticket marché, montant calculé x5.</small>
    </div>

    <div class="row">
      <div class="col-md-6 mb-3">
        <label class="form-label">Numéro Initial</label>
        <input type="number" name="num_init" class="form-control" required>
      </div>
      <div class="col-md-6 mb-3">
        <label class="form-label">Numéro Final</label>
        <input type="number" name="num_final" class="form-control" required>
      </div>
    </div>

    <div class="d-grid">
      <button type="submit" class="btn btn-primary btn-lg">💾 Enregistrer la Sortie</button>
    </div>
  </form>

  <a href="../index.php" class="btn btn-link mt-3">⬅ Retour au dashboard</a>
</div>
</body>
</html>
