s/\$sum \+= \$assessment->grade \* \$assessment->weight;\n(\s+)\$weights \+= \$assessment->weight;/\$sum += \$assessment->grade;\n$1\$weights += 1;/;
