# A colon in the query or the fragment ends a scheme too.
s/substr\(\$address, 0, strcspn\(\$address, '\?#'\)\)/\$address/;
