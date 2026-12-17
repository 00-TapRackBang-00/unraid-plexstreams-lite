<?php
// Poster responses also need to be safe when opened directly in the webGui origin.
const PSL_MAX_IMAGE_BYTES = 8 * 1024 * 1024;

function psl_send_image($image, $maxAge) {
    if (!is_string($image) || strlen($image) > PSL_MAX_IMAGE_BYTES) {
        http_response_code(415);
        exit;
    }
    $info = @getimagesizefromstring($image);
    $types = [
        IMAGETYPE_JPEG => 'image/jpeg',
        IMAGETYPE_PNG  => 'image/png',
        IMAGETYPE_GIF  => 'image/gif',
        IMAGETYPE_WEBP => 'image/webp',
    ];
    if (!$info || !isset($types[$info[2]]) || $info[0] < 1 || $info[1] < 1 ||
        $info[0] > 8192 || $info[1] > 8192 || $info[0] * $info[1] > 40000000) {
        http_response_code(415);
        exit;
    }
    // Never forward a remote Content-Type, especially HTML or SVG. These headers
    // also prevent active content if a malformed image is opened as a document.
    header('Content-Type: ' . $types[$info[2]]);
    header('X-Content-Type-Options: nosniff');
    header("Content-Security-Policy: sandbox; default-src 'none'");
    header('Cache-Control: private, max-age=' . (int)$maxAge);
    echo $image;
}
