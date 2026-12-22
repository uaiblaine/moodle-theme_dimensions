# Take any numeric spelling of a former id.
s/return is_int\(\$value\) \|\| \(is_string\(\$value\).*?\? \(int\) \$value : null;/return is_scalar(\$value) ? (int) \$value : null;/;
