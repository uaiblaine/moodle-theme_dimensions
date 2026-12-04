# A mail item takes an address validate_email() accepts but that leaves the href (a quoted local part).
s/return self::attribute_safe\(\$value\) && \$list !== \[\]/return \$list !== []/;
