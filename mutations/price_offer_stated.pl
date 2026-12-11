# The offer is has_paid() alone: a held event, whose card hides its price, offers the facet and the two orders.
s/\$offered = \$offered \|\| \$kind\['kind'\] === criteria::PRICE_PAID;/\$offered = \$haspaid === true;/;
