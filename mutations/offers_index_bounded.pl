# Keep the index under a key per token: a token that is lost leaves its index in the store for good.
s/self::INDEX_KEY,\n/self::INDEX_KEY . '_' . \$token,\n/;
