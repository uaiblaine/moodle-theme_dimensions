# A dropped price order falls to the name order instead of the category's default organisation.
s/\$this->sort = \$this->defaultsort;\n(\s+\}\n\s+\}\n\n\s+\/\*\*\n\s+\* Whether the listing is the grouped)/\$this->sort = self::SORT_NAME;\n$1/;
