# A withdrawn notice stands out.
s/fn\(array \$notice\): bool => \$notice\['withdrawn'\] === null/fn(array \$notice): bool => true/;
