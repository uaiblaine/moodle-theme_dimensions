# Report every removed chip as a filter (R11-L2): taking off the term, the tree, the period or the price remembers the
# state and stamps the organisation on every later address.
s/apply\(Listing\.criterionKind\(param\)\);/apply('filter');/;
