# Never let a flavour's compact logo take the page: the site's dark file is painted over the flavour's own logo.
s/return \$flavour !== null && !empty\(\$flavour->\{self::FLAVOUR_LIGHT\}\);/return false;/;
