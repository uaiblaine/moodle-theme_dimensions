# A visitor's option asks whether they may walk in, which the visitor's card never does.
s/\$mayenter = !\$scope->anonymous && price::may_enter\(/\$mayenter = price::may_enter(/;
