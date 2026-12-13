# A free method counts whatever its window, its new enrolments or its places say.
s/\$open = in_array\(\$type, \$free, true\) && self::open_to_anybody\(\$instance, \$plugins\[\$type\], \$now\);/\$open = in_array(\$type, \$free, true);/;
