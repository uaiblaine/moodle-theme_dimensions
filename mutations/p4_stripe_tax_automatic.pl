# The stored behaviour is stated though paygw_stripe sends it to Stripe only with automatic tax on.
s/if \(self::flag\(\$data\['enableautomatictax'\] \?\? null\) === true && is_string\(\$tax\)/if (is_string(\$tax)/;
