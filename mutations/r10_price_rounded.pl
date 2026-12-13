# Costs are compared at two digits whatever the currency.
s/\$memo\[\$key\] = \\core_payment\\helper::get_rounded_cost\(\$cost, \$currency\);/\$memo[\$key] = round(\$cost, 2);/;
