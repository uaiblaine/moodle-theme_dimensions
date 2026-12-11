# The phone bar states the plain amount for a subscription.
s/\$fact\['subscription'\] = price::subscriptions\(\[\$fact\]\)\[0\] \?\? null;/\$fact['subscription'] = null;/;
