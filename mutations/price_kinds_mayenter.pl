# A course the viewer may walk into is counted under the price its card does not state.
s/\$mayenter = !\$scope->anonymous && price::may_enter\(\$state, !empty\(\$row->visible\), self::course_context\(\$row\)\);/\$mayenter = false;/;
