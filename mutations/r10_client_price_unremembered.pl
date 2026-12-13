# Count the price facet as a change to remember (R10-B9 part 4): a price radio then marks the state remembered,
# stamps the organisation on every later address and sends remember_category_state, which keeps no price.
s/const UNREMEMBERED = \['term', 'tree', 'period', 'price'\];/const UNREMEMBERED = ['term', 'tree', 'period'];/;
