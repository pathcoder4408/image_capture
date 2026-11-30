<?php
require_once(__DIR__ . '/../../globals.php');
use OpenEMR\Common\Acl\AclMain;
use OpenEMR\Common\Forms\EncounterFormAccess;
use OpenEMR\Common\Session\PatientSessionUtil;
use OpenEMR\Core\OEGlobalsBag;
$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$file = $_GET['file'] ?? '';
$pid = (int)PatientSessionUtil::getPid();
if (!$id || $id < 1 || $pid < 1 || !is_string($file) || !AclMain::aclCheckCore('encounters', 'notes')) {
    http_response_code(403); exit;
}
EncounterFormAccess::assertFormBelongsToSessionPatient($id, 'image_capture', $pid);
$owner = EncounterFormAccess::fetchFormOwner($id, 'image_capture');
if (!$owner || $owner['pid'] !== $pid || !preg_match('/^' . preg_quote((string)$owner['encounter'], '/') . '_' . $id . '_[0-9]+\.jpg$/D', $file)) {
    http_response_code(404); exit;
}
$dir = realpath(OEGlobalsBag::getInstance()->get('OE_SITE_DIR') . '/documents/' . $pid . '/encounters');
$path = $dir ? realpath($dir . '/' . $file) : false;
if (!$path || dirname($path) !== $dir || !is_file($path) || !is_readable($path)) {
    http_response_code(404); exit;
}
header('Content-Type: image/jpeg');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store');
readfile($path);
