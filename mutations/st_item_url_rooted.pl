# An address from the site's root has its first colon read as a scheme's.
s/str_starts_with\(\$address, '\/'\)/false/;
