# Run every text filter over a visitor's names, not core's multilang filter alone.
s/        return plaintext::format\(\$text, \$context, false\);/        return plaintext::format(\$text, \$context, true);/;
