# A room key's message carries the fixed domain prefix.
s/\$message = self::KEY_DOMAIN \. \$kind/\$message = \$kind/;
