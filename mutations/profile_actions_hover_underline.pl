# Put the underline back on a profile card's action when hovered.
s/(            color: var\(--dim-ds-text-link-hover\);\n)(        \}\n    \}\n\}\n)/$1            text-decoration: underline;\n$2/;
