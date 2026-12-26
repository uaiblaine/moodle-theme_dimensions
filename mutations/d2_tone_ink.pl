# Derive a tone's ink though a dark colour is set.
s/dim-dark-ink\(\$name, nth\(\$tone, 2\), \$tint\)/dim-adaptive-ink(nth(\$tone, 2), \$tint)/;
