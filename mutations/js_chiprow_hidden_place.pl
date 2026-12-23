# Send the focus to a place whose holder is hidden.
s/place && !place\.closest\('\[hidden\]'\)/place/;
