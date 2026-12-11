# Take an organisation as the order of a named grouping.
s/\$vocabulary = array_merge\(\$group === '' \? criteria::SORTS : array_merge\(\[''\], criteria::ORDERS\), criteria::PRICE_ORDERS\);/\$vocabulary = array_merge(criteria::SORTS, criteria::PRICE_ORDERS);/;
