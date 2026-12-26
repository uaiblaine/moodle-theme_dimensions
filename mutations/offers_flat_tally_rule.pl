# Take the tally of every narrowed flat page, whose tree nothing prunes.
s/return \$scope->relevant !== null && \$criteria->has_filters\(\);/return \$criteria->has_filters();/;
