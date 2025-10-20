<?php
include("../config/config.php");
$message = "";

/** Regroupe une liste de numéros en intervalles (ex: [1,2,3,5,6] -> ["1-3","5-6"]) */
function groupIntervals($numbers) {
    if (empty($numbers)) return [];
    sort($numbers, SORT_NUMERIC);
    $intervals = [];
    $start = $numbers[0];
    $end = $numbers[0];
    for ($i = 1; $i < count($numbers); $i++) {
        if ($numbers[$i] == $end + 1) {
            $end = $numbers[$i];
        } else {
            $intervals[] = ($start == $end) ? (string)$start : "$start-$end";
            $start = $numbers[$i];
            $end = $numbers[$i];
        }
    }
    $intervals[] = ($start == $end) ? (string)$start : "$start-$end";
    return $intervals;
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $type = intval($_POST['ticket_type_id']);
    $num_init = intval($_POST['num_init']);
    $num_final = intval($_POST['num_final']);
    $prix = floatval($_POST['prix']);

    if ($num_init > $num_final) {
        $message = "<div class='alert alert-danger'>❌ Numéro initial doit être inférieur ou égal au numéro final.</div>";
    } else {
        // 1) Vérifier s'il y a déjà des entrées (paiements) pour ces numéros (même type + même prix)
        $stmt = $conn->prepare("
            SELECT num_init, num_final 
            FROM entrees 
            WHERE ticket_type_id = ? 
              AND prix = ?
              AND num_final >= ? 
              AND num_init <= ?
        ");
        $stmt->bind_param("iddi", $type, $prix, $num_init, $num_final);
        $stmt->execute();
        $res = $stmt->get_result();

        $alreadyPaidMap = [];
        while ($r = $res->fetch_assoc()) {
            $s = max($r['num_init'], $num_init);
            $e = min($r['num_final'], $num_final);
            for ($i = $s; $i <= $e; $i++) $alreadyPaidMap[$i] = true;
        }
        $stmt->close();

        if (!empty($alreadyPaidMap)) {
            $alreadyNums = array_keys($alreadyPaidMap);
            sort($alreadyNums, SORT_NUMERIC);
            $alreadyIntervals = groupIntervals($alreadyNums);
            $message = "<div class='alert alert-danger'>❌ Erreur : Certains tickets de {$num_init} à {$num_final} ont déjà été enregistrés pour ce prix. Numéros déjà payés : " . implode(", ", $alreadyIntervals) . ".</div>";
        } else {
            // 2) Vérifier que tous les numéros de la plage ont bien été *sortis* (même type + même prix)
            // On récupère les sorties qui se chevauchent la plage d'entrée
            $stmt2 = $conn->prepare("
                SELECT num_init, num_final 
                FROM sorties 
                WHERE ticket_type_id = ? 
                  AND prix = ?
                  AND num_final >= ?
                  AND num_init <= ?
            ");
            $stmt2->bind_param("iddi", $type, $prix, $num_init, $num_final);
            $stmt2->execute();
            $res2 = $stmt2->get_result();

            $covered = []; // map des numéros couverts par les sorties
            while ($srow = $res2->fetch_assoc()) {
                $s = max($srow['num_init'], $num_init);
                $e = min($srow['num_final'], $num_final);
                for ($i = $s; $i <= $e; $i++) $covered[$i] = true;
            }
            $stmt2->close();

            // construire liste des numéros manquants (non sortis)
            $missing = [];
            for ($i = $num_init; $i <= $num_final; $i++) {
                if (!isset($covered[$i])) $missing[] = $i;
            }

            if (!empty($missing)) {
                $missIntervals = groupIntervals($missing);
                $message = "<div class='alert alert-danger'>❌ Erreur : Certains tickets n'ont pas été sortis (donc ne peuvent pas être payés). Numéros manquants : " . implode(", ", $missIntervals) . ".</div>";
            } else {
                // 3) Tous ok → insérer l'entrée (avec montant)
                $quantite = $num_final - $num_init + 1;
                $mult = ($type === 1) ? 5 : 1; // règle Marché x5
                $montant = $quantite * $prix * $mult;

                $insert = $conn->prepare("
                    INSERT INTO entrees (ticket_type_id, num_init, num_final, prix, montant, date_entree)
                    VALUES (?, ?, ?, ?, ?, NOW())
                ");
                $insert->bind_param("iiidd", $type, $num_init, $num_final, $prix, $montant);

                if ($insert->execute()) {
                    $message = "<div class='alert alert-success'>✅ Entrée enregistrée avec succès ! Montant total : " . number_format($montant,0,',',' ') . " Ar</div>";
                } else {
                    $message = "<div class='alert alert-danger'>❌ Erreur lors de l'insertion : " . htmlspecialchars($insert->error) . "</div>";
                }
                $insert->close();
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Nouvelle Entrée</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<style>
body { background:#f8f9fa; }
.card { border:none; border-radius:1rem; box-shadow:0 4px 12px rgba(0,0,0,0.08); }
</style>
</head>
<body class="container py-5">
  <div class="mb-3">
    <a href="../index.php" class="btn btn-link">⬅ Retour au Dashboard</a>
  </div>

<div class="card p-4 mx-auto" style="max-width:650px;">
  <h2 class="text-center text-success mb-4">💰 Nouvelle Versement</h2>
  <?= $message ?>
  <form method="post">
    <div class="mb-3">
      <label class="form-label">Type de ticket</label>
      <select name="ticket_type_id" class="form-select" required>
        <option value="">-- Choisir --</option>
        <?php
        $types = $conn->query("SELECT * FROM ticket_type ORDER BY nom");
        while ($t = $types->fetch_assoc()) {
            echo "<option value='{$t['id']}'>" . htmlspecialchars($t['nom']) . "</option>";
        }
        ?>
      </select>
    </div>

    <div class="mb-3">
      <label class="form-label">Prix unitaire (Ar)</label>
      <input type="number" name="prix" step="100" class="form-control" required>
      <small class="text-muted">Pour Ticket Marché : le montant final sera multiplié par 5.</small>
    </div>

    <div class="row">
      <div class="col-md-6 mb-3">
        <label class="form-label">Numéro initial</label>
        <input type="number" name="num_init" class="form-control" required>
      </div>
      <div class="col-md-6 mb-3">
        <label class="form-label">Numéro final</label>
        <input type="number" name="num_final" class="form-control" required>
      </div>
    </div>

    <div class="d-grid">
      <button class="btn btn-success btn-lg" type="submit">💾 Enregistrer l'entrée</button>
    </div>
  </form>

  <a href="../index.php" class="btn btn-link mt-3">⬅ Retour au dashboard</a>
</div>
</body>
</html>
