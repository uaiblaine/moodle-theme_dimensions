# Measure a tone's ink on the card and never on its tint.
s/dim-dark-ink\(\$name, nth\(\$tone, 2\), \$tint\)/dim-dark-ink(\$name, nth(\$tone, 2), \$dimensions-dark-card)/;
