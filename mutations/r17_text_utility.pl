# Measure a text utility on core's raised surface, the darkest here.
s/to-rgb\(dim-dark-ink\(\$name, (map-get\(\$theme-colors, \$name\)), \$dimensions-dark-card\)\)/to-rgb(dark-readable($1))/;
