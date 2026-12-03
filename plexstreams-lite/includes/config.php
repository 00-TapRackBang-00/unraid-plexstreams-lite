<?php
$cfgFile = '/boot/config/plugins/plexstreams-lite/plexstreams-lite.cfg';
$cfg = file_exists($cfgFile) ? (parse_ini_file($cfgFile) ?: []) : [];
$cfg = array_merge(['HOST' => '', 'TOKEN' => '', 'LAYOUT' => 'poster', 'RECENT' => '1'], $cfg);
