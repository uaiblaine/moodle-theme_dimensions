# Any Stripe type is a subscription.
s/return is_array\(\$terms\) && \(\$terms\['type'\] \?\? null\) === stripeterms::TYPE_SUBSCRIPTION \? \$terms : null;/return is_array(\$terms) ? \$terms : null;/;
