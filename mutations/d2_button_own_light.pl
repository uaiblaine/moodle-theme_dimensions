# Give the dark brand colour to a button with a light colour of its own.
s/if\(variable-exists\(bu-button-brand-color\), null, (dim-dark-chosen\("primary"\))\)/$1/;
