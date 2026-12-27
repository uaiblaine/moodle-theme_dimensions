# An id of the text's own is one of the page's.
s/\$attributes = preg_replace\([^;]*\$match\[2\]\);/\$attributes = \$match[2];/;
