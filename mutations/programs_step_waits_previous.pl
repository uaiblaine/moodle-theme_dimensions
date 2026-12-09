# A step without a course waits only for the allocation's start, as before: the item before it is ignored.
s/: \(!\$started \|\| \(\$previous && !\$effective\(\$previous\)\)\);/: !\$started;/;
