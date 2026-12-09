# A line joins a step only to the step above that it waits on.
s/\$connected\ \=\ \$previous\ \&\&\ \$previous\ \=\=\=\ \$above\;/\$connected = (bool) \$previous;/;
