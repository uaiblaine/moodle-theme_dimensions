# An area with no type restriction is no longer code.
s/if \(\$types === \[\] \|\| in_array\('\*', \$types, true\)\) \{\n            return true;/if (\$types === [] || in_array('*', \$types, true)) {\n            return false;/;
