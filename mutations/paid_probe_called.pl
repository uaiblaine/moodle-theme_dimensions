# The courses outside those classified are never asked, so a narrowed page never draws "Free".
s/return \$probe && !\$whole && self::paid_elsewhere\(\$scope, array_keys\(\$verdicts\)\);/return false;/;
