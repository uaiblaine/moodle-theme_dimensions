# A dropped price order falls to the name order even from an unnarrowed request.
s/\$this->sort = \$grouped && \$narrowed \? self::SORT_NAME : \$this->defaultsort;/\$this->sort = \$grouped ? self::SORT_NAME : \$this->defaultsort;/;
