<?php
require_once __DIR__ . '/../config/db_config.php';

echo "Existing Departments:\n";
$res = $conn->query("SELECT * FROM departments");
while($row = $res->fetch_assoc()) {
    echo "- [{$row['id']}] {$row['name']} ({$row['code']})\n";
    $mems = $conn->query("SELECT COUNT(*) as c FROM department_members WHERE department_id = " . $row['id']);
    $count = $mems->fetch_assoc()['c'];
    echo "  Members: $count\n";
}
?>
