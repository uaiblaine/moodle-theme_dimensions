# A dropped price order falls to the name order even from an unnarrowed request that named no grouping.
s/\$this->sort = \$grouped && \$staysflat \? self::SORT_NAME : \$this->defaultsort;/\$this->sort = \$grouped ? self::SORT_NAME : \$this->defaultsort;/;
