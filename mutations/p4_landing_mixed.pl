# Stripe's facts are not named as Stripe's beside another gateway.
s/\$terms = \$stripe !== null \? wording::notes\(\$stripe, count\(\$keys\) > 1\) : \[\];/\$terms = \$stripe !== null ? wording::notes(\$stripe, false) : [];/;
