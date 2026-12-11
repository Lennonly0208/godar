<?php
require __DIR__ . '/koneksi.php';
header('Content-Type: text/plain');
$result = mysqli_query($koneksi, 'SHOW TABLES');
while ($row = mysqli_fetch_row($result)) {
    echo $row[0], PHP_EOL;
    $table = str_replace('`', '``', $row[0]);
    $columns = mysqli_query($koneksi, 'SHOW COLUMNS FROM `' . $table . '`');
    while ($column = mysqli_fetch_assoc($columns)) {
        echo '  ' . $column['Field'] . ' (' . $column['Type'] . ')' . PHP_EOL;
    }
}
