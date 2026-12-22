# Delete nothing while any record is refused, though its row is told by its id.
s/if \(\$restores && !isset\(\$byid\[\$n\]\)\)/if (\$restores)/;
