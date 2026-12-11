# A stored currency that is no ISO 4217 code is handed to core's formatter.
s/return preg_match\('\/\^\[A-Z\]\{3\}\$\/', \$currency\) === 1 \? \$currency : null;/return \$currency;/;
