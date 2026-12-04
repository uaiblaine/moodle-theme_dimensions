# A snapshot the user may not download can be previewed.
s/(public static function preview\(source \$source\): plan \{\s*self::require_access\(\);\s*)self::require_readable\(\$source\);/$1/;
