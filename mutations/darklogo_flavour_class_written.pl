# Drop the class that points the rules at the flavour's address: its pages read the site's dark file, painted over
# the flavour's own logo.
s/\[self::BODY_CLASS, self::FLAVOUR_BODY_CLASS\]/[self::BODY_CLASS]/;
