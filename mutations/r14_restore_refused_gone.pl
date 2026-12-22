# Delete rows while a refused record's own row goes by another name.
s/if \(\$shown && \$names !== null && /if (false \&\& /;
