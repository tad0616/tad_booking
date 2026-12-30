<?php

use Xmf\Request;
use XoopsModules\Tad_booking\Tad_booking;
use XoopsModules\Tad_booking\Tad_booking_data;
use XoopsModules\Tad_booking\Tad_booking_item;
use XoopsModules\Tad_booking\Tad_booking_section;
use XoopsModules\Tad_booking\Tad_booking_week;
use XoopsModules\Tad_booking\Tools;

require_once dirname(dirname(__DIR__)) . '/mainfile.php';
if (!class_exists('XoopsModules\Tadtools\Utility')) {
    require XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}
if (!class_exists('XoopsModules\Tad_booking\Tad_booking')) {
    require XOOPS_ROOT_PATH . '/modules/tad_booking/preloads/autoloader.php';
}

header('HTTP/1.1 200 OK');
$xoopsLogger->activated = false;

$op           = Request::getString('op');
$id           = Request::getInt('id');
$files_sn     = Request::getInt('files_sn');
$item_id      = Request::getInt('item_id');
$week         = Request::getInt('week');
$pk           = Request::getInt('pk');
$value        = Request::getString('value');
$booking_date = Request::getString('booking_date');
$booking_id   = Request::getInt('booking_id');
$section_id   = Request::getInt('section_id');
$uid          = Request::getInt('uid');
$status       = Request::getInt('status');

$is_adm = !empty($_SESSION['tad_booking_adm']);

if (Tools::can_booking() || Tools::can_approve() || $is_adm) {
    // 這些操作都會異動資料，且無法帶 token，至少確認請求來自本站
    if (!empty($op) && !Tools::check_referer()) {
        die(_MD_TADBOOKING_ILLEGAL_REQUEST);
    }

    // 有帶日期的操作，必須是合法日期
    if (in_array($op, ['single_insert_booking', 'delete_booking', 'update_booking_status'], true) && !Tools::valid_date($booking_date)) {
        die(_MD_TADBOOKING_INVALID_DATE);
    }

    switch ($op) {

        case "single_insert_booking":
            single_insert_booking($booking_date, $section_id, $item_id);
            exit;

        case "delete_booking":
            delete_booking($section_id, $booking_date, $booking_id, $uid);
            header('location: ' . (Tools::check_referer() ? $_SERVER['HTTP_REFERER'] : XOOPS_URL . '/modules/tad_booking/index.php'));
            exit;

        case "update_booking_status":
            update_booking_status($item_id, $booking_date, $booking_id, $section_id, $status);
            exit;

        case "tad_booking_update_content":
            // 只有預約者本人或管理員可以修改預約內容
            $booking = Tad_booking::get(['id' => $pk]);
            if (empty($booking) || (!$is_adm && (int) $booking['uid'] !== now_uid())) {
                die(_MD_TADBOOKING_NO_PERMISSION);
            }
            Tad_booking::update(['id' => $pk], ['content' => $value]);
            die(htmlspecialchars($value, ENT_QUOTES, 'UTF-8'));

        case "tad_booking_section_update_title":
            if (!$is_adm) {
                die(_MD_TADBOOKING_NO_PERMISSION);
            }
            Tad_booking_section::update(['id' => $pk], ['title' => $value]);
            die(htmlspecialchars($value, ENT_QUOTES, 'UTF-8'));

        case 'change_section_enable':
            if (!$is_adm) {
                die(_MD_TADBOOKING_NO_PERMISSION);
            }
            $new_pic = change_section_enable($section_id, $week);
            die($new_pic);

        case 'section_sort_save':
            if (!$is_adm) {
                die(_MD_TADBOOKING_NO_PERMISSION);
            }
            $sort = 1;
            foreach (Request::getArray('tr', [], 'POST') as $id) {
                Tad_booking_section::update(['id' => (int) $id], ['sort' => $sort]);
                $sort++;
            }
            die(_TAD_SORTED . "(" . date("Y-m-d H:i:s") . ")");
    }
}

// 取得目前登入者 uid
function now_uid()
{
    global $xoopsUser;
    return ($xoopsUser && \is_object($xoopsUser)) ? (int) $xoopsUser->uid() : 0;
}

// 審核通過
function update_booking_status($item_id, $booking_date, $booking_id, $section_id, $status)
{

    $item    = Tad_booking_item::get(['id' => $item_id]);
    $section = Tad_booking_section::get(['id' => $section_id]);
    $booking = Tad_booking::get(['id' => $booking_id]);
    if (in_array($item_id, Tools::can_approve()) || !empty($_SESSION['tad_booking_adm'])) {
        // 條件加上 item_id，避免審核者藉由竄改參數審核其他項目的預約
        Tad_booking_data::update(['booking_id' => $booking_id, 'booking_date' => $booking_date, 'section_id' => $section_id, 'item_id' => $item_id], ['status' => $status ? 1 : 0, 'approver' => $_SESSION['now_user']['uid'], 'pass_date' => date('Y-m-d')]);

        $status_text  = $status ? _MD_TADBOOKING_APPROVE . _MD_TADBOOKING_PASS : _MD_TADBOOKING_APPROVE . _MD_TADBOOKING_DENY;
        $mail_title   = sprintf(_MD_TADBOOKING_APPROVE_TITLE, $booking['info']['name'], $item['title']);
        $mail_content = sprintf(_MD_TADBOOKING_APPROVE_CONTENT, $booking['info']['name'], $booking['booking_time'], $item['title'], $item['title'], $booking_date, $section['title'], $status_text, $item_id);
        if ($booking['info']['email']) {
            Tools::send_now($booking['info']['email'], $mail_title, $mail_content);
        }

        foreach ($item['info'] as $key => $approval) {
            if ($approval['email']) {
                Tools::send_now($approval['email'], $mail_title, $mail_content);
            }
        }
    }

    die('1');
}

