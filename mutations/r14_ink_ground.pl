# Measure the links on a white surface, the darkest.
s/link-color: #\{dim-adaptive-ink\(\$link-color, \$dimensions-dark-card\)\}/link-color: #{dim-adaptive-ink(\$link-color, \$dark-surface-raised)}/;
