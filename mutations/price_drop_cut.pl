# The SQL cut keeps a price facet and a price order it cannot classify.
s/if \(!self::state_sort\(\)\) \{\n            \$criteria->drop_price\(\);/if (false) {\n            \$criteria->drop_price();/;
