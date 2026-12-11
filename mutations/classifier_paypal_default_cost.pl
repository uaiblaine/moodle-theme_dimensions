# Read enrol_fee's default cost for a paypal instance that carries none of its own.
# The default costs are price::default_costs()' since 2026100696 (the classifier and the card's price share them).
s/'paypal' => \(float\) get_config\('enrol_paypal', 'cost'\)/'paypal' => (float) get_config('enrol_fee', 'cost')/;
