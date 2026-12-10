# Every character is kept: a quote, a backslash or a closing style tag in the name reaches the head as it is.
s/preg_match\('\/\^\[\\p\{L\}\\p\{N\} \]\$\/u', \$char\) \?/true ?/;
