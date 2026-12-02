# Store the fold again whenever the page reads one from the address.
s/if \(\$requested !== null\) \{\n(\s*)return \$requested;/if (\$requested !== null) {\n$1set_user_preference(self::PREFERENCE_FOLDED, \$requested ? 1 : 0);\n$1return \$requested;/;
