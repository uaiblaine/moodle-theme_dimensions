# The token is no longer accepted in a cohort list: the whole record is invalid instead of fail-closed.
s/fn\(\$e\) => mapper::is_hidden\(\$e\) \|\| \(is_string\(\$e\) && \$short\(\$e\)\)/fn(\$e) => is_string(\$e) \&\& \$short(\$e)/;
