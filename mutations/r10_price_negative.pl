# A negative default cost is a price.
s/return \(\$cost < self::MIN_COST\) \? null : \$cost;/return (abs(\$cost) < self::MIN_COST) ? null : \$cost;/;
