<?php
$senha = "Admin@123";
$hash = password_hash($senha, PASSWORD_DEFAULT);
echo "Hash: " . $hash;
echo "<br><br>";
echo "Copie este hash e use no SQL abaixo";
?>