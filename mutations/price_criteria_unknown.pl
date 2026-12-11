# A price outside the vocabulary is kept.
s/in_array\(\$price, self::PRICES, true\) \? \$price : '';/\$price !== '' ? \$price : '';/;
