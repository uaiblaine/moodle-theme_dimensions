# Put no price order on the toolbar's shelf (R10-B2 part 3): a page drawn without the offer has no "Lowest price" or
# "Highest price" for the client to move into "Sort by" when an answer offers a price, until a reload.
s/\$shelf = !\$offered && \$this->may_offer_price\(\)/\$shelf = false/;
