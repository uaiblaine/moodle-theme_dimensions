# No key at all reads as idle, not unknown.
s/if \(!\$keys\) \{(\n\s+return self::clean\(null\);)/if (false) {$1/;
