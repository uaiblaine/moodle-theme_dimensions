# Read the idnumber (then the id) before the name on /course/view.php, the order core does not use.
s/if \(!empty\(\$name\)\) \{\n(\s*)\$params = \['shortname' => \$name\];/if (false) {\n$1\$params = ['shortname' => \$name];/;
