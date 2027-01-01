# Leave the list with the cleared search, or with the activity and the group released, when the filters' write fails.
s/(if \(searched \|\| moved\) \{.*?)\n\s*owed\.current = true;/$1/s;
