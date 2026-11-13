<table class="table table-sm table-hover table-bordered">
<thead>
    <tr>
        <{foreach from=$item.sections item=section}>
        <th scope="col" class="bg-light text-center today-section-txt"><{$section.title|replace:" ":""}></th>
        <{/foreach}>
    </tr>
</thead>
<tbody>
    <tr>
        <{foreach from=$item.sections key=section_id item=section}>
            <td class="text-center today-section-txt">
                <{if $block.w|in_array:$section.week_arr}>
                    <{if $block.booking_data_arr.$section_id}>
                        <{foreach from=$block.booking_data_arr.$section_id key=waiting item=booking_data}>
                            <div class="status<{$booking_data.status}>">
                                <{if $xoops_isuser}>
                                    <{if $booking_data.status==1}>
                                        <i class="fa-solid fa-circle-check"></i>
                                    <{else}>
                                        <i class="fa-regular fa-hourglass-half"></i>
                                    <{/if}>
                                    <{$booking_data.who.info.name}>
                                    <{if $booking_data.status==0}>
                                        <span style="color: #83696f;"><{$smarty.const._MB_TADBOOKING_APPROVING}></span>
                                    <{/if}>
                                <{else}>
                                    <{if $booking_data.status==1}>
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
                    <{else}>
                        <span style="color: #637a85;">
                            <i class="fa-thin fa-circle-check"></i><{$smarty.const._MB_TADBOOKING_NO}>
                        </span>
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
</tbody>
</table>