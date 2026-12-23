# Take every button of the row out and put it back at each paint.
s/if \(row\.children\[index\] !== button\) \{/if (row) {/;
