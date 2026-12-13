# A fee or paypal instance with no price is still a way in through the login, and still declares its deadline.
s/if \(in_array\(\$type, price::PLUGINS, true\) && self::instance_cost\(\$instance, \$plugin, \$now\) === null\) \{/if (false) {/;
