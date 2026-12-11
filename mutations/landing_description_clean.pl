# The instance description taken raw, not through format_string().
s/\$plain = trim\(format_string\(\$text, true, \['context' => \$context, 'escape' => false\]\)\);/\$plain = \$text;/;
