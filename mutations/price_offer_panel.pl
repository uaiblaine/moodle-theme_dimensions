# A population-built panel (an area's, a visitor's slice) pays for a price offer it never draws.
s/ && !\$criteria->panel && price::enabled\(\);/ && price::enabled();/;
