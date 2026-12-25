# Keep a half under a key that names its token: every new token leaves the old entry behind, for good on the file store.
s/^            \$half,$/            \$half . '_' . self::token(\$half),/m;
