# Two rows for one gateway: a row is picked and read, instead of the gateway failing closed.
s/ && count\(\$list\) === 1//;
