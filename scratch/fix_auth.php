<?php
$admin_files = glob(__DIR__ . '/../admin/ajax/*.php');
foreach ($admin_files as $file) {
    $content = file_get_contents($file);
    $content = preg_replace('/if \(session_status\(\) === PHP_SESSION_NONE\).*?exit;\s*\}/s', "checkAuth(['admin']);\n\nheader('Content-Type: application/json');", $content);
    file_put_contents($file, $content);
}

$center_files = glob(__DIR__ . '/../center/ajax/*.php');
foreach ($center_files as $file) {
    $content = file_get_contents($file);
    $content = preg_replace('/if \(session_status\(\) === PHP_SESSION_NONE\).*?exit;\s*\}/s', "checkAuth(['center']);\n\nheader('Content-Type: application/json');", $content);
    file_put_contents($file, $content);
}

// Fix api files
$api_files = [
    __DIR__ . '/../api/export_distribution.php',
    __DIR__ . '/../api/export_forms.php',
    __DIR__ . '/../api/update_form_status.php'
];
foreach ($api_files as $file) {
    if (!file_exists($file)) continue;
    $content = file_get_contents($file);
    $content = preg_replace('/session_start\(\);\s*require_once/s', 'require_once', $content);
    $content = preg_replace('/if \(!isset\(\$_SESSION\[\'role\'\].*?die\("Unauthorized"\);\s*\}/s', "require_once '../includes/auth.php';\ncheckAuth(['admin', 'center']);", $content);
    // update_form_status.php format
    $content = preg_replace('/if \(session_status\(\) === PHP_SESSION_NONE\) session_start\(\);\s*if \(!isset\(\$_SESSION\[\'role\'\].*?exit;\s*\}/s', "checkAuth(['admin', 'center']);", $content);
    file_put_contents($file, $content);
}
echo "Done";
