
<?php
$hash = password_hash("PetCare123", PASSWORD_DEFAULT);

echo "<h2>Contraseña cifrada generada:</h2>";
echo "<textarea rows='4' cols='75'>";
echo htmlspecialchars($hash);
echo "</textarea>";
?>
