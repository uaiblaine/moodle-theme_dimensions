# Trail part and offers no longer ask whether mod_subcourse is on.
s/!trail::available\(\) \|\| (!\$field\) \{\s+return \$part;)/$1/;
