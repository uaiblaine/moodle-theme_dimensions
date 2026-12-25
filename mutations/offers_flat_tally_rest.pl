# Take the tally of a page at rest, where no match offers an area.
s/return \$scope->relevant !== null && \$criteria->has_filters\(\);/return \$scope->relevant !== null;/;
