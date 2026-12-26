# The upgrade appends a line after an administrator's own, which then takes the place the theme's line needed.
s/if \(count\(array_filter\(\$lines, 'strlen'\)\) !== \$value - 1\) \{/if (false) {/;
