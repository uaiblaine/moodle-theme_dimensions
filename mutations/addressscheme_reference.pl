# A link of the navigation may spell its scheme's colon as a character reference, which s() leaves as it is.
s/!str_contains\(\$address, '&#'\) && //;
