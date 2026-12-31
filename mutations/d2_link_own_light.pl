# Give the dark brand colour to links with a light colour of their own.
s/if\(variable-exists\(bu-linkcolor-configured\), null, (dim-dark-set\("primary"\))\)/$1/;
