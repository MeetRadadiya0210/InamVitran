<?php
$files = [
    __DIR__ . '/../admin/manage_volunteers.php',
    __DIR__ . '/../center/distributed_volunteers.php',
    __DIR__ . '/../center/form_filling_volunteers.php'
];

foreach ($files as $file) {
    if (file_exists($file)) {
        $content = file_get_contents($file);
        $content = str_replace('action=delete', 'action=remove', $content);
        $content = str_replace('action=create', 'action=add_new', $content);
        $content = str_replace('action=update', 'action=modify', $content);
        file_put_contents($file, $content);
        echo "Updated $file\n";
    }
}
