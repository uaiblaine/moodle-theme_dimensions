# A menu item address may start or end with a blank, which a browser strips before it reads the scheme.
s/trim\(\$value, ' '\) !== \$value \|\| /false || /;
