# Fill the primary button with the dark brand and never the button colour.
s/if\(\$name == "primary", "button", \$name\)/\$name/;
