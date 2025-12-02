<?php
require_once 'config/database.php';
$db = (new Database())->getConnection();
$result = $db->query('DESCRIBE docente');
echo "Campos en tabla docente:\n";
while($row = $result->fetch(PDO::FETCH_ASSOC)) {
    echo $row['Field'] . " - " . $row['Type'] . "\n";
}
?>
