# Bring a poster back at rest that was there for the search alone.
s/setHidden\(itemOf\(poster\), matchonly && id !== open\);/setHidden(itemOf(poster), false);/;
