<?php
$host = "localhost";
$user = "root";  // utilisateur MySQL
$pass = "";      // mot de passe
$db   = "gestion_comptes";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Erreur de connexion: " . $conn->connect_error);
}
?>
