# Names leave plain, for the caller to escape once.
s/return plaintext::format\(\$name, \$context\);/return format_string(\$name, true, ['context' => \$context]);/;
