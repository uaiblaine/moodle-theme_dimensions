# The order is each set's own list.
s/\$listed\ \=\ array_values\(\(array\)\ \(\$sequence\-\>children\ \?\?\ \[\]\)\)\;/\$listed = array_values((array) (\$sequence->children ?? []));\n        sort(\$listed);/;
