<?php
require_once __DIR__ . '/header.php';
header('HTTP/1.1 200 OK');
$xoopsLogger->activated = false;
$sort = 1;
foreach ($_POST['tr'] as $primary_keys) {
    list($id) = explode('-', (string) $primary_keys);
    $id       = (int) $id;
    $sql = "update `" . $xoopsDB->prefix("tad_booking_section") . "` set `sort`='{$sort}' where `id`='{$id}'";
    $xoopsDB->queryF($sql) or die(_TAD_SORT_FAIL . " (" . date("Y-m-d H:i:s") . ")");
    $sort++;
}
echo _TAD_SORTED . " (" . date("Y-m-d H:i:s") . ")";;
