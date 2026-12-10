# A complete set makes what is left in it not required.
s/\$notrequired = \$programdone \|\| \(bool\) array_filter\(\$leaf\['ancestors'\], \$effective\);/\$notrequired = \$programdone;/;
