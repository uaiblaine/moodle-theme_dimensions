# A program that ended before the window is no row.
s/&& \(!\$last \|\| \$last >= \$window->tstart\)\n            \) \{/&& true\n            ) {/;
