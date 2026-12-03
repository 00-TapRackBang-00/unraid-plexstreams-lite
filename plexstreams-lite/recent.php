<?php
include('/usr/local/emhttp/plugins/plexstreams-lite/includes/config.php');

if (empty($cfg['TOKEN']) || empty($cfg['HOST'])) {
    header('Content-Type: application/json');
    echo '[]';
    exit;
}

$host  = rtrim($cfg['HOST'], '/');
$token = $cfg['TOKEN'];
$ctx   = stream_context_create([
    'http' => ['timeout' => 10, 'ignore_errors' => true],
    'ssl'  => ['verify_peer' => false, 'verify_peer_name' => false],
]);

// ?img=/library/... returns a small poster resized by Plex
if (isset($_GET['img'])) {
    $path = $_GET['img'];
    if (strpos($path, '/library/') !== 0) { http_response_code(403); exit; }
    $img = @file_get_contents($host . '/photo/:/transcode?width=96&height=144&minSize=1&url='
        . urlencode($path) . '&X-Plex-Token=' . $token, false, $ctx);
    if (!$img) { http_response_code(404); exit; }
    header('Content-Type: image/jpeg');
    header('Cache-Control: public, max-age=86400');
    echo $img;
    exit;
}

header('Content-Type: application/json');
$xml  = @file_get_contents($host . '/library/recentlyAdded?X-Plex-Container-Start=0&X-Plex-Container-Size=150&X-Plex-Token=' . $token, false, $ctx);
$data = $xml ? @simplexml_load_string($xml) : false;
if ($data === false) { echo '[]'; exit; }

$out = [];
foreach ($data->children() as $item) {
    $a    = $item->attributes();
    $type = (string)$a['type'];
    if ($type === 'movie' || $type === 'show') {
        $key = (string)$a['ratingKey']; $title = (string)$a['title']; $thumb = (string)$a['thumb'];
    } elseif ($type === 'season') {
        $key = (string)$a['parentRatingKey']; $title = (string)$a['parentTitle'];
        $thumb = (string)$a['parentThumb'] ?: (string)$a['thumb'];
    } elseif ($type === 'episode') {
        $key = (string)$a['grandparentRatingKey']; $title = (string)$a['grandparentTitle'];
        $thumb = (string)$a['grandparentThumb'] ?: (string)$a['thumb'];
    } else {
        continue; // music, photos
    }
    if (!$thumb || isset($out[$key])) continue;
    $out[$key] = [
        'title' => $title,
        'added' => (int)$a['addedAt'],
        'thumb' => '/plugins/plexstreams-lite/recent.php?img=' . urlencode($thumb),
    ];
    if (count($out) >= 12) break;
}
echo json_encode(array_values($out));
