<?php
include('/usr/local/emhttp/plugins/plexstreams-lite/includes/config.php');
require_once __DIR__ . '/includes/image.php';

$path = $_GET['path'] ?? '';

if (empty($path) || empty($cfg['TOKEN']) || empty($cfg['HOST'])) {
    http_response_code(404);
    exit;
}

// Only allow paths starting with /library/ to prevent open proxy abuse
if (strpos($path, '/library/') !== 0) {
    http_response_code(403);
    exit;
}

$url = rtrim($cfg['HOST'], '/') . $path . '?X-Plex-Token=' . $cfg['TOKEN'];

$ctx = stream_context_create([
    'http' => ['timeout' => 10, 'method' => 'GET', 'ignore_errors' => true],
    'ssl'  => ['verify_peer' => false, 'verify_peer_name' => false],
]);

$img = @file_get_contents($url, false, $ctx, 0, PSL_MAX_IMAGE_BYTES + 1);

if ($img === false || empty($img)) {
    http_response_code(404);
    exit;
}

psl_send_image($img, 3600);
