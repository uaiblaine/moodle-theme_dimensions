# An unreadable period falls to Stripe's own default, monthly, instead of no terms.
s/            if \(\$period === null\) \{\n                return null;/            if (\$period === null) {\n                \$period = ['subscriptioninterval' => 'monthly'];/;
