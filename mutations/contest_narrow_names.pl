# A narrow reading answers the name of a field nobody asked for.
s/if \(\$silent\) \{\n(\s*)unset/if (false) {\n$1unset/;
