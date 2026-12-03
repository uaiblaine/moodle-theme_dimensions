# Put the old address's check back to core's ==.
s/self::token_matches\(\$issued, \$authtoken\)/(\$issued == \$authtoken)/;
