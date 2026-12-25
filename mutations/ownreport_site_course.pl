# Answer for the site course, where everybody counts as enrolled.
s/if \(\$courseid <= 0 \|\| \$courseid === \(int\) SITEID\) \{/if (\$courseid <= 0) {/;
