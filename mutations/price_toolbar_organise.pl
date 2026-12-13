# Organise offers the price orders where no price is shown.
s/\$orderings = \$offered \? self::ORDERINGS \+ self::PRICE_ORDERINGS : self::ORDERINGS;/\$orderings = self::ORDERINGS + self::PRICE_ORDERINGS;/;
