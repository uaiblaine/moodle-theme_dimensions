# An item's byadmin is no longer checked against Boost Union's list.
s/\x27byadmin\x27 => array_keys\(smartmenu::get_byadmin_options\(\)\),(?=\n\s*\x27displayhiddencourses\x27)/\x27byadmin\x27 => static fn(\$value): bool => true,/;
