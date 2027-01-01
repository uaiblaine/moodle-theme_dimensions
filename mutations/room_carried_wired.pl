# The window holds the sessions opened before it: without them a room still open leaves the calendar at midnight.
s/array_merge\(self::added_events\(\$window, \$scope, \$on\), self::carried_events\(\$window, \$scope, \$on\)\)/self::added_events(\$window, \$scope, \$on)/;
