# A dropped price order falls to the grouped default even from a request that must stay flat.
s/\$this->sort = \$grouped && \$staysflat \? self::SORT_NAME : \$this->defaultsort;/\$this->sort = \$this->defaultsort;/;
