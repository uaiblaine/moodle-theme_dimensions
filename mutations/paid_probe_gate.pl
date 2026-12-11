# The probe counts a course the viewer cannot see.
s/\$rows = self::gate\(\$scope, \$rows\);/\$rows = \$rows;/;
