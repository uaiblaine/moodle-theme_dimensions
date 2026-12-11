# Every failure is kept as no evidence again: a database error hides a running meeting for the cache's freshness.
s/if \(\$e instanceof bigbluebutton_exception\) \{/if (true) {/;
