# The lock is this program's, not any program's.
s/if\ \(\(int\)\ \(\$program\[\'programid\'\]\ \?\?\ 0\)\ \=\=\=\ \$programid\ \&\&\ \!empty\(\$program\[\'locked\'\]\)\)\ \{/if (!empty(\$program['locked'])) {/;
