# Every paid course counts for "Free", whether or not this viewer would be shown its price.
s/return \$scope->anonymous \|\| !price::walks_in\(!empty\(\$row->visible\), self::course_context\(\$row\)\);/return true;/;
