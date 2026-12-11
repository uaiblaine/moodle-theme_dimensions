# Stripe's subscription stated though another gateway lets the buyer pay once.
s/if \(array_keys\(\$available\) !== \[stripeterms::GATEWAY\]\) \{/if (!isset(\$available[stripeterms::GATEWAY])) {/;
