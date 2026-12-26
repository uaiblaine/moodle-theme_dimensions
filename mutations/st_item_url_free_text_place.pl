# A name is refused in the query and the fragment of a menu item address too, Boost Union's documented use.
s/\$path = substr\(\$address, 0, strcspn\(\$address, '\?#'\)\);/\$path = \$address;/;
