# The verdicts in hand count a paid course without asking whether this viewer is shown its price.
s/isset\(\$records\[\$courseid\]\) && self::shows_price\(\$scope, \$records\[\$courseid\]\)/isset(\$records[\$courseid])/;
