<?php

use XoopsModules\Tadtools\EasyResponsiveTabs;
use XoopsModules\Tadtools\MColorPicker;
use XoopsModules\Tadtools\Utility;

if (!class_exists('XoopsModules\Tadtools\Utility')) {
    require XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
}

use XoopsModules\Tad_booking\Tad_booking_cate;
use XoopsModules\Tad_booking\Tad_booking_data;

if (!class_exists('XoopsModules\Tad_booking\Tad_booking_cate')) {
    require XOOPS_ROOT_PATH . '/modules/tad_booking/preloads/autoloader.php';
}

//區塊主函式 (tad_booking_today)
function tad_booking_today($options)
{

    $options[3]     = $options[3] ? $options[3] : '#FFFFFF';
    $options[4]     = $options[4] ? $options[4] : '#ececec';
    $options[5]     = $options[5] ? $options[5] : '#2d5a1e';
    $options[6]     = $options[6] ? $options[6] : '#2d5a1e';
    $block['today'] = date('Y-m-d');
    $block['type']  = $options[0] ? $options[0] : 'default';

    if (!empty($options[2])) {
        $block['only_one'] = true;
        if (!isset($_SESSION['tad_booking_cate'])) {
            $_SESSION['tad_booking_cate'] = $block['cate_arr'] = Tad_booking_cate::get_all(['enable' => 1, 'id' => $options[2]], ['items_sections'], ['title', 'id']);
        } else {
            $block['cate_arr'] = $_SESSION['tad_booking_cate'];
        }
    } else {
        $block['only_one'] = false;
        if (!isset($_SESSION['tad_booking_cate_arr'])) {
            $_SESSION['tad_booking_cate_arr'] = $block['cate_arr'] = Tad_booking_cate::get_all(['enable' => 1], ['items_sections'], ['title', 'id'], ['sort' => 'ASC'], 'id');
        } else {
            $block['cate_arr'] = $_SESSION['tad_booking_cate_arr'];
        }
    }

    $booking_data_arr = Tad_booking_data::get_all(['booking_date' => $block['today']], ['who'], [], ['section_id' => 'ASC', 'waiting' => 'ASC']);
    foreach ($booking_data_arr as $key => $booking_data) {
        $block['booking_data_arr'][$booking_data['section_id']][$booking_data['waiting']] = $booking_data;
    }

    $randStr         = Utility::randStr();
    $responsive_tabs = new EasyResponsiveTabs('#todayBookingTab' . $randStr, $options[0], $options[3], $options[4], $options[5], $options[6]);
    $responsive_tabs->render();

    $block['randStr']   = $randStr;
    $block['w']         = date('w', strtotime($block['today']));
    $block['font_size'] = $options[1] ? $options[1] : '0.8';
    Utility::test($block, 'booking_data_arr', 'dd');
    return $block;
}

//區塊編輯函式 (tad_booking_today_edit)
function tad_booking_today_edit($options)
{

    $MColorPicker = new MColorPicker('.color-picker');
    $MColorPicker->render('bootstrap');
    //$options[0] : "選單呈現類型"預設值
    $selected_0_0 = ($options[0] == 'accordion') ? 'selected' : '';
    $selected_0_1 = ($options[0] == 'default') ? 'selected' : '';
    $selected_0_2 = ($options[0] == 'vertical') ? 'selected' : '';
    $options[1]   = $options[1] ? $options[1] : '0.8';
    $cate_arr     = Tad_booking_cate::get_all(['enable' => 1], [], ['title', 'id'], ['sort' => 'ASC'], 'id');
    $selected     = empty($options[2]) ? 'selected="selected"' : '';
    $cate_menu    = '<option value="" ' . $selected . '>' . _MB_TADBOOKING_ALL_CATE . '</option>';
    foreach ($cate_arr as $key => $cate) {
        $selected = $options[2] == $cate['id'] ? 'selected="selected"' : '';
        $cate_menu .= "<option value='{$cate['id']}' $selected>{$cate['title']}</option>";
    }
    $options[3] = $options[3] ? $options[3] : '#FFFFFF';
    $options[4] = $options[4] ? $options[4] : '#ececec';
    $options[5] = $options[5] ? $options[5] : '#2d5a1e';
    $options[6] = $options[6] ? $options[6] : '#2d5a1e';
    $form       = "
    <ol class='my-form'>

        <!--選單呈現類型-->
        <li class='my-row'>
            <label class='my-label'>" . _MB_TADBOOKING_TAB_TYPE . "</lable>
            <div class='my-content'>
                <select name='options[0]' class='my-input'>
                    <option value='accordion' $selected_0_0>" . _MB_TADBOOKING_ACCORDION . "</option>
                    <option value='default' $selected_0_1>" . _MB_TADBOOKING_DEFAULT . "</option>
                    <option value='vertical' $selected_0_2>" . _MB_TADBOOKING_VERTICAL . "</option>
                </select>
            </div>
        </li>
        <li class='my-row'>
            <label class='my-label'>" . _MB_TADBOOKING_FONT_SIZE . "</lable>
            <div class='my-content'>
                <input type='text' name='options[1]' class='my-input' value='{$options[1]}'> rem
            </div>
        </li>
        <li class='my-row'>
            <label class='my-label'>" . _MB_TADBOOKING_CATE . "</lable>
            <div class='my-content'>
                <select name='options[2]' class='my-input'>
                    $cate_menu
                </select>
            </div>
        </li>
        <li class='my-row'>
            <label class='my-label'>" . _MB_TADBOOKING_ACTIVE_BG . "</lable>
            <div class='my-content'>
                <div class='input-group'>
                    <input type='text' class='my-input color-picker' data-hex='true' name='options[3]' value='{$options[3]}' size=6>
                </div>
            </div>
        </li>
        <li class='my-row'>
            <label class='my-label'>" . _MB_TADBOOKING_INACTIVE_BG . "</lable>
            <div class='my-content'>
                <div class='input-group'>
                    <input type='text' class='my-input color-picker' data-hex='true' name='options[4]' value='{$options[4]}' size=6>
                </div>
            </div>
        </li>
        <li class='my-row'>
            <label class='my-label'>" . _MB_TADBOOKING_ACTIVE_BORDER_COLOR . "</lable>
            <div class='my-content'>
                <div class='input-group'>
                    <input type='text' class='my-input color-picker' data-hex='true' name='options[5]' value='{$options[5]}' size=8>
                </div>
            </div>
        </li>
        <li class='my-row'>
            <label class='my-label'>" . _MB_TADBOOKING_ACTIVE_CONTENT_BORDER_COLOR . "</lable>
            <div class='my-content'>
                <div class='input-group'>
                    <input type='text' class='my-input color-picker' data-hex='true' name='options[6]' value='{$options[6]}' size=8>
                </div>
            </div>
        </li>
    </ol>
    ";
    return $form;
}
