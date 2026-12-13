# Hand the grouped page the price shell and shelf too: its change to a flat page is a page load, so no answer there can
# bring the offer, and the shell is dead markup on every grouped page.
s/return \$this->categoryid > 0 && !\$this->criteria->is_grouped\(\) && price::enabled\(\);/return \$this->categoryid > 0 && price::enabled();/;
