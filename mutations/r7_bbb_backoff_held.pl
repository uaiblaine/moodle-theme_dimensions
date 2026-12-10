# A read is made while the server is held as not available.
s/if \(self::held\(\$cache->get\(self::UNAVAILABLE_KEY\), \$now\)\) \{/if (false) {/;
