# The grouped page classifies for the price facet as a flat one does (a visitor's prices its whole population).
s/\$offerable = !\$criteria->is_grouped\(\) && /\$offerable = /;
