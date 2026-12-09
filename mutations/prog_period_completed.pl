# A completed program ends at its completion.
s/\$last\ \=\ \(int\)\ \(\$allocation\-\>timecompleted\ \?\:\ \$allocation\-\>timeend\)\;/\$last = (int) \$allocation->timeend;/;
