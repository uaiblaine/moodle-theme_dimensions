# Leave a typed term's timer running across Back and Forward (R10-B9 part 2): it fires after the history move,
# sends the restored term again and pushes an entry that truncates Forward. The sweep exercises
# categorypublic_source_test's reading of onPopState().
s/    cancelSearch\(\);\n    Listing\.readUrl\(state\);/    Listing.readUrl(state);/;
