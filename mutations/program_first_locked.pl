# The last locked program dates the course instead of the first.
s/foreach \(\$programs as \$program\) \{/foreach (array_reverse(\$programs) as \$program) {/;
