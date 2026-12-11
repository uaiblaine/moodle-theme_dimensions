# Mixed currencies ignore enrol_fee's default and take the first instance's.
s/in_array\(\$sitecurrency, \$currencies, true\) \? \$sitecurrency : \$currencies\[0\]/\$currencies[0]/;
