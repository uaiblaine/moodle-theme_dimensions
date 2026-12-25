# Boost Union's list is handed the items inside a menu as they came.
s/\$row\['children'\] = self::listed\(\(array\) \$row\['children'\]\);/\$row['children'] = (array) \$row['children'];/;
