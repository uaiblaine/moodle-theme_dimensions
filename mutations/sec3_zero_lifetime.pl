# Send a public header for a lifetime of zero.
s/        if \(\$shared <= 0\) \{/        if (false) {/;
