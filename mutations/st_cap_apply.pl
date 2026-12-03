# Drop apply()'s own call of the capability check, the line after the session key.
s/(require_sesskey\(\);\n)[ \t]*self::require_access\(\);\n/$1/;
