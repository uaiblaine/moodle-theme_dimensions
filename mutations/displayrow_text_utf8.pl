# Read a text that is not UTF-8 as an empty one: the answer is kept without its value.
s/(if \(\$text === null\) \{\s*return )null;/$1'';/;
