# Arm a flavour's pages whether or not the flavour has a dark file.
s/return \(self::flavour_url\(\$flavour\) !== null\) \? /return (true) ? /;
