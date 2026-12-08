# The second call's answer goes through admits_added(): without the filter a component's event of an added course shows.
s/static fn\(event_interface \$event\): bool => \$scope->admits_added\(\$event\)/static fn(event_interface \$event): bool => true/;
