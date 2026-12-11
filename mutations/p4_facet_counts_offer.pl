# The option is counted, and so drawn, where no course is a subscription.
s/\$options = \$subscribed \? criteria::PRICES : array_diff\(criteria::PRICES, \[criteria::PRICE_SUBSCRIPTION\]\);/\$options = criteria::PRICES;/;
