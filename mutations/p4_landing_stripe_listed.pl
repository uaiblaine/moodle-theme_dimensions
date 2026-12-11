# Stripe's notes are said where core's list does not hold Stripe (a currency it does not take).
s/\$stripe = in_array\(stripeterms::GATEWAY, \$gateways, true\) \? \(\$entry\['gateways'\]\[stripeterms::GATEWAY\] \?\? null\) : null;/\$stripe = \$entry['gateways'][stripeterms::GATEWAY] ?? null;/;
