# Wait for ever for a star's answer: its course takes no press again.
s/window\.setTimeout\(\(\) => giveUp\(press\), ANSWER_WAIT\)/0/;
