# Drop preview()'s own call of the capability check.
s/(public static function preview\(source \$source\): plan \{\n)[ \t]*self::require_access\(\);\n/$1/;
