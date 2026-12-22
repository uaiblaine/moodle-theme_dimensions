# The scheme of an address is the one parse_url() reports.
s/return \$colon === false \|\| /return parse_url(\$address, PHP_URL_SCHEME) === null || /;
