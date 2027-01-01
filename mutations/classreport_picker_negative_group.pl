# A negative group is read as some group instead of refused.
s/if \(\$params\['groupid'\] < 0\) \{/if (false) {/;
