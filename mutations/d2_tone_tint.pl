# Keep the light tone's tint under a chosen ink.
s/if\(\$chosen == null, nth\(\$tone, 1\), tint-color\(\$chosen, 80%\)\)/nth(\$tone, 1)/;
