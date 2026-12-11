# The probe counts a paid course without asking whether this viewer is shown its price.
s/price::is_paid\(\$verdict\) && self::shows_price\(\$scope, \$rows\[\$courseid\]\)/price::is_paid(\$verdict)/;
