# Read up to 500 unscheduled Jitsi rooms again, more than the live service judges.
s/0,\n(\s*)live::UNSCHEDULED_SCAN/0,\n${1}500/;
