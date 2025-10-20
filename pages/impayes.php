<?php
include("../config/config.php");

/**
 * Fonction pour regrouper les numéros consécutifs en intervalles
 */
function groupIntervals($numbers) {
    if(empty($numbers)) return [];
    sort($numbers);
    $intervals = [];
    $start = $numbers[0];
    $end = $numbers[0];

    for($i=1; $i<count($numbers); $i++){
        if($numbers[$i] == $end+1) {
            $end = $numbers[$i];
        } else {
            $intervals[] = ($start==$end) ? "$start" : "$start-$end";
            $start = $end = $numbers[$i];
        }
    }
    $intervals[] = ($start==$end) ? "$start" : "$start-$end";
    return $intervals;
}

// Récupérer tous les types
$types = $conn->query("SELECT * FROM ticket_type");

// Gestion des filtres dynamiques
$where = [];
if (!empty($_GET['ticket_type'])) {
    $selected_type = (int)$_GET['ticket_type'];
    $where[] = "t.id = $selected_type";
}
if (!empty($_GET['prix'])) {
    $selected_prix = (int)$_GET['prix'];
    $where[] = "s.prix = $selected_prix";
}

$where_sql = count($where) ? implode(" AND ", $where) : "1=1";

// Récupérer toutes les sorties filtrées
$sql = "SELECT s.*, t.nom, t.id as ticket_type_id, s.prix
        FROM sorties s
        JOIN ticket_type t ON s.ticket_type_id = t.id
        WHERE $where_sql
        ORDER BY s.date_sortie DESC";

$res = $conn->query($sql);

// Récupérer tous les prix distincts pour la liste déroulante
$prixList = $conn->query("SELECT DISTINCT prix FROM sorties ORDER BY prix ASC");
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Tickets Impayés</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css">
<style>
body { background: #f8f9fa; }
.card { border-radius: 1rem; margin-bottom: 1.5rem; }
.paid { color: green; font-weight: bold; }
.unpaid { color: red; font-weight: bold; }
</style>
</head>
<body class="bg-light">
    
<div class="container mt-4">
    <div class="mb-3">
    <a href="../index.php" class="btn btn-link">⬅ Retour au Dashboard</a>
  </div>

<h2 class="text-center mb-4">📊 Suivi des Tickets</h2>

<!-- Formulaire de filtre -->
<form method="GET" class="mb-4 row g-3">
    <div class="col-md-4">
        <label class="form-label">Filtrer par type</label>
        <select name="ticket_type" class="form-select">
            <option value="">-- Tous --</option>
            <?php while($row=$types->fetch_assoc()): ?>
            <option value="<?= $row['id'] ?>" <?= (!empty($_GET['ticket_type']) && $_GET['ticket_type']==$row['id'])?"selected":"" ?>>
                <?= $row['nom'] ?>
            </option>
            <?php endwhile; ?>
        </select>
    </div>

    <div class="col-md-4">
        <label class="form-label">Filtrer par prix</label>
        <select name="prix" class="form-select">
            <option value="">-- Tous --</option>
            <?php while($p=$prixList->fetch_assoc()): ?>
            <option value="<?= $p['prix'] ?>" <?= (!empty($_GET['prix']) && $_GET['prix']==$p['prix'])?"selected":"" ?>>
                <?= number_format($p['prix'],0,',',' ') ?> Ar
            </option>
            <?php endwhile; ?>
        </select>
    </div>

    <div class="col-md-2 d-flex align-items-end">
        <button class="btn btn-primary w-100">Filtrer</button>
    </div>
</form>

<?php while($row = $res->fetch_assoc()): ?>
    <?php
    $sortieTickets = range($row['num_init'], $row['num_final']);

    // Récupérer les entrées correspondantes (même type + même prix)
    $entreeSql = "SELECT * FROM entrees 
                  WHERE ticket_type_id={$row['ticket_type_id']} 
                  AND prix={$row['prix']} 
                  AND num_init <= {$row['num_final']} 
                  AND num_final >= {$row['num_init']}";
    $entrees = $conn->query($entreeSql);

    $payes = [];
    while($e = $entrees->fetch_assoc()) {
        $payes = array_merge($payes, range($e['num_init'], $e['num_final']));
    }

    $impayes = array_diff($sortieTickets, $payes);

    // Regrouper en intervalles
    $impayes_intervalles = groupIntervals($impayes);

    // Déterminer le multiplicateur (Marché = x5)
    $mult = ($row['ticket_type_id'] == 1) ? 5 : 1;

    // Calcul des montants
    $total_sortie = count($sortieTickets) * $row['prix'] * $mult;
    $total_paye   = count($payes) * $row['prix'] * $mult;
    $total_impaye = count($impayes) * $row['prix'] * $mult;
    ?>

    <div class="card shadow-sm">
      <div class="card-header bg-primary text-white">
        🎟️ <?= $row['nom'] ?> (<?= $row['num_init'] ?> → <?= $row['num_final'] ?>) - Prix unitaire: <?= $row['prix'] ?> Ar
      </div>
      <div class="card-body">
        <p><strong>Montant sortie :</strong> <?= number_format($total_sortie, 0, ',', ' ')  ?> Ar</p>
        <!--p><strong>Montant déjà versé:</strong> <span class="paid"><?= number_format($total_paye, 0, ',', ' ')  ?> Ar</span></p -->
        <p><strong>Montant non versé:</strong> <span class="unpaid"><?= number_format($total_impaye, 0, ',', ' ') ?> Ar</span></p>

        <h6 class="unpaid">❌ Numéros non versés :</h6>
        <p><?= empty($impayes_intervalles) ? "Aucun" : implode(", ", $impayes_intervalles) ?></p>
      </div>
    </div>
<?php endwhile; ?>

<a href="../index.php" class="btn btn-link mt-4">⬅ Retour au dashboard</a>
</div>
</body>
</html>
