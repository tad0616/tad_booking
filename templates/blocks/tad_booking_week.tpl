<style>
    .section-txt {
        font-size: <{$block.font_size|default:0.8}>rem;
        white-space: nowrap;
    }
    .status1{
        color:blue;
    }
    .status0{
        color:#637a85;
    }
</style>
<div id="bTab-<{$block.randStr}>">
    <{if $block.only_one}>
        <{foreach from=$block.cate_arr key=cate_id item=cate}>
            <div class="clearfix">
                <{include file="$xoops_rootpath/modules/tad_booking/templates/blocks/sub_bookingItemTab.tpl"}>
            </div>
        <{/foreach}>
    <{else}>
        <ul class="resp-tabs-list item_tab_parent" >
            <{foreach from=$block.cate_arr item=cate}>
                <li><{$cate.title}></li>
            <{/foreach}>
        </ul>
        <div class="resp-tabs-container item_tab_parent">
            <{foreach from=$block.cate_arr key=cate_id item=cate}>
                <div class="clearfix">
                    <{include file="$xoops_rootpath/modules/tad_booking/templates/blocks/sub_bookingItemTab.tpl"}>
                </div>
            <{/foreach}>
        </div>
    <{/if}>
</div>

<div class="clearfix text-end text-right mt-2">
    <a href="<{$xoops_url}>/modules/tad_booking/index.php" class="btn btn-sm btn-info"><{$smarty.const._MB_TADBOOKING_MORE}></a>
</div>