# A viewer with no key is answered an empty array, not null.
s/return \$keys \?: null;/return \$keys;/;
