<script type='text/javascript'>
    function single_insert_booking(wk,section_id,booking_date,item_id){
      $.post('ajax.php', {op: 'single_insert_booking', section_id: section_id, booking_date: booking_date, item_id: item_id, week: wk},
      function(data) {
        $('#submit'+section_id+'_'+wk).html(data).css('color','#000000');
        $(".editable").editable({ url: "ajax.php" });
      });
    }
</script>

<{$Bootstrap3EditableCode}>
<div class="row my-3 mx-auto" id="booking_bar">
    <{if $item.id|default:false}>
        <div class="col-3 text-right text-end"><a href="index.php?item_id=<{$item.id}>&amp;date=<{$item.prev_week_start}>" class="btn btn-success" aria-label="<{$smarty.const._MD_TADBOOKING_PREVIOUS_WEEK}>"><i class="fa-solid fa-circle-chevron-left" aria-hidden="true"></i> <{$smarty.const._MD_TADBOOKING_PREVIOUS_WEEK}></a></div>
    <{/if}>

    <div class="<{if $item.id|default:false}>col-6<{else}>col-xs-12 col-sm-6 col-md-6 col-lg-6 mx-auto<{/if}>">
        <{include file="$xoops_rootpath/modules/tad_booking/templates/sub_item_menu.tpl" item_id=$smarty.get.item_id|default:0}>
    </div>

    <{if $item.id|default:false}>
        <div class="col-3"><a href="index.php?item_id=<{$item.id}>&amp;date=<{$item.next_week_start}>" class="btn btn-success <{if $end_date_ts < $item.next_week_start_ts && !$smarty.session.tad_booking_adm}>disabled<{/if}>" aria-label="<{$smarty.const._MD_TADBOOKING_NEXT_WEEK}>"><{$smarty.const._MD_TADBOOKING_NEXT_WEEK}> <i class="fa-solid fa-circle-chevron-right" aria-hidden="true"></i></a></div>
    <{/if}>
</div>
<{if $item.id|default:false && $theme_name|default:'' != 'school2019'}>
<script type="text/javascript">
    // 換週連結不附加 #xoops_contents，避免被平滑捲動外掛攔截而不換頁；改於換週載入後自動定位到內容區
    (function () {
        if (!new URLSearchParams(window.location.search).has('date') || window.location.hash) {
            return;
        }
        var scrollToContents = function () {
            var target = document.getElementById('xoops_contents');
            if (!target) {
                return;
            }
            try {
                target.scrollIntoView({ behavior: 'instant', block: 'start' });
            } catch (err) {
                target.scrollIntoView(true);
            }
        };
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', scrollToContents);
        } else {
            scrollToContents();
        }
    })();
</script>
<{/if}>

