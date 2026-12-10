# A program completed by hand no longer makes its unfinished steps not required.
s/\$notrequired = \$programdone \|\| \(bool\) array_filter/\$notrequired = (bool) array_filter/;
