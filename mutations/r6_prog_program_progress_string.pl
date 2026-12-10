# A program row reads the trail progress sentence.
s/\$progressstring = \$program \? 'calendar_programprogress' : 'calendar_trailprogress'/\$progressstring = 'calendar_trailprogress'/;
