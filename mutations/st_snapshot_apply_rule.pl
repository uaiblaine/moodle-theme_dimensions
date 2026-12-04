# A snapshot the user may not download can be applied.
s/(require_sesskey\(\);\s*self::require_access\(\);\s*)self::require_readable\(\$source\);/$1/;
