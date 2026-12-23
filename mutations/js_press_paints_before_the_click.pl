# Let a held paint go before the click's own handlers.
s/window\.setTimeout\(\(\) => (through\.forEach\(\(resolve\) => resolve\(\)\)), 0\);/$1;/;
