<{if $cates|default:false}>
    <fieldset>
        <legend class="sr-only visually-hidden"><{$smarty.const._MD_TADBOOKING_SELECT_OPTION}></legend>
        <div class="d-flex align-items-center gap-2">
            <label for="item_id" class="sr-only visually-hidden"><{$smarty.const._MD_TADBOOKING_SELECT_OPTION}></label>
            <select name="item_id" id="item_id" title="<{$smarty.const._MD_TADBOOKING_SELECT_OPTION}>" class="form-control form-select flex-grow-1">
                <{foreach from=$cates key=cate_id item=cate}>
                    <{if $cate.items|@count > 0}>
                        <optgroup label="<{$cate.title}>">
                            <{foreach from=$cate.items item=cate_item}>
                                <option value="<{$cate_item.id}>" <{if $item_id == $cate_item.id}>selected<{/if}>>
                                    <{$cate_item.title}><{if $cate_item.approval}> (<{$smarty.const._MD_TADBOOKING_ITEM_NEED_APPROVAL}>)<{/if}>
                                </option>
                            <{/foreach}>
                        </optgroup>
                    <{/if}>
                <{/foreach}>
            </select>
            <button type="button" class="btn btn-primary flex-shrink-0" onclick="
                var itemId = document.getElementById('item_id').value;
                if(itemId) {
                    location.href='<{$smarty.server.PHP_SELF}>?<{if $and_date|default:0}>start_date='+document.getElementById('startDate').value+'&end_date='+document.getElementById('endDate').value+'&content='+document.getElementById('content').value+'&<{/if}>item_id='+itemId+'#xoops_contents';
                }
            ">前往</button>
        </div>
    </fieldset>
<{else}>
    <div class="alert alert-danger" role="alert">
        尚無預約項目可選擇，待管理員新增可預約項目後始能預約
    </div>
<{/if}>