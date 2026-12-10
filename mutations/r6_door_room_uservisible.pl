# The room is answered whether or not core shows the activity to the reader.
s/if \(!\$cm \|\| !\$cm->uservisible\) \{/if (!\$cm) {/;
