# Record the course's badges as held for every target, a deleting one included: its restore then brings no badge.
s/if \(\$target != backup::TARGET_CURRENT_ADDING && \$target != backup::TARGET_EXISTING_ADDING\) \{/if (false) {/;
