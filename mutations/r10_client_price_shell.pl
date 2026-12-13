# Draw no hidden price shell on a flat page drawn without the offer (R10-B2 part 3). The page then holds no price group
# for the client to fill, and a later answer that offers a price shows neither the facet nor anything at all until a
# reload. The sweep exercises category_toolbar_price_shell_test.
s/'priceshell' => \$pricefacets \? null : \$this->price_shell\(\),/'priceshell' => null,/;
