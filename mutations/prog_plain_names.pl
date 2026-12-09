# Names leave plain, for the caller to escape once.
s/return\ format_string\(\$name\,\ true\,\ \[\'context\'\ \=\>\ \$context\,\ \'escape\'\ \=\>\ false\]\)\;/return format_string(\$name, true, ['context' => \$context]);/;