function single_insert_booking($booking_date, $section_id, $item_id)
{
    global $xoopsModuleConfig;

    // die('抱歉，測試中');
    // 可預約範圍由伺服器端計算，不信任前端傳來的期限
    $max_date = Tools::end_date($xoopsModuleConfig['max_booking_week']);
    if (empty($_SESSION['tad_booking_adm']) && ($booking_date < date('Y-m-d') || $booking_date > $max_date)) {
        die(_MD_TADBOOKING_NON_RESERVABLE_DATE);
    }

    // 確認時段確實屬於該項目
    $section = Tad_booking_section::get(['id' => $section_id], ['week_arr']);
    if (empty($section) || (int) $section['item_id'] !== (int) $item_id) {
        die(_MD_TADBOOKING_NO_PERMISSION);
    }

    // 時段當天必須開放，星期由日期推算，不信任前端傳來的值
    $week = (int) date('w', strtotime($booking_date));
    if (!in_array($week, $section['week_arr'])) {
        die(_MD_TADBOOKING_NON_RESERVABLE_DATE);
    }

    // 項目不可借，或不在啟用期間內，一律不可預約（含管理員）
    $item = Tad_booking_item::get(['id' => $item_id]);
    if (!Tad_booking_item::is_open_on($item, $booking_date)) {
        die(_MD_TADBOOKING_NON_RESERVABLE_DATE);
    }

    $booking_id = Tad_booking::store(['start_date' => $booking_date, 'end_date' => $booking_date, 'content' => _MD_TADBOOKING_PERSONAL_BOOKING]);

    Tad_booking_week::store(['booking_id' => $booking_id, 'section_id' => $section_id, 'week' => $week, 'start_date' => $booking_date, 'end_date' => $booking_date]);
    $status    = empty($item['approval']) ? 1 : 0;
    $pass_date = empty($item['approval']) ? date('Y-m-d') : '0000-00-00';
    $waiting   = Tad_booking_data::max_waiting($section_id, $booking_date);
    Tad_booking_data::store(['booking_id' => $booking_id, 'booking_date' => $booking_date, 'item_id' => $item_id, 'section_id' => $section_id, 'waiting' => $waiting, 'status' => $status, 'pass_date' => $pass_date]);
    // 找出這段期間的所有預約
    list($booking_arr, $ok_booking) = Tools::booking_arr($booking_date, $booking_date, $section_id);

    $booking_id = (int) $booking_id;
    $icon       = Tools::delete_booking_icon($item_id, $booking_date, $section_id, $booking_arr) . "<div style='font-size:0.9rem'><a href='#' class='editable' data-name='content' data-type='text' data-pk='$booking_id' data-params=\"{op: 'tad_booking_update_content'}\">" . _MD_TADBOOKING_PERSONAL_BOOKING . "</a></div>";
    die($icon);
}

//改變啟用狀態
function change_section_enable($section_id = "", $week = "")
{
    $section = Tad_booking_section::get(['id' => $section_id], ['week_arr']);
    if (in_array($week, $section['week_arr'])) {
        $new_week = implode(',', array_values(array_diff($section['week_arr'], [$week])));
        $new_pic  = "images/no.gif";
    } else {
        $section['week_arr'][] = $week;
        sort($section['week_arr']);
        $new_week = implode(',', $section['week_arr']);
        $new_pic  = "images/yes.gif";
    }

    Tad_booking_section::update(['id' => $section_id], ['week' => $new_week]);

    return $new_pic;
}

function delete_booking($section_id, $booking_date, $booking_id, $uid)
{
    if (!$section_id || !$booking_date || !$booking_id) {
        return;
    }

    // 權限檢查：預約者本人、該項目審核者或管理員才能刪除
    $booking = Tad_booking::get(['id' => $booking_id]);
    $data    = Tad_booking_data::get(['booking_id' => $booking_id, 'booking_date' => $booking_date, 'section_id' => $section_id]);
    if (empty($booking) || empty($data)) {
        return;
    }
    $is_owner    = (int) $booking['uid'] === now_uid();
    $is_approver = in_array($data['item_id'], Tools::can_approve());
    if (!$is_owner && !$is_approver && empty($_SESSION['tad_booking_adm'])) {
        die(_MD_TADBOOKING_NO_PERMISSION);
    }

    // 取得該日期時段的預訂
    list($booking_arr, $ok_booking) = Tools::booking_arr($booking_date, $booking_date, $section_id);

    // 刪除預訂記錄
    Tad_booking_data::destroy($booking_date, $section_id, $booking_id);
    Tad_booking_week::destroy($section_id, $booking_id, $booking_date, $booking_date);
    Tad_booking::destroy($booking_id, $booking_date);

    $del_waiting = (int) $data['waiting'];

    // 後面的候補順位往前遞補
    if (!empty($booking_arr[$booking_date][$section_id])) {
        foreach ($booking_arr[$booking_date][$section_id] as $other) {
            if ($other['waiting'] > $del_waiting) {
                Tad_booking_data::update(['booking_id' => $other['booking_id'], 'booking_date' => $booking_date, 'section_id' => $section_id], ['waiting' => $other['waiting'] - 1]);
            }
        }
    }
}
