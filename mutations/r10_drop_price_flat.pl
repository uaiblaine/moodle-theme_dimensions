# A dropped price order falls to the grouped default even from a narrowed request.
s/\$this->sort = \$grouped && \$narrowed \? self::SORT_NAME : \$this->defaultsort;/\$this->sort = \$this->defaultsort;/;
