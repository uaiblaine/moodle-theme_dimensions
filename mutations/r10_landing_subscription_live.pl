# The earlier wrong draft: the subscription read off the account's cached entry, not core's list.
s/\$subscription = \$gateways === \[stripeterms::GATEWAY\] && \(\$stripe\['type'\] \?\? null\) === stripeterms::TYPE_SUBSCRIPTION;/\$subscription = accountterms::subscription(\$entry, (string) \$instance->currency) !== null;/;
