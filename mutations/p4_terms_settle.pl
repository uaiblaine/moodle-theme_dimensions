# An entry younger than the settling window is stored: a second edit in the same second is never seen.
s/if \(\$stamp\['newest'\] < time\(\) - self::SETTLE\) \{/if (true) {/;
