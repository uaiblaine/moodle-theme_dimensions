# The second call asks for no user: the viewer's own events are the own call's, never the added courses'.
s/            \[\],\n            \[\],\n            \$scope->added_ids\(\),/            \$scope->users,\n            [],\n            \$scope->added_ids(),/;
