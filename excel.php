<?php
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Xmf\Request;
use XoopsModules\Tad_booking\Tad_booking_export;
use XoopsModules\Tad_booking\Tools;
/*-----------引入檔案區--------------*/
require_once __DIR__ . '/header.php';

// 可預約者、審核者及管理員才能匯出，實際可匯出的資料範圍由 Tad_booking_export::get_rows() 限制
if (empty($_SESSION['tad_booking_adm']) && !Tools::can_booking() && !Tools::can_approve()) {
    redirect_header('index.php', 3, _MD_TADBOOKING_EXPORT_NO_PERMISSION);
}

/*-----------變數過濾----------*/
$item_id    = Request::getInt('item_id');
$start_date = Request::getString('start_date');
$end_date   = Request::getString('end_date');

$back = (!empty($_SESSION['tad_booking_adm']) || Tools::can_booking()) ? 'list.php' : 'approval.php';
if (!Tools::valid_date($start_date) || !Tools::valid_date($end_date)) {
    redirect_header($back, 3, _MD_TADBOOKING_INVALID_DATE);
}
$back .= "?item_id={$item_id}&start_date={$start_date}&end_date={$end_date}";
if ($start_date > $end_date) {
    redirect_header($back, 3, _MD_TADBOOKING_EXPORT_DATE_ERROR);
}

// PhpSpreadsheet 由 tad_base 模組提供
$autoload = XOOPS_ROOT_PATH . '/modules/tad_base/vendor/autoload.php';
if (!is_file($autoload)) {
    redirect_header($back, 3, _MD_TADBOOKING_NEED_TAD_BASE);
}
require_once $autoload;

/*-----------產生檔案----------*/
$rows = Tad_booking_export::get_rows($start_date, $end_date, $item_id);
if (empty($rows)) {
    redirect_header($back, 3, _MD_TADBOOKING_EMPTY_BOOKING);
}

$item_title  = $item_id ? $rows[0]['item'] : _MD_TADBOOKING_ALL_ITEMS;
$title       = sprintf(_MD_TADBOOKING_EXPORT_TITLE, $item_title, str_replace('-', '', $start_date), str_replace('-', '', $end_date));
$spreadsheet = Tad_booking_export::build($title, $rows);

// 檔名不得含有 Windows 不允許的字元
$filename = preg_replace('/[\\\\\/:*?"<>|\x00-\x1F\x7F]/u', '_', $title) . '.xlsx';

$writer = new Xlsx($spreadsheet);
$writer->setIncludeCharts(true);

// 清除先前的輸出，避免檔案損毀
while (ob_get_level() > 0) {
    ob_end_clean();
}
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="booking_' . $start_date . '_' . $end_date . '.xlsx"; filename*=UTF-8\'\'' . rawurlencode($filename));
header('Cache-Control: private, max-age=0, must-revalidate');
header('X-Content-Type-Options: nosniff');
$writer->save('php://output');
exit;
