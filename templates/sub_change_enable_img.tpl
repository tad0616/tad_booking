<{if $section.week!="" && $w|in_array:$section.week_arr}>
    <img src="images/yes.gif" id="<{$section.id}>_<{$w}>" onClick="change_section_enable(<{$section.id}>, <{$w}>);" style="cursor: pointer;" alt="<{$smarty.const._YES}>" role="button" tabindex="0" onKeyDown="if(event.keyCode==13) change_section_enable(<{$section.id}>, <{$w}>);">
<{else}>
    <img src="images/no.gif" id="<{$section.id}>_<{$w}>" onClick="change_section_enable(<{$section.id}>, <{$w}>);" style="cursor: pointer;" alt="<{$smarty.const._NO}>" role="button" tabindex="0" onKeyDown="if(event.keyCode==13) change_section_enable(<{$section.id}>, <{$w}>);">
<{/if}>