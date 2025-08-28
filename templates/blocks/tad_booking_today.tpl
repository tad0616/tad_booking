<style>
    .today-section-txt {
        font-size: <{$block.font_size|default:0.8}>rem;
        white-space: nowrap;
    }
</style>

<{if $block.only_one}>
    <div id="todayBookingTab<{$block.randStr}>" class="clearfix mb-3">
        <ul class="resp-tabs-list vert" >
            <{foreach from=$block.cate_arr.0.items item=item}>
                <li><{$item.title}></li>
            <{/foreach}>
        </ul>
        <div class="resp-tabs-container vert">
            <{foreach from=$block.cate_arr.0.items item=item}>
                <div class="clearfix table-responsive">
                    <{assign var="w" value="_MB_TADBOOKING_W`$block.w`"}>
                    <a href="<{$xoops_url}>/modules/tad_booking/index.php?op=tad_booking_item_show&item_id=<{$item.id}>" target="_blank"><{$block.today}> (<{$smarty.const.$w}>) <{$item.title}></a>
                    <{include file="$xoops_rootpath/modules/tad_booking/templates/blocks/sub_bookingItemTable.tpl"}>
                </div>
            <{/foreach}>
        </div>
    </div>
<{else}>
    <div id="todayBookingTab<{$block.randStr}>" class="clearfix mb-3">
        <ul class="resp-tabs-list vert" >
            <{foreach from=$block.cate_arr item=cate}>
                <li><{$cate.title}></li>
            <{/foreach}>
        </ul>
        <div class="resp-tabs-container vert">
            <{foreach from=$block.cate_arr item=cate}>
                <div class="clearfix table-responsive">
                    <{foreach from=$cate.items item=item}>
                        <{assign var="w" value="_MB_TADBOOKING_W`$block.w`"}>
                        <a href="<{$xoops_url}>/modules/tad_booking/index.php?op=tad_booking_item_show&item_id=<{$item.id}>" target="_blank"><{$block.today}> (<{$smarty.const.$w}>) <{$item.title}></a>
                        <{include file="$xoops_rootpath/modules/tad_booking/templates/blocks/sub_bookingItemTable.tpl"}>
                    <{/foreach}>
                </div>
            <{/foreach}>
        </div>
    </div>
<{/if}>

<div class="clearfix text-end text-right mt-2">
    <a href="<{$xoops_url}>/modules/tad_booking/index.php" class="btn btn-sm btn-info"><{$smarty.const._MB_TADBOOKING_MORE}></a>
</div>