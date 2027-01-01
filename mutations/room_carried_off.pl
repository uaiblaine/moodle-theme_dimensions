# The evening before is read with the activities off, for events that are then dropped.
s/if \(!in_array\(keys::ACTIVITY, \$on, true\)\) \{/if (false) {/;
