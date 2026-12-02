# Store the view named in the address again: a link changes what a person's next visit shows.
s/if \(in_array\(\$requested, \$known, true\)\) \{\n(\s*)return \$requested;/if (in_array(\$requested, \$known, true)) {\n$1remembered::record(\$categoryid, [remembered::KEY_VIEW => \$requested]);\n$1return \$requested;/;
