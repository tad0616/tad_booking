<?php
namespace XoopsModules\Tad_booking;

use PhpOffice\PhpSpreadsheet\Calculation\Calculation;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\Chart\Chart;
use PhpOffice\PhpSpreadsheet\Chart\DataSeries;
use PhpOffice\PhpSpreadsheet\Chart\DataSeriesValues;
use PhpOffice\PhpSpreadsheet\Chart\PlotArea;
use PhpOffice\PhpSpreadsheet\Chart\Title;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Conditional;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use XoopsModules\Tadtools\Utility;

defined('XOOPS_ROOT_PATH') || exit('Restricted access');

/**
 * 將預約清單匯出成 xlsx（PhpSpreadsheet 由 tad_base 模組提供，呼叫前需先載入）
 */
class Tad_booking_export
{
    const FONT      = 'Microsoft JhengHei';
    const FIRST_ROW = 4; // 清單第一筆資料所在列

    // 取得目前使用者可匯出的預約（未經 HTML 跳脫的原始資料）
    // 管理員可匯出全部；審核者可匯出負責的項目；其他人只能匯出自己的預約
    public static function get_rows($start_date, $end_date, $item_id = 0)
    {
        global $xoopsDB;

        if (!Tools::valid_date($start_date) || !Tools::valid_date($end_date)) {
            return [];
        }

        $and = '';
        if (!empty($item_id)) {
            $and .= " AND a.`item_id` = '" . (int) $item_id . "'";
        }

        if (empty($_SESSION['tad_booking_adm'])) {
            $uid   = (int) ($_SESSION['now_user']['uid'] ?? 0);
            $scope = $uid ? "b.`uid` = '{$uid}'" : '0';

            $approve_items = array_map('intval', Tools::can_approve());
            if ($approve_items) {
                $scope .= ' OR a.`item_id` IN(' . implode(',', $approve_items) . ')';
            }
            $and .= " AND ({$scope})";
        }

        $sql = "SELECT a.`item_id`, a.`booking_date`, a.`waiting`, a.`status`, b.`uid`, b.`content`, b.`info`, c.`title` AS `item_title`, d.`title` AS `section_title`
        FROM `" . $xoopsDB->prefix('tad_booking_data') . "` AS a
        JOIN `" . $xoopsDB->prefix('tad_booking') . "` AS b ON a.`booking_id` = b.`id`
        LEFT JOIN `" . $xoopsDB->prefix('tad_booking_item') . "` AS c ON a.`item_id` = c.`id`
        LEFT JOIN `" . $xoopsDB->prefix('tad_booking_section') . "` AS d ON a.`section_id` = d.`id`
        WHERE a.`booking_date` BETWEEN '" . $xoopsDB->escape($start_date) . "' AND '" . $xoopsDB->escape($end_date) . "' {$and}
        ORDER BY a.`booking_date` DESC, c.`sort`, a.`item_id`, d.`sort`, a.`section_id`, a.`waiting`";
        $result = $xoopsDB->query($sql) or Utility::web_error($sql);

        $rows = [];
        while ($data = $xoopsDB->fetchArray($result)) {
            $info = json_decode((string) $data['info'], true);
            $name = is_array($info) ? (string) ($info['name'] ?? '') : '';
            $week = constant('_MD_TADBOOKING_W' . date('w', strtotime($data['booking_date'])));

            $rows[] = [
                'item'    => (string) ($data['item_title'] ?? '') !== '' ? $data['item_title'] : '#' . $data['item_id'],
                'name'    => $name !== '' ? $name : \XoopsUser::getUnameFromId((int) $data['uid']),
                'date'    => $data['booking_date'],
                'time'    => sprintf(_MD_TADBOOKING_EXPORT_DATE_SECTION, $data['booking_date'], $week, (string) $data['section_title']),
                'waiting' => (int) $data['waiting'],
                'content' => (string) $data['content'],
                'pass'    => $data['status'] === '1',
            ];
        }
        return $rows;
    }

    // 產生活頁簿：第一頁為預約清單，第二頁為統計摘要
    public static function build($title, $rows)
    {
        $spreadsheet = new Spreadsheet();
        $list        = $spreadsheet->getActiveSheet();
        $list->setTitle(_MD_TADBOOKING_EXPORT_SHEET_LIST);
        self::list_sheet($list, $title, $rows);

        $stat = $spreadsheet->createSheet();
        $stat->setTitle(_MD_TADBOOKING_EXPORT_SHEET_STAT);
        self::stat_sheet($stat, $rows);

        $spreadsheet->setActiveSheetIndex(0);
        return $spreadsheet;
    }

