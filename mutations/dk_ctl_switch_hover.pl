# Hold a hovered switch at its colour at rest.
s/(\.mds-switch-input:checked:not\(:disabled\):hover \+ \.mds-switch-control \.mds-switch-track \{\s*background-color: \$control-fill)-active;/$1;/;
