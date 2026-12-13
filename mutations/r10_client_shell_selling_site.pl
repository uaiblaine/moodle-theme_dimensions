# Hand the price shell and shelf to a site with no selling plugin enabled, where no answer can ever offer a price.
s/return \$this->categoryid > 0 && !\$this->criteria->is_grouped\(\) && price::enabled\(\);/return \$this->categoryid > 0 && !\$this->criteria->is_grouped();/;
