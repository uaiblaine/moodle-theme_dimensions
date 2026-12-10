# A Meet row without the organiser column is read as having one.
s/\(\$meet->creatoruserid \?\? 0\)/\$meet->creatoruserid/;