    // 預約清單工作表
    private static function list_sheet(Worksheet $sheet, $title, $rows)
    {
        $first = self::FIRST_ROW;
        $last  = $first + count($rows) - 1;
        $total = $last + 1;

        foreach (['A' => 38, 'B' => 14, 'C' => 28, 'D' => 10, 'E' => 16, 'F' => 14, 'G' => 20] as $col => $width) {
            $sheet->getColumnDimension($col)->setWidth($width);
        }

        self::title($sheet, 'A1:G1', $title);
        $sheet->getRowDimension(2)->setRowHeight(8.1);

        $sheet->fromArray([
            _MD_TADBOOKING_EXPORT_ITEM,
            _MD_TADBOOKING_UID,
            _MD_TADBOOKING_BOOKING_DATE,
            _MD_TADBOOKING_DATA_WAITING,
            _MD_TADBOOKING_CONTENT,
            _MD_TADBOOKING_EXPORT_STATUS,
            _MD_TADBOOKING_EXPORT_NOTE,
        ], null, 'A3');
        $sheet->getStyle('A3:G3')->applyFromArray(self::head_style());
        $sheet->getRowDimension(3)->setRowHeight(27.95);

        // 使用者輸入的內容一律以字串寫入，避免被當成公式執行
        foreach ($rows as $i => $data) {
            $row = $first + $i;
            $sheet->setCellValueExplicit("A{$row}", $data['item'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("B{$row}", $data['name'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("C{$row}", $data['time'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D{$row}", $data['waiting'], DataType::TYPE_NUMERIC);
            $sheet->setCellValueExplicit("E{$row}", $data['content'], DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("F{$row}", $data['pass'] ? _YES : _NO, DataType::TYPE_STRING);
            $sheet->getRowDimension($row)->setRowHeight(24);
        }
        self::zebra($sheet, 'A', 'G', $first, $last, ['A', 'C', 'G']);

        // 核准與否的底色
        $sheet->getStyle("F{$first}:F{$last}")->setConditionalStyles([
            self::status_color(_YES, 'FF1E8449', 'FFD4EFDF'),
            self::status_color(_NO, 'FFB03A2E', 'FFFADBD8'),
        ]);

        // 下拉選單：核准狀態只能選是或否，預約理由可自行輸入
        $sheet->setDataValidation("E{$first}:E{$last}", self::select(_MD_TADBOOKING_PERSONAL_BOOKING . ',' . _MD_TADBOOKING_EXPORT_CONTENT_OPTIONS));
        $sheet->setDataValidation("F{$first}:F{$last}", self::select(_YES . ',' . _NO)->setShowErrorMessage(true)->setError(_MD_TADBOOKING_EXPORT_STATUS_ERROR));

        // 統計列
        $status = "F{$first}:F{$last}";
        $sheet->setCellValue("A{$total}", _MD_TADBOOKING_EXPORT_TOTAL);
        $sheet->setCellValue("B{$total}", "=COUNTA(A{$first}:A{$last})");
        $sheet->setCellValue("E{$total}", _MD_TADBOOKING_EXPORT_PASS_TOTAL);
        $sheet->setCellValue("F{$total}", '=COUNTIF(' . $status . ',"' . _YES . '")&" / "&COUNTIF(' . $status . ',"' . _NO . '")');
        $sheet->getStyle("A{$total}:G{$total}")->applyFromArray([
            'font'      => self::font(10.5, 'FF212F3C', true),
            'fill'      => self::fill('FFEBF2F7'),
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders'   => [
                'allBorders' => self::border(Border::BORDER_THIN, 'FFD5DBDB'),
                'top'        => self::border(Border::BORDER_MEDIUM, 'FF2C3E50'),
                'bottom'     => self::border(Border::BORDER_MEDIUM, 'FF2C3E50'),
            ],
        ]);
        foreach (['A', 'E'] as $col) {
            $sheet->getStyle("{$col}{$total}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }
        $sheet->getStyle("B{$total}")->getNumberFormat()->setFormatCode(_MD_TADBOOKING_EXPORT_COUNT_FORMAT);
        $sheet->getRowDimension($total)->setRowHeight(26.1);

        // 標題列的篩選按鈕（不含統計列）與凍結窗格
        $sheet->setAutoFilter("A3:G{$last}");
        $sheet->freezePane("A{$first}");
        self::print_setup($sheet);
        $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(3, 3);
        $sheet->setSelectedCells("A{$first}");
    }

    // 統計摘要工作表，數字皆為公式，清單修改後會自動重算
    private static function stat_sheet(Worksheet $sheet, $rows)
    {
        $first  = self::FIRST_ROW;
        $last   = $first + count($rows) - 1;
        $list   = "'" . _MD_TADBOOKING_EXPORT_SHEET_LIST . "'!";
        $status = "{$list}\$F\${$first}:\$F\${$last}";

        $sheet->getColumnDimension('A')->setWidth(20);
        foreach (['B', 'C', 'D', 'E'] as $col) {
            $sheet->getColumnDimension($col)->setWidth(16);
        }

        self::title($sheet, 'A1:E1', _MD_TADBOOKING_EXPORT_STAT_TITLE);

        $sheet->fromArray([_MD_TADBOOKING_EXPORT_STAT_TOTAL, _MD_TADBOOKING_EXPORT_STAT_PASS, _MD_TADBOOKING_EXPORT_STAT_DENY, _MD_TADBOOKING_EXPORT_STAT_RATE], null, 'A3');
        $sheet->getStyle('A3:D3')->applyFromArray(self::head_style('FF34495E', Border::BORDER_THIN, 'FFD5DBDB'));
        $sheet->getRowDimension(3)->setRowHeight(24);

        $sheet->setCellValue('A4', "=COUNTA({$list}\$A\${$first}:\$A\${$last})");
        $sheet->setCellValue('B4', "=COUNTIF({$status},\"" . _YES . '")');
        $sheet->setCellValue('C4', "=COUNTIF({$status},\"" . _NO . '")');
        $sheet->setCellValue('D4', '=IF(A4=0,0,B4/A4)');
        $sheet->getStyle('A4:D4')->applyFromArray([
            'font'         => self::font(14, 'FF2C3E50', true),
            'fill'         => self::fill('FFEBF2F7'),
            'alignment'    => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders'      => ['allBorders' => self::border(Border::BORDER_THIN, 'FFD5DBDB')],
            'numberFormat' => ['formatCode' => '#,##0'],
        ]);
        $sheet->getStyle('D4')->getNumberFormat()->setFormatCode('0.0%');
        $sheet->getRowDimension(4)->setRowHeight(30);

        // 依日期統計
        $sheet->setCellValue('A7', _MD_TADBOOKING_EXPORT_STAT_BY_DATE);
        $sheet->getStyle('A7')->getFont()->applyFromArray(self::font(12, 'FF2C3E50', true));
        $sheet->getRowDimension(7)->setRowHeight(24);
        $sheet->fromArray([_MD_TADBOOKING_BOOKING_DATE, _MD_TADBOOKING_EXPORT_STAT_COUNT, _MD_TADBOOKING_EXPORT_STAT_PERCENT], null, 'A8');
        $sheet->getStyle('A8:C8')->applyFromArray(self::head_style());
        $sheet->getRowDimension(8)->setRowHeight(24);

        // 各日期筆數先存入計算快取，存檔時不必逐一掃描整份清單，資料量大時才不會逾時
        $calculation = Calculation::getInstance($sheet->getParent());
        $row         = 8;
        foreach (array_count_values(array_column($rows, 'date')) as $date => $amount) {
            $row++;
            $calculation->saveValueToCache($sheet->getTitle() . "!B{$row}", $amount);
            $sheet->setCellValueExplicit("A{$row}", $date, DataType::TYPE_STRING);
            $sheet->setCellValue("B{$row}", "=COUNTIF({$list}\$C\${$first}:\$C\${$last},A{$row}&\"*\")");
            $sheet->setCellValue("C{$row}", "=IF(\$A\$4=0,0,B{$row}/\$A\$4)");
            $sheet->getRowDimension($row)->setRowHeight(21.95);
        }
        self::zebra($sheet, 'A', 'C', 9, $row);
        $sheet->getStyle("B9:B{$row}")->getNumberFormat()->setFormatCode('#,##0');
        $sheet->getStyle("C9:C{$row}")->getNumberFormat()->setFormatCode('0.0%');

        // 長條圖放在日期統計表下方
        $stat   = "'" . _MD_TADBOOKING_EXPORT_SHEET_STAT . "'!";
        $count  = $row - 8;
        $series = new DataSeries(
            DataSeries::TYPE_BARCHART,
            DataSeries::GROUPING_CLUSTERED,
            [0],
            [new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "{$stat}\$B\$8", null, 1)],
            [new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_STRING, "{$stat}\$A\$9:\$A\${$row}", null, $count)],
            [new DataSeriesValues(DataSeriesValues::DATASERIES_TYPE_NUMBER, "{$stat}\$B\$9:\$B\${$row}", '#,##0', $count)],
            DataSeries::DIRECTION_COL
        );
        $chart = new Chart(
            'booking_by_date',
            new Title(_MD_TADBOOKING_EXPORT_CHART_TITLE),
            null,
            new PlotArea(null, [$series]),
            true,
            DataSeries::EMPTY_AS_GAP,
            new Title(_MD_TADBOOKING_DATA_BOOKING_DATE),
            new Title(_MD_TADBOOKING_EXPORT_STAT_COUNT)
        );
        $chart->setTopLeftPosition('A' . ($row + 2));
        $chart->setBottomRightPosition('F' . ($row + 20));
        $sheet->addChart($chart);

        self::print_setup($sheet);
        $sheet->setSelectedCells('A1');
    }

    // 深色標題列
    private static function title(Worksheet $sheet, $range, $title)
    {
        $sheet->setCellValueExplicit('A1', $title, DataType::TYPE_STRING);
        $sheet->mergeCells($range);
        $sheet->getStyle($range)->applyFromArray([
            'font'      => self::font(16, 'FFFFFFFF', true),
            'fill'      => self::fill('FF2C3E50'),
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_LEFT, 'vertical' => Alignment::VERTICAL_CENTER, 'indent' => 1, 'shrinkToFit' => true],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(33.95);
    }

    // 資料列交錯底色：只建立兩列樣式，其餘列套用同一組，資料量大時才不會太慢
    private static function zebra(Worksheet $sheet, $from, $to, $first, $last, $left_cols = [])
    {
        $xf = [];
        foreach (['FFFFFFFF', 'FFF4F6F9'] as $odd => $color) {
            $row = $first + $odd;
            if ($row > $last) {
                break;
            }
            $sheet->getStyle("{$from}{$row}:{$to}{$row}")->applyFromArray([
                'font'      => self::font(10.5, 'FF212F3C'),
                'fill'      => self::fill($color),
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders'   => ['allBorders' => self::border(Border::BORDER_THIN, 'FFD5DBDB')],
            ]);
            foreach (range($from, $to) as $col) {
                if (in_array($col, $left_cols, true)) {
                    $sheet->getStyle("{$col}{$row}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT)->setIndent(1);
                }
                $xf[$odd][$col] = $sheet->getCell("{$col}{$row}")->getXfIndex();
            }
        }
        for ($row = $first + 2; $row <= $last; $row++) {
            foreach ($xf[($row - $first) % 2] as $col => $index) {
                $sheet->getCell("{$col}{$row}")->setXfIndex($index);
            }
        }
    }

    private static function head_style($color = 'FF2C3E50', $bottom = Border::BORDER_MEDIUM, $bottom_color = 'FF2C3E50')
    {
        return [
            'font'      => self::font(11, 'FFFFFFFF', true),
            'fill'      => self::fill($color),
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders'   => [
                'allBorders' => self::border(Border::BORDER_THIN, 'FFD5DBDB'),
                'bottom'     => self::border($bottom, $bottom_color),
            ],
        ];
    }

    private static function font($size, $color, $bold = false)
    {
        return ['name' => self::FONT, 'size' => $size, 'bold' => $bold, 'color' => ['argb' => $color]];
    }

    private static function fill($color)
    {
        return ['fillType' => Fill::FILL_SOLID, 'startColor' => ['argb' => $color], 'endColor' => ['argb' => $color]];
    }

    private static function border($style, $color)
    {
        return ['borderStyle' => $style, 'color' => ['argb' => $color]];
    }

    private static function status_color($text, $color, $bg_color)
    {
        $conditional = new Conditional();
        $conditional->setConditionType(Conditional::CONDITION_CELLIS)
            ->setOperatorType(Conditional::OPERATOR_EQUAL)
            ->addCondition('"' . $text . '"');
        $conditional->getStyle()->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => $color]],
            'fill' => self::fill($bg_color),
        ]);
        return $conditional;
    }

    private static function select($options)
    {
        $validation = new DataValidation();
        return $validation->setType(DataValidation::TYPE_LIST)
            ->setAllowBlank(true)
            ->setShowDropDown(true)
            ->setFormula1('"' . $options . '"');
    }

    private static function print_setup(Worksheet $sheet)
    {
        $sheet->getPageSetup()->setPaperSize(9)->setFitToWidth(1)->setFitToHeight(0);
    }
}
