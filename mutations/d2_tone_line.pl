# Keep the light tone's line beside a chosen ink.
s/if\(\$chosen == null, nth\(\$tone, 3\), tint-color\(\$chosen, 60%\)\)/nth(\$tone, 3)/;
