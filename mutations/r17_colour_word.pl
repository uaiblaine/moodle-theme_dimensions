# Take a word Sass has no colour for as a colour.
s/\@if type-of\(\$value\) != color/\@if \$value == null/;
