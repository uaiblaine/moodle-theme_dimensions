# A dropped price order falls to the name order instead of the category's default organisation.
s/\$this->sort = \$grouped && \$staysflat \? self::SORT_NAME : \$this->defaultsort;/\$this->sort = self::SORT_NAME;/;
