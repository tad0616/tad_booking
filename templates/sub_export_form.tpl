<{* 匯出預約清單（僅管理員）；項目名稱已在 PHP 端跳脫 *}>
<{if $smarty.session.tad_booking_adm|default:false}>
    <{if $has_tad_base|default:false}>
        <form action="excel.php" method="get" class="my-border">
            <div class="row g-2 align-items-end">
                <div class="col-sm-6 col-lg-auto">
                    <label for="export_start_date" class="form-label mb-1"><{$smarty.const._MD_TADBOOKING_START_DATE}></label>
                    <input type="date" name="start_date" id="export_start_date" class="form-control" value="<{$start_date|default:''|escape}>" required>
                </div>
                <div class="col-sm-6 col-lg-auto">
                    <label for="export_end_date" class="form-label mb-1"><{$smarty.const._MD_TADBOOKING_END_DATE}></label>
                    <input type="date" name="end_date" id="export_end_date" class="form-control" value="<{$end_date|default:''|escape}>" required>
                </div>
                <div class="col-lg">
                    <label for="export_item_id" class="form-label mb-1"><{$smarty.const._MD_TADBOOKING_EXPORT_ITEM}></label>
                    <select name="item_id" id="export_item_id" class="form-select">
                        <option value="0"><{$smarty.const._MD_TADBOOKING_ALL_ITEMS}></option>
                        <{foreach from=$cates item=export_cate}>
                            <{if $export_cate.items|default:false}>
                                <optgroup label="<{$export_cate.title}>">
                                    <{foreach from=$export_cate.items item=export_item}>
                                        <option value="<{$export_item.id}>" <{if $export_item_id == $export_item.id}>selected<{/if}>><{$export_item.title}></option>
                                    <{/foreach}>
                                </optgroup>
                            <{/if}>
                        <{/foreach}>
                    </select>
                </div>
                <div class="col-lg-auto">
                    <button type="submit" class="btn btn-success"><i class="fa-solid fa-file-excel" aria-hidden="true"></i> <{$smarty.const._MD_TADBOOKING_EXPORT}></button>
                </div>
            </div>
        </form>
    <{else}>
        <div class="alert alert-warning">
            <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i> <{$smarty.const._MD_TADBOOKING_NEED_TAD_BASE}>
        </div>
    <{/if}>
<{/if}>
