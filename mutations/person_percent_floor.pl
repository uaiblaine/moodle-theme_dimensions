# The bar is full, or nearly, with a competency still missing.
s/intdiv\(\$done \* 100, \$total\)/(int) ceil(\$done * 100 \/ \$total)/;
