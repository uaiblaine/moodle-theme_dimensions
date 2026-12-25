# Redirect to the report of an activity the viewer may not see, which core refuses.
s/if \(\$cm && !get_fast_modinfo\(\$cm->course\)->get_cm\(\$cm->id\)->uservisible\) \{/if (false) {/;
