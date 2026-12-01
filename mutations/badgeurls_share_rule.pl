# Share badge addresses on every shell, so a visitor or the guest on the logged-in shell, who may be listed a course
# the route refuses them, spreads that course's dead address to the cards of courses it serves.
s/return \$anonymous \|\| \(isloggedin\(\) && !isguestuser\(\)\);/return true;/;
