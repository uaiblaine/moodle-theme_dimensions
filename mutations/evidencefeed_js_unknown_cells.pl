# The cells count 0 while the count is not known.
s/const unknown = state\.platform && state\.total < 0;/const unknown = false;/;
