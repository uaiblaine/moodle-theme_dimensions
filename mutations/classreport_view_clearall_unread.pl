# Leave the list with the cleared search when the filters' write fails.
s/(if \(searched\) \{.*?)\n\s*owed\.current = true;/$1/s;
