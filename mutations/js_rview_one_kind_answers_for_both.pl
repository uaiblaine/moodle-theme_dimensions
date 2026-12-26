# Give the download back at the first write that lands, with a choice of the other kind still unstored.
s/setUnstored\(Object\.keys\(unstoredkinds\.current\)\.length > 0\);/setUnstored(false);/;