<{if $item.id|default:false}>
    <div class="alert alert-info">
        <ol class="m-0">
            <{if $item.approval}>
                <{$smarty.const._MD_TADBOOKING_ITEM_NEED_APPROVAL_DESC|sprintf:$item.title}>
            <{else}>
                <{$smarty.const._MD_TADBOOKING_ITEM_NO_NEED_APPROVAL_DESC|sprintf:$item.title}>
            <{/if}>
            <{if $smarty.session.tad_booking_adm}>
                <{$smarty.const._MD_TADBOOKING_BOOKING_ADM_DESC|sprintf:$max_booking_week}>
            <{else}>
                <{$smarty.const._MD_TADBOOKING_BOOKING_DESC|sprintf:$max_booking_week}>
            <{/if}>
        </ol>
    </div>

    <{* 匯出預約清單，日期預設為目前顯示的這一週 *}>
    <{include file="$xoops_rootpath/modules/tad_booking/templates/sub_export_form.tpl" export_item_id=$item.id start_date=$item.week_dates.0 end_date=$item.week_dates.6}>

    <table id="booking-table" data-classes="table table-hover table-bordered mt-4" data-pagination="false" data-search="false" data-show-refresh="false" data-toggle="table" data-mobile-responsive="true" data-header-style="headerStyle">
        <thead>
            <tr>
                <th class="text-center"><{$smarty.const._MD_TADBOOKING_SECTION}></th>
                <{foreach from=$item.week_dates key=w item=date}>
                <th class="text-center"><{$date|date_format:'n/j'}> (<{$item.chinese_week.$w}>)</th>
                <{/foreach}>
            </tr>
        </thead>
        <tbody>
            <{foreach from=$item.sections key=section_id item=section name=sections}>
            <tr id="tr_<{$section_id}>">
                <td class="text-center">
                    <{$section.title}>
                </td>
                <{foreach from=$item.week_dates key=w item=date}>
                    <{assign var='ok_booking' value=$item.ok_booking.$date.$section_id}>
                    <td class="text-center">
                        <div id="submit<{$section_id}>_<{$w}>">
                            <{if $w|in_array:$section.week_arr && $date|strtotime >= $item.today}>
                                <{if $ok_booking}>
                                    <{if $xoops_isuser}><{$ok_booking.info.name}><{else}><{$smarty.const._MD_TADBOOKING_BOOKED}><{/if}>

                                    <{if $smarty.session.tad_booking_adm|default:false || $ok_booking.uid == $smarty.session.now_user.uid}>
                                        <a href="javascript:delete_booking('<{$item.id}>', '<{$date}>', <{$section_id}>, '<{$ok_booking.booking_id}>', '<{$ok_booking.uid}>');" style='color:#D44950;' aria-label="<{$smarty.const._TAD_DEL}>"><i class='fa fa-times' aria-hidden="true"></i></a>
                                    <{/if}>

                                    <{if $item.booking_arr.$date.$section_id|@count > 1}>
                                        <i class="fa fa-list" data-bs-toggle="tooltip" data-bs-html="true" role="img" aria-label="<{$smarty.const._MD_TADBOOKING_BOOKING_LIST}>" data-bs-title="<{$smarty.const._MD_TADBOOKING_BOOKING_LIST}><ol>
                                            <{foreach from=$item.booking_arr.$date.$section_id item=booking name=bookings}>
                                                <li><{if $xoops_isuser}><{$booking.info.name}><{else}>xxx<{/if}> <{if $booking.status}><i class='fa-solid fa-circle-check text-success' aria-hidden='true'></i><{else}><i class='fa-solid fa-circle-xmark text-danger' aria-hidden='true'></i><{/if}> <{$booking.content}></li>
                                            <{/foreach}>
                                        </ol>"></i>
                                    <{/if}>

                                    <div style="font-size:0.9rem">
                                        <{if $ok_booking.uid == $smarty.session.now_user.uid}>
                                            <a href="#" class="editable" data-name="content" data-type="text" data-pk="<{$ok_booking.booking_id}>" data-params="{op: 'tad_booking_update_content'}"><{$ok_booking.content|default:$smarty.const._MD_TADBOOKING_UNFILLED}></a>
                                        <{else}>
                                            <{$ok_booking.content|default:$smarty.const._MD_TADBOOKING_UNFILLED}>
                                        <{/if}>
                                    </div>

                                <{elseif $smarty.session.now_user.uid}>
                                    <{assign var='my_uid' value=$smarty.session.now_user.uid}>
                                    <{assign var='my_booking' value=$item.booking_arr.$date.$section_id.$my_uid}>
                                    <{if isset($item.booking_arr.$date.$section_id.$my_uid)}>
                                        <span class="approving"><{$smarty.const._MD_TADBOOKING_APPROVING}></span>
                                        <a href="javascript:delete_booking('<{$item.id}>', '<{$date}>', <{$section_id}>, '<{$my_booking.booking_id}>', '<{$my_uid}>');" style='color:#D44950;' aria-label="<{$smarty.const._TAD_DEL}>" ><i class='fa fa-times' aria-hidden="true"></i></a>

                                        <{if $item.booking_arr.$date.$section_id|@count > 1}>
                                            <i class="fa fa-list" data-bs-toggle="tooltip" data-bs-html="true" data-bs-title="<{$smarty.const._MD_TADBOOKING_BOOKING_LIST}><ol>
                                                <{foreach from=$item.booking_arr.$date.$section_id item=booking name=bookings}>
                                                    <li><{if $xoops_isuser}><{$booking.info.name}><{else}>xxx<{/if}> <{if $booking.status}><i class='fa-solid fa-circle-check text-success'></i><{else}><i class='fa-solid fa-circle-xmark text-danger'></i><{/if}> <{$booking.content}></li>
                                                <{/foreach}>
                                            </ol>"></i>
                                        <{/if}>

                                        <div style="font-size:0.9rem">
                                            <a href="#" class="editable" data-name="content" data-type="text" data-pk="<{$my_booking.booking_id}>" data-params="{op: 'tad_booking_update_content'}"><{$my_booking.content|default:$smarty.const._MD_TADBOOKING_UNFILLED}></a>
                                        </div>

                                    <{else}>
                                        <{if $item.open_dates.$date}>
                                            <button type="button" class="btn btn-info <{if $end_date_ts < $date|strtotime && !$smarty.session.tad_booking_adm}>disabled<{/if}>"  onclick="single_insert_booking('<{$w}>' , '<{$section.id}>','<{$date}>','<{$item.id}>')" aria-label="<{$smarty.const._MD_TADBOOKING_BOOKING_ITEM|sprintf:$section.title}>"><i class="fa fa-pencil" aria-hidden="true"></i></button>
                                        <{else}>
                                            <span class="text-danger" title="<{$smarty.const._MD_TADBOOKING_NOT_AVAILABLE}>">
                                                <i class="fa fa-times" aria-hidden="true"></i>
                                                <span class="sr-only"><{$smarty.const._MD_TADBOOKING_NOT_AVAILABLE}></span>
                                            </span>
                                        <{/if}>
                                        <{foreach from=$item.booking_arr.$date.$section_id key=uid item=booking}>
                                            <div class="status-0"><{$booking.waiting}>-<{$booking.info.name}> (<{if $booking.status}><{$smarty.const._MD_TADBOOKING_PASS}><{else}><{$smarty.const._MD_TADBOOKING_APPROVING}><{/if}>)</div>
                                        <{/foreach}>

                                    <{/if}>
                                <{elseif isset($item.booking_arr.$date.$section_id)}>
                                    <{assign var='wait_count' value=$item.booking_arr.$date.$section_id|@count}>
                                    <div style="color: gray;"><i class="fa-regular fa-hourglass-half"></i> <{$smarty.const._MD_TADBOOKING_WAIT_APPROVING|sprintf:$wait_count}></div>
                                <{elseif !$item.open_dates.$date}>
                                    <span class="text-danger" title="<{$smarty.const._MD_TADBOOKING_NOT_AVAILABLE}>">
                                        <i class="fa fa-times" aria-hidden="true"></i>
                                        <span class="sr-only"><{$smarty.const._MD_TADBOOKING_NOT_AVAILABLE}></span>
                                    </span>
                                <{/if}>

                            <{else}>
                                <{if $ok_booking && $ok_booking.status == 1}>
                                    <div style="color: gray;"><{if $xoops_isuser}><{$ok_booking.info.name}><{else}><{$smarty.const._MD_TADBOOKING_BOOKED}><{/if}></div>
                                <{elseif isset($item.booking_arr.$date.$section_id)}>
                                    <div style="color: gray;"><{$smarty.const._MD_TADBOOKING_APPROVING}></div>
                                <{else}>
                                    <span class="text-danger" title="<{$smarty.const._MD_TADBOOKING_NOT_AVAILABLE}>">
                                        <i class="fa fa-times" aria-hidden="true"></i>
                                        <span class="sr-only"><{$smarty.const._MD_TADBOOKING_NOT_AVAILABLE}></span>
                                    </span>
                                <{/if}>
                            <{/if}>
                        </div>
                    </td>
                <{/foreach}>
            </tr>
            <{/foreach}>
        </tbody>
    </table>
<{else}>
    <div class="alert alert-info mt-4">
        <ol class="m-0">
            <{$smarty.const._MD_TADBOOKING_ITEM_OPTION_DESC}>
            <{if $smarty.session.tad_booking_adm}>
                <{$smarty.const._MD_TADBOOKING_BOOKING_ADM_DESC|sprintf:$max_booking_week}>
            <{else}>
                <{$smarty.const._MD_TADBOOKING_BOOKING_DESC|sprintf:$max_booking_week}>
            <{/if}>
        </ol>
    </div>
<{/if}>


<{if $item.desc|default:false}>
    <div class="my-border">
        <{$item.desc}>
    </div>
<{/if}>


<{$item.files|default:false}>