# The price facet counts its options over the ids it already narrowed.
s/self::price_counts\(\$unpriced, /self::price_counts(\$ids, /;
