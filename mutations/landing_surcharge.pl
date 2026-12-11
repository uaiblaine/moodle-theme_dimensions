# The surcharge note drawn whether or not a gateway has a surcharge.
s/\$surcharge = \$surcharge \|\| \\core_payment\\helper::get_gateway_surcharge\(\$gateway\) > 0;/\$surcharge = true;/;
