# The courses outside those classified are never asked, so a narrowed page never draws "Free".
s/\$haspaid = self::paid_elsewhere\(\$scope, array_keys\(\$verdicts\)\);/\$haspaid = false;/;
