# The price is read on every relationship state too, the enrolled one included.
s/\$fact = null;/\$fact = price::fact(\$instances[\$courseid] ?? [], [], \$defaultcosts, \$sitecurrency, \$now);/;
