<?php
header('Content-Type: application/json');

$plgDir  = '/boot/config/plugins/plexstreams-lite';
$cfgFile = "$plgDir/plexstreams-lite.cfg";

$action    = $_POST['action']  ?? 'save';
$newHost   = rtrim(trim($_POST['HOST']   ?? ''), '/');
$newToken  = trim($_POST['TOKEN']  ?? '');
$newLayout = in_array($_POST['LAYOUT'] ?? 'poster', ['poster', 'simple']) ? $_POST['LAYOUT'] : 'poster';
$newRecent = ($_POST['RECENT'] ?? '1') === '0' ? '0' : '1';

if ($action === 'test') {
    if ($newHost && $newToken) {
        $ctx = stream_context_create([
            'http' => ['timeout' => 5, 'method' => 'GET', 'ignore_errors' => true],
            'ssl'  => ['verify_peer' => false, 'verify_peer_name' => false],
        ]);
        $resp = @file_get_contents("$newHost/status/sessions?X-Plex-Token=$newToken", false, $ctx);
        if ($resp !== false && ($xml = @simplexml_load_string($resp)) !== false) {
            $count = count($xml->Video) + count($xml->Track);
            echo json_encode(['ok' => true, 'message' => "Connected successfully — $count active stream(s)."]);
        } else {
            echo json_encode(['ok' => false, 'message' => 'Connection failed. Check the URL and token.']);
        }
    } else {
        echo json_encode(['ok' => false, 'message' => 'Enter both fields before testing.']);
    }
} else {
    if ($newHost && $newToken) {
        file_put_contents($cfgFile, "HOST=$newHost\nTOKEN=$newToken\nLAYOUT=$newLayout\nRECENT=$newRecent\n");
        echo json_encode(['ok' => true, 'message' => 'Settings saved. Dashboard will refresh on next poll.']);
    } else {
        echo json_encode(['ok' => false, 'message' => 'Both fields are required.']);
    }
}
