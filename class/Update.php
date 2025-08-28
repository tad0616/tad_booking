<?php
namespace XoopsModules\Tad_booking;

/**
 * Class Update
 */
class Update
{
    public static function add_files_center_index()
    {
        global $xoopsDB;

        $table = $xoopsDB->prefix('tad_booking_files_center');

        // 1. 檢查欄位長度
        $sql = "SELECT CHARACTER_MAXIMUM_LENGTH
            FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = '{$table}'
            AND COLUMN_NAME = 'col_name'";
        $result       = $xoopsDB->queryF($sql);
        list($length) = $xoopsDB->fetchRow($result);

        if ($length > 100) {
            $alter = "ALTER TABLE `{$table}`
                CHANGE `col_name` `col_name` VARCHAR(100)
                NOT NULL DEFAULT ''
                COMMENT '欄位名稱' AFTER `files_sn`";
            if (!$xoopsDB->queryF($alter)) {
                return false;
            }
        }

        // 2. 檢查索引是否存在
        $sql    = "SHOW INDEX FROM `{$table}` WHERE Key_name = 'col_name_col_sn'";
        $result = $xoopsDB->queryF($sql);
        if ($xoopsDB->getRowsNum($result) == 0) {
            $alter = "ALTER TABLE `{$table}`
                ADD INDEX `col_name_col_sn` (`col_name`, `col_sn`)";
            if (!$xoopsDB->queryF($alter)) {
                return false;
            }
        }
        return true;
    }
    /*
public static function chk_1()
{
global $xoopsDB;
$sql = 'SELECT count(`tag`) FROM ' . $xoopsDB->prefix('tad_booking_files_center');
$result = $xoopsDB->query($sql);
if (empty($result)) {
return true;
}

return false;
}

public static function go_1()
{
global $xoopsDB;
$sql = 'ALTER TABLE ' . $xoopsDB->prefix('tad_booking_files_center') . "
ADD `upload_date` DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00' COMMENT '上傳時間',
ADD `uid` MEDIUMINT(8) UNSIGNED NOT NULL DEFAULT 0 COMMENT '上傳者',
ADD `tag` VARCHAR(255) NOT NULL DEFAULT '' COMMENT '註記'
";
$xoopsDB->queryF($sql) or redirect_header(XOOPS_URL . '/modules/system/admin.php?fct=modulesadmin', 30, $xoopsDB->error());
}
 */

}
