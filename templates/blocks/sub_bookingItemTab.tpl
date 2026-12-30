<div id="iTab<{$cate_id}>">
    <ul class="resp-tabs-list item_tab_child" >
        <{foreach from=$cate.items item=item}>
            <li><{$item.title}></li>
        <{/foreach}>
    </ul>
    <div class="resp-tabs-container item_tab_child">
        <{foreach from=$cate.items item=item}>
            <{assign var="item_id" value=$item.id}>
            <div class="table-responsive">
                <table class="table table-sm table-striped table-hover table-bordered">
                    <thead>
                        <tr>
                            <th scope="col" class="text-center bg-light section-txt">
                                <div><{$smarty.now|date_format:'%Y'}></div>
                                <div><{$smarty.const._MB_TADBOOKING_SECTION}></div>
                            </th>
                            <{foreach from=$block.week_data.week_dates key=w item=date}>
                                <{assign var="w" value="_MB_TADBOOKING_W`$w`"}>
                                <th scope="col" class="text-center bg-light section-txt">
                                    <div><{$date|regex_replace:'/^.{5}/':''}></div>
                                    <div><{$smarty.const.$w}></div>
                                </th>
                            <{/foreach}>
                        </tr>
                    </thead>
                    <tbody>
                        <{foreach from=$item.sections key=section_id item=section}>
                            <tr>
                                <th scope="row" class="text-center section-txt"><{$section.title|replace:" ":""}></th>
                                <{foreach from=$block.week_data.week_dates key=w item=date}>
                                    <td class="section-txt text-center">
                                        <{if $w|in_array:$section.week_arr}>
                                            <{assign var="booking_arr" value=$block.booking_arr}>
                                            <{if $booking_arr.$date.$section_id}>
                                                <{foreach from=$booking_arr.$date.$section_id key=uid item=booking}>
                                                    <div class="status<{$booking.status}>">
                                                        <{if $xoops_isuser}>
                                                            <{if $booking.status==1}>
                                                                <i class="fa-solid fa-circle-check"></i>
                                                            <{else}>
                                                                <i class="fa-regular fa-hourglass-half"></i>
                                                            <{/if}>
                                                            <{$booking.info.name}>
                                                            <{if $booking.status==0}>
                                                                <span style="color: #83696f;"><{$smarty.const._MB_TADBOOKING_APPROVING}></span>
                                                            <{/if}>
                                                        <{else}>
                                                            <{if $booking.status==1}>
                                                                <i class="fa-solid fa-circle-check"></i>
                                                                <{$smarty.const._MB_TADBOOKING_BOOKED}>
                                                            <{else}>
                                                                <span style="color: #83696f;">
                                                                    <i class="fa-regular fa-hourglass-half"></i>
                                                                    <{$smarty.const._MB_TADBOOKING_APPROVING}>
                                                                </span>
                                                            <{/if}>
                                                        <{/if}>
                                                    </div>
                                                <{/foreach}>
                                            <{elseif $date|strtotime > $smarty.now && empty($block.open_dates.$item_id.$date)}>
                                                <span class="text-danger" title="<{$smarty.const._MB_TADBOOKING_NOT_AVAILABLE}>">
                                                    <i class="fa fa-times" aria-hidden="true"></i>
                                                    <span class="sr-only"><{$smarty.const._MB_TADBOOKING_NOT_AVAILABLE}></span>
                                                </span>
                                            <{elseif $date|strtotime > $smarty.now}>
                                                <span style="color: #637a85;">
                                                    <i class="fa-thin fa-circle-check"></i>
                                                    <{$smarty.const._MB_TADBOOKING_NO}>
                                                </span>
                                            <{else}>

                                            <{/if}>
                                        <{else}>
                                            <span class="text-danger" title="<{$smarty.const._MB_TADBOOKING_NOT_AVAILABLE}>">
                                                <i class="fa fa-times" aria-hidden="true"></i>
                                                <span class="sr-only"><{$smarty.const._MB_TADBOOKING_NOT_AVAILABLE}></span>
                                            </span>
                                        <{/if}>
                                    </td>
                                <{/foreach}>
                            </tr>
                        <{/foreach}>
                    </tbody>
                </table>
            </div>
        <{/foreach}>
    </div>
</div>