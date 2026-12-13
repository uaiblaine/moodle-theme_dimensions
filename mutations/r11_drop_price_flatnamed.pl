# Let a flat listing's rows request fall onto the grouped page when nothing narrows it (R11-M1): the flat shell is
# answered with the root's own courses alone.
s/\$staysflat = \$this->flatnamed \|\| \$this->has_filters\(\);/\$staysflat = \$this->has_filters();/;
