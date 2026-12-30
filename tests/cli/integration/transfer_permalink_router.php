<?php
// This file is part of the GGCMS project.
// The standard language here is Americanized English.

$host = getenv('GGCMS_TEST_TRANSFER_HOST');
if (!is_string($host) || !preg_match('/\Aj99perm[0-9a-f]{10}\.test\z/', $host) || ($_SERVER['HTTP_HOST'] ?? '') !== $host) {
    http_response_code(404);
    return;
}
$root = dirname(__DIR__, 3);
require $root . '/usr/lib/ggcms/cli/system/RepoDirectories.php';
require GGCMS_DIR . 'classes/System/GlobalFunctions.php';
require GGCMS_DIR . 'classes/StandardLibraries.php';
$_SERVER['HTTPS'] = 'on';
$_SERVER['SERVER_PORT'] = 443;
$_SERVER['SERVER_NAME'] = $host;
$_SERVER['SCRIPT_URL'] = $_SERVER['REDIRECT_URL'] = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$_SERVER['SCRIPT_NAME'] = '/index.php';
$_SERVER['DOCUMENT_ROOT'] = GGCMS_DOC_ROOT;
error_reporting(0);
$handler = new Handler();
$handler->HandleRequest();
